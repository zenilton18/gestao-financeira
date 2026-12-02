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

        DB::transaction(function () use ($linhasDePedido, $loja, &$resultado) {
            $porPedido = [];
            foreach ($linhasDePedido as $linha) {
                $porPedido[$linha['pedido']][] = $linha;
            }

            foreach ($porPedido as $identificador => $itens) {
                $this->salvarPedido((string) $identificador, $itens, $loja, $resultado);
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

        foreach ($linhas as $linha) {
            $sku = (string) ($linha['sku_id'] ?? '');

            if ($sku === '' || CatalogoVinculo::where('loja_id', $loja->id)->where('sku_marketplace', $sku)->exists()) {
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

    private function salvarPedido(string $identificador, array $itens, Loja $loja, array &$resultado): void
    {
        $produtos = array_map(
            fn ($item) => trim(($item['produto'] ?? '') . ' — ' . ($item['variacao'] ?? ''), ' —')
                . ' (x' . (int) ($item['quantidade'] ?? 1) . ')',
            $itens
        );

        $status = in_array(LeitorPlanilhaTikTok::LIQUIDADO, array_column($itens, 'status'), true)
            ? LeitorPlanilhaTikTok::LIQUIDADO
            : LeitorPlanilhaTikTok::A_LIBERAR;

        $existente = PedidoMarketplace::where('marketplace', 'tiktok')
            ->where('identificador_pedido', $identificador)
            ->first();

        // Pedido já liquidado não volta a ser estimativa: mantém os valores pagos.
        if ($existente?->status === LeitorPlanilhaTikTok::LIQUIDADO && $status === LeitorPlanilhaTikTok::A_LIBERAR) {
            $resultado['ja_liquidados']++;
            return;
        }

        if ($existente && $existente->status !== $status) {
            $resultado['viraram_liquidados']++;
        }

        $pedido = PedidoMarketplace::updateOrCreate(
            ['marketplace' => 'tiktok', 'identificador_pedido' => $identificador],
            [
                'loja_id' => $loja->id,
                'status' => $status,
                'data_liquidacao' => $status === LeitorPlanilhaTikTok::LIQUIDADO
                    ? $this->paraData($itens[0]['data_liquidacao'] ?? null)
                    : null,
                'data_pedido' => $this->paraData($itens[0]['data_pedido'] ?? null),
                'quantidade' => (int) array_sum(array_column($itens, 'quantidade')),
                'valor_bruto' => round(array_sum(array_column($itens, 'subtotal')), 2),
                'valor_venda' => round(array_sum(array_column($itens, 'venda_liquida')), 2),
                'valor_liquidar' => round(array_sum(array_column($itens, 'valor_receber')), 2),
                'produtos' => implode("\n", $produtos),
                'pedido_completo' => $itens,
            ]
        );

        $this->calculadora->atualizar($pedido);

        $pedido->wasRecentlyCreated ?$resultado['pedidos_novos']++ : $resultado['pedidos_atualizados']++;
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
