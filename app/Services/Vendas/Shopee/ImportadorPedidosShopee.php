<?php

namespace App\Services\Vendas\Shopee;

use App\Models\CatalogoVariacao;
use App\Models\CatalogoVinculo;
use App\Models\Loja;
use App\Models\PedidoMarketplace;
use App\Models\ShopeeConnection;
use App\Services\Catalogo\CalculadoraLucro;
use App\Services\Shopee\ShopeeApiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Grava pedidos da Shopee na estrutura nova (pedidos_marketplace).
 *
 * Valores vêm do "escrow" (detalhe financeiro do pedido na Shopee):
 *   venda      = preço dos itens já com desconto do vendedor
 *   a liquidar = escrow_amount (o que a Shopee repassa)
 *   comissão   = commission_fee; taxas = service_fee + seller_transaction_fee (+ diferenças)
 *
 * Situação: COMPLETED = "liquidado" (a Shopee libera o dinheiro ao concluir);
 * enviado / a enviar = "a liberar". Cancelados e não pagos saem da tabela.
 * O produto é ligado ao catálogo pelo ID do anúncio/variação (ou pelo SKU do vendedor, se houver).
 */
class ImportadorPedidosShopee
{
    private const REMOVER = ['CANCELLED', 'IN_CANCEL', 'UNPAID'];
    private const JANELA_DIAS = 15; // limite da API get_order_list

    public function __construct(
        private ShopeeApiService $api,
        private CalculadoraLucro $calculadora,
    ) {
    }

    /** Cópia do importador para outra loja Shopee conectada (Bianca, Zenilton...). */
    public function paraConexao(ShopeeConnection $conexao): static
    {
        $copia = clone $this;
        $copia->api = $this->api->paraConexao($conexao);

        return $copia;
    }

    /** Conexão do webhook pelo shop_id (null se a loja não está conectada). */
    public function paraLoja(int|string|null $shopId): ?static
    {
        $conexao = $shopId ? ShopeeConnection::where('shop_id', (string) $shopId)->first() : null;

        return $conexao ? $this->paraConexao($conexao) : null;
    }

    public function loja(): Loja
    {
        $conexao = $this->api->conexao();

        return Loja::where('shopee_shop_id', (string) $conexao->shop_id)->first()
            ?? Loja::create([
                'marketplace' => 'shopee',
                'nome' => 'Shopee ' . $conexao->shop_id,
                'shopee_shop_id' => (string) $conexao->shop_id,
            ]);
    }

    /** @return string 'salvo' | 'removido' | 'ignorado' */
    public function importar(string $orderSn): string
    {
        $resposta = $this->api->get('/api/v2/order/get_order_detail', [
            'order_sn_list' => $orderSn,
            'response_optional_fields' => 'item_list,total_amount,pay_time',
        ]);

        $pedido = $resposta['response']['order_list'][0] ?? null;

        if (!$pedido) {
            return 'ignorado';
        }

        $status = $pedido['order_status'] ?? '';

        if (in_array($status, self::REMOVER, true)) {
            PedidoMarketplace::where('marketplace', 'shopee')->where('identificador_pedido', $orderSn)->delete();

            return 'removido';
        }

        $escrow = $this->api->get('/api/v2/payment/get_escrow_detail', ['order_sn' => $orderSn]);
        $renda = $escrow['response']['order_income'] ?? null;

        if (!$renda) {
            return 'ignorado';
        }

        $loja = $this->loja();
        $itens = $this->montarItens($pedido, $renda);
        $this->vincularPorSku($itens, $loja);

        $liquidado = $status === 'COMPLETED';

        DB::transaction(function () use ($pedido, $orderSn, $loja, $itens, $renda, $liquidado) {
            $registro = PedidoMarketplace::updateOrCreate(
                ['marketplace' => 'shopee', 'identificador_pedido' => $orderSn],
                [
                    'loja_id' => $loja->id,
                    'status' => $liquidado ? 'liquidado' : 'a_liberar',
                    'data_pedido' => $this->data($pedido['create_time'] ?? null),
                    'data_liquidacao' => $liquidado ? $this->data($pedido['update_time'] ?? null) : null,
                    'quantidade' => (int) array_sum(array_column($itens, 'quantidade')),
                    'valor_bruto' => round((float) ($renda['original_price'] ?? array_sum(array_column($itens, 'subtotal'))), 2),
                    'valor_venda' => round(array_sum(array_column($itens, 'venda_liquida')), 2),
                    'valor_liquidar' => round((float) ($renda['escrow_amount'] ?? 0), 2),
                    'produtos' => implode("\n", array_map(
                        fn ($item) => trim($item['produto'] . ' — ' . ($item['variacao'] ?? ''), ' —') . ' (x' . $item['quantidade'] . ')',
                        $itens
                    )),
                    'pedido_completo' => $itens,
                ]
            );

            $this->calculadora->atualizar($registro);
        });

        return 'salvo';
    }

    /** @return array<string, int> */
    public function importarPeriodo(Carbon $inicio, Carbon $fim, ?callable $aviso = null): array
    {
        $contagem = ['salvo' => 0, 'removido' => 0, 'ignorado' => 0, 'ja_liquidado' => 0, 'erro' => 0];
        $liquidados = PedidoMarketplace::where('marketplace', 'shopee')->where('status', 'liquidado')
            ->pluck('identificador_pedido')->flip();

        $janela = $inicio->copy();

        while ($janela->lt($fim)) {
            $ate = $janela->copy()->addDays(self::JANELA_DIAS)->min($fim);
            $cursor = '';

            do {
                $pagina = $this->api->get('/api/v2/order/get_order_list', [
                    'time_range_field' => 'create_time',
                    'time_from' => $janela->timestamp,
                    'time_to' => $ate->timestamp,
                    'page_size' => 100,
                    'cursor' => $cursor,
                    'response_optional_fields' => 'order_status',
                ]);

                foreach ($pagina['response']['order_list'] ?? [] as $resumo) {
                    $sn = (string) $resumo['order_sn'];

                    if (in_array($resumo['order_status'] ?? '', ['CANCELLED', 'UNPAID'], true)) {
                        PedidoMarketplace::where('marketplace', 'shopee')->where('identificador_pedido', $sn)->delete();
                        $contagem['removido']++;
                        continue;
                    }

                    if (isset($liquidados[$sn])) {
                        $contagem['ja_liquidado']++;
                        continue;
                    }

                    try {
                        $contagem[$this->importar($sn)]++;
                    } catch (\Throwable $erro) {
                        $contagem['erro']++;
                        Log::error('[Shopee pedidos novos] Erro ao importar', ['pedido' => $sn, 'erro' => $erro->getMessage()]);
                    }
                }

                $cursor = (string) ($pagina['response']['next_cursor'] ?? '');
                $temMais = (bool) ($pagina['response']['more'] ?? false);
            } while ($temMais && $cursor !== '');

            $aviso && $aviso($janela, $ate, $contagem);
            $janela = $ate;
        }

        return $contagem;
    }

    private function montarItens(array $pedido, array $renda): array
    {
        $itens = [];

        foreach ($pedido['item_list'] ?? [] as $item) {
            $quantidade = max(1, (int) ($item['model_quantity_purchased'] ?? 1));
            $itens[] = [
                'sku_id' => (string) (($item['model_id'] ?? 0) ?: $item['item_id']),
                'anuncio' => (string) $item['item_id'],
                'sku_vendedor' => trim((string) (($item['model_sku'] ?? '') ?: ($item['item_sku'] ?? ''))) ?: null,
                'produto' => (string) ($item['item_name'] ?? ''),
                'variacao' => ($item['model_name'] ?? '') ?: null,
                'quantidade' => $quantidade,
                'subtotal' => round((float) ($item['model_original_price'] ?? 0) * $quantidade, 2),
                'venda_liquida' => round((float) ($item['model_discounted_price'] ?? 0) * $quantidade, 2),
            ];
        }

        // reparte os valores do pedido entre os itens, pelo valor de venda de cada um
        $totalVenda = array_sum(array_column($itens, 'venda_liquida')) ?: 1;
        $comissao = (float) ($renda['commission_fee'] ?? 0);
        $afiliado = (float) ($renda['order_ams_commission_fee'] ?? 0);
        $frete = max(0, (float) ($renda['actual_shipping_fee'] ?? 0) - (float) ($renda['shopee_shipping_rebate'] ?? 0) - (float) ($renda['buyer_paid_shipping_fee'] ?? 0));
        $repasse = (float) ($renda['escrow_amount'] ?? 0);
        // taxas de serviço/transação + qualquer outro desconto que a Shopee aplicou (fecha com o repasse)
        $taxas = array_sum(array_column($itens, 'venda_liquida')) - $comissao - $afiliado - $frete - $repasse;

        foreach ($itens as &$item) {
            $peso = $item['venda_liquida'] / $totalVenda;
            $item['comissao'] = round(-$comissao * $peso, 2);
            $item['taxa_servico'] = round(-$taxas * $peso, 2);
            $item['comissao_afiliado'] = round(-$afiliado * $peso, 2);
            $item['frete'] = round(-$frete * $peso, 2);
            $item['valor_receber'] = round($repasse * $peso, 2);
        }

        return $itens;
    }

    private function vincularPorSku(array $itens, Loja $loja): void
    {
        foreach ($itens as $item) {
            if (!$item['sku_vendedor'] || CatalogoVinculo::where('loja_id', $loja->id)->where('sku_marketplace', $item['sku_id'])->exists()) {
                continue;
            }

            if ($variacao = CatalogoVariacao::where('sku', $item['sku_vendedor'])->first()) {
                CatalogoVinculo::create(['loja_id' => $loja->id, 'marketplace' => 'shopee', 'sku_marketplace' => $item['sku_id'], 'catalogo_variacao_id' => $variacao->id]);
            }
        }
    }

    private function data(?int $timestamp): ?Carbon
    {
        return $timestamp ? Carbon::createFromTimestamp($timestamp)->setTimezone(config('app.timezone')) : null;
    }
}
