<?php

namespace App\Services\TikTokShop;

use App\Models\CatalogoProduto;
use App\Models\CatalogoVinculo;
use App\Models\Loja;
use App\Models\PedidoMarketplace;
use App\Services\Catalogo\CalculadoraLucro;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Grava no sistema os pedidos lidos da planilha financeira do TikTok Shop.
 * O custo vem do catálogo pelo vínculo (loja + ID do SKU); SKUs sem vínculo
 * deixam o pedido sem custo até a importação de produtos da loja.
 */
class ImportadorPedidosTikTok
{
    public function __construct(private CalculadoraLucro $calculadora)
    {
    }

    /**
     * @param array<int, array> $linhas  saída de LeitorPlanilhaTikTok::ler()['pedidos']
     */
    public function importar(array $linhas, Loja $loja): array
    {
        $resultado = [
            'pedidos_novos' => 0,
            'pedidos_atualizados' => 0,
            'viraram_liquidados' => 0,
            'ja_liquidados' => 0,
            'produtos_nao_vinculados' => [],
        ];

        $linhasDePedido = array_filter(
            $linhas,
            fn ($linha) => mb_strtolower($linha['tipo'] ?? '') === 'pedido' && !empty($linha['pedido'])
        );

        // Produtos não são mais criados aqui: vêm da importação de produtos (pelo SKU do vendedor).
        // Se o produto já existe no catálogo (ex.: veio da outra conta), liga pelo nome.
        $resultado['vinculados_pelo_nome'] = $this->vincularPeloNome($linhasDePedido, $loja);
        $resultado['produtos_nao_vinculados'] = $this->produtosNaoVinculados($linhasDePedido, $loja);

        $porPedido = [];
        foreach ($linhasDePedido as $linha) {
            $porPedido[(string) $linha['pedido']][] = $linha;
        }

        // Tudo em lote (o banco fica em outro servidor: uma consulta por pedido estourava o tempo).
        $existentes = [];
        foreach (array_chunk(array_keys($porPedido), 500) as $lote) {
            PedidoMarketplace::where('marketplace', 'tiktok')
                ->whereIn('identificador_pedido', $lote)
                ->get(['identificador_pedido', 'status', 'custo_total'])
                ->each(function ($pedido) use (&$existentes) {
                    $existentes[(string) $pedido->identificador_pedido] = $pedido;
                });
        }

        $custos = $this->calculadora->custosDaLoja($loja->id);
        $linhasParaGravar = [];

        foreach ($porPedido as $identificador => $itens) {
            $linha = $this->montarPedido((string) $identificador, $itens, $loja, $existentes[$identificador] ?? null, $custos, $resultado);
            if ($linha) {
                $linhasParaGravar[] = $linha;
            }
        }

        $atualizar = ['loja_id', 'status', 'data_liquidacao', 'data_pedido', 'quantidade', 'valor_bruto', 'valor_venda',
            'valor_liquidar', 'produtos', 'pedido_completo', 'custo_total', 'lucro', 'updated_at'];

        DB::transaction(function () use ($linhasParaGravar, $atualizar) {
            foreach (array_chunk($linhasParaGravar, 200) as $lote) {
                PedidoMarketplace::upsert($lote, ['marketplace', 'identificador_pedido'], $atualizar);
            }
        });

        return $resultado;
    }

    /**
     * Liga SKUs sem vínculo a uma variação já existente no catálogo, quando o nome do produto
     * e o da variação batem (nome ou SKU do vendedor da variação). Só liga se houver uma única opção.
     */
    public function vincularPeloNome(array $linhas, Loja $loja): int
    {
        $normalizar = fn (?string $texto) => preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $texto)));
        $catalogo = null;
        $ligados = 0;
        $jaLigados = array_flip(CatalogoVinculo::where('loja_id', $loja->id)->pluck('sku_marketplace')->map(fn ($s) => (string) $s)->all());

        foreach ($linhas as $linha) {
            $sku = (string) ($linha['sku_id'] ?? '');

            if ($sku === '' || isset($jaLigados[$sku])) {
                continue;
            }

            $catalogo ??= CatalogoProduto::with('variacoes')->get();
            $produtos = $catalogo->filter(fn ($produto) => $normalizar($produto->nome) === $normalizar($linha['produto'] ?? ''));

            if ($produtos->count() !== 1) {
                continue;
            }

            $variacoes = $produtos->first()->variacoes;
            $variacao = $normalizar($linha['variacao'] ?? '');
            $opcoes = $variacoes->filter(fn ($v) => in_array($variacao, [$normalizar($v->nome), $normalizar($v->sku)], true));

            if ($opcoes->isEmpty() && $variacoes->count() === 1 && in_array($variacao, ['', 'padrão', 'padrao'], true)) {
                $opcoes = $variacoes;
            }

            if ($opcoes->count() === 1) {
                CatalogoVinculo::create([
                    'loja_id' => $loja->id,
                    'marketplace' => 'tiktok',
                    'sku_marketplace' => $sku,
                    'catalogo_variacao_id' => $opcoes->first()->id,
                ]);
                $jaLigados[$sku] = true;
                $ligados++;
            }
        }

        return $ligados;
    }

    /** Lista "produto — variação" dos SKUs da planilha que esta loja ainda não tem no catálogo. */
    private function produtosNaoVinculados(array $linhas, Loja $loja): array
    {
        $skus = array_values(array_unique(array_filter(array_column($linhas, 'sku_id'))));

        $vinculados = CatalogoVinculo::where('loja_id', $loja->id)
            ->whereIn('sku_marketplace', $skus)
            ->pluck('sku_marketplace')
            ->all();

        $faltando = [];
        foreach ($linhas as $linha) {
            $sku = $linha['sku_id'] ?? null;
            if ($sku && !in_array($sku, $vinculados, true)) {
                $faltando[$sku] = trim(($linha['produto'] ?? '') . ' — ' . ($linha['variacao'] ?? ''), ' —');
            }
        }

        return array_values($faltando);
    }

    /** Monta a linha do pedido para gravar em lote (null = não mexe: já liquidado). */
    private function montarPedido(string $identificador, array $itens, Loja $loja, ?PedidoMarketplace $existente, array $custos, array &$resultado): ?array
    {
        $status = in_array(LeitorPlanilhaTikTok::LIQUIDADO, array_column($itens, 'status'), true)
            ? LeitorPlanilhaTikTok::LIQUIDADO
            : LeitorPlanilhaTikTok::A_LIBERAR;

        // Pedido já liquidado não volta a ser estimativa: mantém os valores pagos.
        if ($existente?->status === LeitorPlanilhaTikTok::LIQUIDADO && $status === LeitorPlanilhaTikTok::A_LIBERAR) {
            $resultado['ja_liquidados']++;
            return null;
        }

        if ($existente && $existente->status !== $status) {
            $resultado['viraram_liquidados']++;
        }
        $existente ? $resultado['pedidos_atualizados']++ : $resultado['pedidos_novos']++;

        $liquidar = round(array_sum(array_column($itens, 'valor_receber')), 2);
        // custo congelado: se o pedido já tinha custo, mantém; senão calcula agora
        $custo = $existente?->custo_total !== null
            ? (float) $existente->custo_total
            : $this->calculadora->custoDosItens($itens, $loja->id, $custos);
        $agora = now();

        return [
            'marketplace' => 'tiktok',
            'identificador_pedido' => $identificador,
            'loja_id' => $loja->id,
            'status' => $status,
            'data_liquidacao' => $status === LeitorPlanilhaTikTok::LIQUIDADO
                ? $this->paraData($itens[0]['data_liquidacao'] ?? null)?->toDateString()
                : null,
            'data_pedido' => $this->paraData($itens[0]['data_pedido'] ?? null)?->toDateString(),
            'quantidade' => (int) array_sum(array_column($itens, 'quantidade')),
            'valor_bruto' => round(array_sum(array_column($itens, 'subtotal')), 2),
            'valor_venda' => round(array_sum(array_column($itens, 'venda_liquida')), 2),
            'valor_liquidar' => $liquidar,
            'produtos' => implode("\n", array_map(
                fn ($item) => trim(($item['produto'] ?? '') . ' — ' . ($item['variacao'] ?? ''), ' —')
                    . ' (x' . (int) ($item['quantidade'] ?? 1) . ')',
                $itens
            )),
            'pedido_completo' => json_encode(array_values($itens), JSON_UNESCAPED_UNICODE),
            'custo_total' => $custo === null ? null : round($custo, 2),
            'lucro' => $custo === null ? null : round($liquidar - $custo, 2),
            'created_at' => $agora,
            'updated_at' => $agora,
        ];
    }

    private function paraData(?string $texto): ?Carbon
    {
        if (!$texto) {
            return null;
        }

        try {
            return Carbon::parse(str_replace('/', '-', $texto));
        } catch (\Throwable) {
            return null;
        }
    }
}
