<?php

namespace App\Services\MercadoLivre;

use App\Models\CatalogoVariacao;
use App\Models\CatalogoVinculo;
use App\Models\Loja;
use App\Models\MercadoLivreConnection;
use App\Models\PedidoMarketplace;
use App\Services\Catalogo\CalculadoraLucro;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Grava pedidos do Mercado Livre na estrutura nova (pedidos_marketplace).
 *
 * Valores de cada pedido:
 *   venda    = preço unitário × quantidade
 *   comissão = sale_fee (por unidade) × quantidade
 *   frete    = custo do envio pago pelo vendedor (/shipments/{id}/costs),
 *              dividido entre os pedidos do mesmo carrinho (pack)
 *   a liquidar = venda − comissão − frete
 *
 * Situação: "liquidado" quando o Mercado Pago marca o dinheiro como liberado
 * (money_release_status = released); senão "a liberar".
 * Pedidos cancelados saem da tabela.
 *
 * O produto é ligado ao catálogo pelo SKU do vendedor (seller_sku) que vem no pedido.
 */
class ImportadorPedidosMercadoLivre
{
    private const STATUS_VALIDOS = ['paid', 'partially_paid', 'partially_refunded'];
    private const STATUS_CANCELADOS = ['cancelled', 'invalid'];

    public function __construct(
        private MercadoLivreApiService $api,
        private MercadoLivreAuthService $auth,
        private CalculadoraLucro $calculadora,
    ) {
    }

    /**
     * Loja (conta) dona da conexão. A conta é a pessoa (ex.: Bianca, Zenilton) e vale para
     * todos os marketplaces; o externo_id guarda o user_id do Mercado Livre dessa conta.
     */
    public function lojaDaConexao(MercadoLivreConnection $conexao): Loja
    {
        return Loja::where('externo_id', (string) $conexao->mercadolivre_user_id)->first()
            ?? Loja::create([
                'marketplace' => 'mercadolivre',
                'externo_id' => (string) $conexao->mercadolivre_user_id,
                'nome' => $conexao->nickname ?: ('ML ' . $conexao->mercadolivre_user_id),
            ]);
    }

    /** @return string 'salvo' | 'removido' | 'ignorado' */
    public function importar(MercadoLivreConnection $conexao, string $idPedido): string
    {
        $pedido = $this->api->get($conexao, "/orders/{$idPedido}");
        $status = $pedido['status'] ?? '';

        if (in_array($status, self::STATUS_CANCELADOS, true)) {
            PedidoMarketplace::where('marketplace', 'mercadolivre')->where('identificador_pedido', (string) $idPedido)->delete();

            return 'removido';
        }

        if (!in_array($status, self::STATUS_VALIDOS, true)) {
            return 'ignorado';
        }

        $loja = $this->lojaDaConexao($conexao);
        $frete = $this->freteDoVendedor($conexao, $pedido);
        $pagamento = $this->pagamento($conexao, $pedido);
        $itens = $this->montarItens($pedido, $frete);

        $this->vincularPorSku($itens, $loja);

        $liberado = ($pagamento['money_release_status'] ?? null) === 'released';
        $venda = array_sum(array_column($itens, 'venda_liquida'));
        $aLiquidar = array_sum(array_column($itens, 'valor_receber'));

        DB::transaction(function () use ($pedido, $loja, $itens, $liberado, $pagamento, $venda, $aLiquidar) {
            $registro = PedidoMarketplace::updateOrCreate(
                ['marketplace' => 'mercadolivre', 'identificador_pedido' => (string) $pedido['id']],
                [
                    'loja_id' => $loja->id,
                    'status' => $liberado ? 'liquidado' : 'a_liberar',
                    'data_pedido' => $this->data($pedido['date_created'] ?? null),
                    'data_liquidacao' => $liberado ? $this->data($pagamento['money_release_date'] ?? null) : null,
                    'quantidade' => (int) array_sum(array_column($itens, 'quantidade')),
                    'valor_bruto' => round(array_sum(array_column($itens, 'subtotal')), 2),
                    'valor_venda' => round($venda, 2),
                    'valor_liquidar' => round($aLiquidar, 2),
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

    /**
     * Importa os pedidos de um período (carga inicial ou correção).
     *
     * @return array<string, int>
     */
    public function importarPeriodo(MercadoLivreConnection $conexao, Carbon $inicio, Carbon $fim): array
    {
        $contagem = ['salvo' => 0, 'removido' => 0, 'ignorado' => 0, 'ja_liquidado' => 0, 'erro' => 0];
        $offset = 0;

        // pedido já liquidado não muda mais: não precisa consultar de novo
        $liquidados = PedidoMarketplace::where('marketplace', 'mercadolivre')
            ->where('status', 'liquidado')
            ->pluck('identificador_pedido')
            ->flip();

        do {
            $pagina = $this->api->get($conexao, '/orders/search', [
                'seller' => $conexao->mercadolivre_user_id,
                'order.date_created.from' => $inicio->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
                'order.date_created.to' => $fim->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
                'sort' => 'date_desc',
                'limit' => 50,
                'offset' => $offset,
            ]);

            foreach ($pagina['results'] ?? [] as $resumo) {
                if (isset($liquidados[(string) $resumo['id']])) {
                    $contagem['ja_liquidado']++;
                    continue;
                }

                try {
                    $contagem[$this->importar($conexao, (string) $resumo['id'])]++;
                } catch (\Throwable $erro) {
                    $contagem['erro']++;
                    Log::error('[ML pedidos novos] Erro ao importar pedido', ['pedido' => $resumo['id'] ?? null, 'erro' => $erro->getMessage()]);
                }
            }

            $offset += 50;
        } while ($offset < (int) data_get($pagina, 'paging.total', 0));

        return $contagem;
    }

    private function montarItens(array $pedido, float $frete): array
    {
        $itens = [];
        $totalVenda = 0.0;

        foreach ($pedido['order_items'] ?? [] as $item) {
            $totalVenda += (float) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 1);
        }

        foreach ($pedido['order_items'] ?? [] as $item) {
            $quantidade = max(1, (int) ($item['quantity'] ?? 1));
            $venda = (float) ($item['unit_price'] ?? 0) * $quantidade;
            $comissao = (float) ($item['sale_fee'] ?? 0) * $quantidade;
            // frete dividido entre os itens pelo valor de cada um
            $freteItem = $totalVenda > 0 ? $frete * $venda / $totalVenda : 0;

            $itens[] = [
                'sku_id' => (string) (data_get($item, 'item.variation_id') ?: data_get($item, 'item.id')),
                'anuncio' => data_get($item, 'item.id'),
                'sku_vendedor' => data_get($item, 'item.seller_sku'),
                'produto' => (string) data_get($item, 'item.title'),
                'variacao' => $this->nomeVariacao($item),
                'quantidade' => $quantidade,
                'subtotal' => round((float) ($item['full_unit_price'] ?? $item['unit_price'] ?? 0) * $quantidade, 2),
                'venda_liquida' => round($venda, 2),
                'comissao' => round(-$comissao, 2),
                'frete' => round(-$freteItem, 2),
                'valor_receber' => round($venda - $comissao - $freteItem, 2),
                'tipo_anuncio' => $item['listing_type_id'] ?? null,
            ];
        }

        return $itens;
    }

    /** Liga o anúncio ao catálogo quando o SKU do vendedor é igual ao de uma variação. */
    private function vincularPorSku(array $itens, Loja $loja): void
    {
        foreach ($itens as $item) {
            if (!$item['sku_vendedor'] || CatalogoVinculo::where('loja_id', $loja->id)->where('sku_marketplace', $item['sku_id'])->exists()) {
                continue;
            }

            $variacao = CatalogoVariacao::where('sku', trim($item['sku_vendedor']))->first();

            if ($variacao) {
                CatalogoVinculo::create([
                    'loja_id' => $loja->id,
                    'marketplace' => 'mercadolivre',
                    'sku_marketplace' => $item['sku_id'],
                    'catalogo_variacao_id' => $variacao->id,
                ]);
            }
        }
    }

    private function freteDoVendedor(MercadoLivreConnection $conexao, array $pedido): float
    {
        $idEnvio = data_get($pedido, 'shipping.id');

        if (!$idEnvio) {
            return 0;
        }

        try {
            $custos = $this->api->get($conexao, "/shipments/{$idEnvio}/costs");
        } catch (\Throwable) {
            return 0;
        }

        $frete = 0.0;
        foreach ($custos['senders'] ?? [] as $remetente) {
            if ((string) ($remetente['user_id'] ?? '') === (string) $conexao->mercadolivre_user_id) {
                $frete += (float) ($remetente['cost'] ?? 0);
            }
        }

        // carrinho com vários pedidos usa um envio só: divide o frete entre eles
        if ($frete > 0 && !empty($pedido['pack_id'])) {
            try {
                $pacote = $this->api->get($conexao, "/packs/{$pedido['pack_id']}");
                $frete /= max(1, count($pacote['orders'] ?? []));
            } catch (\Throwable) {
                // sem o pacote, mantém o frete inteiro neste pedido
            }
        }

        return $frete;
    }

    /** Dados de liberação do dinheiro no Mercado Pago (primeiro pagamento aprovado). */
    private function pagamento(MercadoLivreConnection $conexao, array $pedido): array
    {
        foreach ($pedido['payments'] ?? [] as $pagamento) {
            if (($pagamento['status'] ?? '') !== 'approved' || empty($pagamento['id'])) {
                continue;
            }

            try {
                $resposta = Http::withToken($this->auth->getValidAccessToken($conexao))
                    ->acceptJson()
                    ->timeout(20)
                    ->get("https://api.mercadopago.com/v1/payments/{$pagamento['id']}");

                if ($resposta->successful()) {
                    return $resposta->json() ?? [];
                }
            } catch (\Throwable $erro) {
                Log::warning('[ML pedidos novos] Pagamento não consultado', ['pagamento' => $pagamento['id'], 'erro' => $erro->getMessage()]);
            }
        }

        return [];
    }

    private function nomeVariacao(array $item): ?string
    {
        $partes = array_map(
            fn ($atributo) => trim(($atributo['value_name'] ?? '')),
            data_get($item, 'item.variation_attributes') ?? []
        );
        $partes = array_filter($partes);

        return $partes ? implode(', ', $partes) : (data_get($item, 'item.seller_sku') ?: null);
    }

    private function data(?string $texto): ?Carbon
    {
        try {
            return $texto ? Carbon::parse($texto)->setTimezone(config('app.timezone')) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
