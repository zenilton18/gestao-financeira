<?php

namespace App\Services\Catalogo;

use App\Models\CatalogoVinculo;
use App\Models\PedidoMarketplace;
use Illuminate\Support\Facades\DB;

/**
 * Custo e lucro dos pedidos.
 *
 * O custo é CONGELADO no pedido: depois de gravado, mudar o custo do produto
 * não altera pedidos antigos. Só pedidos sem custo (algum item estava sem
 * custo cadastrado) são calculados de novo.
 *
 * Lucro = valor a liquidar − custo_total.
 */
class CalculadoraLucro
{
    /**
     * Usado na importação: se o pedido já tem custo, mantém o custo e só
     * refaz o lucro (o valor a liquidar pode ter mudado); senão, calcula o custo.
     */
    public function atualizar(PedidoMarketplace $pedido): void
    {
        if ($pedido->custo_total !== null) {
            $pedido->forceFill([
                'lucro' => round((float) $pedido->valor_liquidar - (float) $pedido->custo_total, 2),
            ])->save();

            return;
        }

        $this->calcularCusto($pedido);
    }

    /**
     * Botão "Recalcular pedidos sem custo". Devolve [recalculados, ainda sem custo].
     *
     * Feito em lote: carrega todos os vínculos uma vez e grava os pedidos em blocos,
     * para não estourar o tempo com centenas de pedidos (o banco fica em outro servidor).
     */
    public function recalcularSemCusto(): array
    {
        $custos = $this->custosPorVinculo();
        $atualizar = [];
        $semCusto = 0;

        PedidoMarketplace::query()
            ->whereNull('custo_total')
            ->select(['id', 'loja_id', 'valor_liquidar', 'pedido_completo'])
            ->chunkById(500, function ($pedidos) use ($custos, &$atualizar, &$semCusto) {
                foreach ($pedidos as $pedido) {
                    $custo = $this->somarCusto($pedido->pedido_completo ?? [], $pedido->loja_id, $custos);

                    if ($custo === null) {
                        $semCusto++;
                        continue;
                    }

                    $atualizar[$pedido->id] = [
                        'custo_total' => round($custo, 2),
                        'lucro' => round((float) $pedido->valor_liquidar - $custo, 2),
                    ];
                }
            });

        $this->gravarEmLote($atualizar);

        return [count($atualizar), $semCusto];
    }

    private function calcularCusto(PedidoMarketplace $pedido): void
    {
        $itens = $pedido->pedido_completo ?? [];
        $skus = array_values(array_filter(array_column($itens, 'sku_id')));

        $custos = $this->custosPorVinculo(fn ($consulta) => $consulta
            ->where('loja_id', $pedido->loja_id)
            ->whereIn('sku_marketplace', $skus));

        $custoTotal = $this->somarCusto($itens, $pedido->loja_id, $custos);

        $pedido->forceFill([
            'custo_total' => $custoTotal === null ? null : round($custoTotal, 2),
            'lucro' => $custoTotal === null ? null : round((float) $pedido->valor_liquidar - $custoTotal, 2),
        ])->save();
    }

    /** Custos de uma loja de uma vez só (para importações em lote). */
    public function custosDaLoja(int $lojaId): array
    {
        return $this->custosPorVinculo(fn ($consulta) => $consulta->where('loja_id', $lojaId));
    }

    /** Custo dos itens de um pedido com os custos já carregados; null se algum item não tem custo. */
    public function custoDosItens(array $itens, int $lojaId, array $custos): ?float
    {
        return $this->somarCusto($itens, $lojaId, $custos);
    }

    /** Custo unitário de cada "loja|ID do anúncio" (só os que têm custo maior que zero). */
    private function custosPorVinculo(?callable $filtro = null): array
    {
        $consulta = CatalogoVinculo::query()->with('variacao.produto');

        if ($filtro) {
            $filtro($consulta);
        }

        $custos = [];
        foreach ($consulta->get() as $vinculo) {
            $custo = $vinculo->variacao?->custoEfetivo() ?? 0;

            if ($custo > 0) {
                $custos[$vinculo->loja_id . '|' . $vinculo->sku_marketplace] = $custo;
            }
        }

        return $custos;
    }

    /** Soma o custo dos itens; null se algum item ainda não tem custo. */
    private function somarCusto(array $itens, ?int $lojaId, array $custos): ?float
    {
        if ($itens === []) {
            return null;
        }

        $total = 0.0;

        foreach ($itens as $item) {
            $custo = $custos[$lojaId . '|' . ($item['sku_id'] ?? '')] ?? null;

            if ($custo === null) {
                return null;
            }

            $total += $custo * max(1, (int) ($item['quantidade'] ?? 1));
        }

        return $total;
    }

    /** UPDATE ... CASE em blocos de 300 pedidos: poucas idas ao banco. */
    private function gravarEmLote(array $valores): void
    {
        foreach (array_chunk($valores, 300, true) as $bloco) {
            $casoCusto = $casoLucro = '';
            $parametrosCusto = $parametrosLucro = [];

            foreach ($bloco as $id => $linha) {
                $casoCusto .= ' WHEN ? THEN ?';
                $casoLucro .= ' WHEN ? THEN ?';
                array_push($parametrosCusto, $id, $linha['custo_total']);
                array_push($parametrosLucro, $id, $linha['lucro']);
            }

            $ids = array_keys($bloco);

            DB::update(
                'UPDATE pedidos_marketplace SET custo_total = CASE id' . $casoCusto . ' END, lucro = CASE id' . $casoLucro . ' END, updated_at = ?'
                . ' WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
                [...$parametrosCusto, ...$parametrosLucro, now(), ...$ids]
            );
        }
    }
}
