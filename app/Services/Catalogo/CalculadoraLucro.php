<?php

namespace App\Services\Catalogo;

use App\Models\CatalogoVinculo;
use App\Models\PedidoMarketplace;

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

    /** Botão "Recalcular pedidos sem custo". Devolve [recalculados, ainda sem custo]. */
    public function recalcularSemCusto(): array
    {
        $recalculados = 0;
        $semCusto = 0;

        PedidoMarketplace::query()
            ->whereNull('custo_total')
            ->each(function (PedidoMarketplace $pedido) use (&$recalculados, &$semCusto) {
                $this->calcularCusto($pedido);
                $pedido->custo_total === null ? $semCusto++ : $recalculados++;
            });

        return [$recalculados, $semCusto];
    }

    private function calcularCusto(PedidoMarketplace $pedido): void
    {
        $itens = $pedido->pedido_completo ?? [];
        $skus = array_values(array_filter(array_column($itens, 'sku_id')));

        $vinculos = CatalogoVinculo::query()
            ->with('variacao.produto')
            ->where('loja_id', $pedido->loja_id)
            ->whereIn('sku_marketplace', $skus)
            ->get()
            ->keyBy('sku_marketplace');

        $custoTotal = $itens === [] ? null : 0.0;

        foreach ($itens as $item) {
            $custoUnitario = $vinculos->get($item['sku_id'] ?? '')?->variacao?->custoEfetivo() ?? 0;

            if ($custoUnitario <= 0) {
                $custoTotal = null;
                break;
            }

            $custoTotal += $custoUnitario * max(1, (int) ($item['quantidade'] ?? 1));
        }

        $pedido->forceFill([
            'custo_total' => $custoTotal === null ? null : round($custoTotal, 2),
            'lucro' => $custoTotal === null ? null : round((float) $pedido->valor_liquidar - $custoTotal, 2),
        ])->save();
    }
}
