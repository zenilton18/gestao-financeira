<?php

namespace App\Services\MercadoLivre;

use App\Models\MercadoLivreConnection;
use App\Models\Pedido;
use App\Models\Product;
use App\Models\ProductVariation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;


class MercadoLivreOrderService
{
    public function __construct(
        protected MercadoLivreApiService $api
    ) {
    }

    /**
     * Importa todos os pedidos do Mercado Livre.
     */
    public function importarTodos(MercadoLivreConnection $connection, int $limit = 50): array
{
    $resultado = [
        'encontrados' => 0,
        'processados' => 0,
        'criados' => 0,
        'atualizados' => 0,
        'erros' => 0,
        'detalhes_erros' => [],
    ];

    $userId = $connection->mercadolivre_user_id;
    $offset = 0;

    do {
        try {
            $pedidos = $this->getPedidos($connection, $userId, $limit, $offset);
        } catch (\Throwable $e) {
            Log::error('[Mercado Livre] Erro ao buscar pedidos.', [
                'connection_id' => $connection->id,
                'mercadolivre_user_id' => $userId,
                'limit' => $limit,
                'offset' => $offset,
                'erro' => $e->getMessage(),
            ]);

            $resultado['erros']++;
            $resultado['detalhes_erros'][] = [
                'etapa' => 'buscar_pedidos',
                'erro' => $e->getMessage(),
            ];

            break;
        }

        $orders = $pedidos['results'] ?? [];

        if (empty($orders)) {
            break;
        }

        $resultado['encontrados'] += count($orders);

        foreach ($orders as $order) {
            $orderId = is_array($order) ? ($order['id'] ?? null) : $order;

            if (!$orderId) {
                continue;
            }

            try {
                $existia = Pedido::where('origem', 'mercadolivre')
                    ->where('pedido_externo', (string) $orderId)
                    ->exists();

                $this->salvarPedido($connection, (string) $orderId);

                $resultado['processados']++;

                if ($existia) {
                    $resultado['atualizados']++;
                } else {
                    $resultado['criados']++;
                }

                usleep(300000);
            } catch (\Throwable $e) {
                $resultado['erros']++;

                $resultado['detalhes_erros'][] = [
                    'order_id' => $orderId,
                    'erro' => $e->getMessage(),
                ];

                Log::error('[Mercado Livre] Erro ao processar pedido.', [
                    'order_id' => $orderId,
                    'erro' => $e->getMessage(),
                    'arquivo' => $e->getFile(),
                    'linha' => $e->getLine(),
                ]);
            }
        }

        $offset += $limit;

        sleep(1);
    } while (count($orders) >= $limit);

    return $resultado;
}

    /**
     * Busca pedidos do Mercado Livre.
     */
    protected function getPedidos(MercadoLivreConnection $connection, string $userId, int $limit, int $offset): array
    {
        $dataFim = now();
        $dataInicio = now()->subDays(1);

        return $this->api->get($connection, '/orders/search', [
            'seller' => $userId,
            'order.date_created.from' => $dataInicio->format('Y-m-d\TH:i:s.v\Z'),
            'order.date_created.to' => $dataFim->format('Y-m-d\TH:i:s.v\Z'),
            'limit' => $limit,
            'offset' => $offset,
            'sort' => 'date_desc',
        ]);
    }

    /**
     * Consulta os dados financeiros completos de um pedido.
     */
    public function getOrderFinanceiro(
        MercadoLivreConnection $connection,
        string $orderId
    ): array {
        $order = $this->api->get(
            $connection,
            "/orders/{$orderId}"
        );

        $discounts = $this->getDiscounts(
            $connection,
            $orderId
        );

        $paymentId = data_get(
            $order,
            'payments.0.id'
        );

        $billing = $this->getBilling(
            $connection,
            $order
        );

        $paymentCharges = $this->getPaymentCharges(
            $connection,
            $paymentId
        );

        $shippingId = data_get(
            $order,
            'shipping.id'
        );

        $shipment = $this->getShipment(
            $connection,
            $shippingId
        );

        $shippingCosts = $this->getShippingCosts(
            $connection,
            $shippingId
        );

        $valorVenda = (float) (
            $order['total_amount'] ?? 0
        );

        $comissao = $this->getComissao(
            $billing
        );

        $cobrancasBilling = 0;
        $detalhesBilling = [];

        foreach ($billing['results'] ?? [] as $billingItem) {
            $chargeInfo = data_get(
                $billingItem,
                'charge_info'
            );

            if (!$chargeInfo) {
                continue;
            }

            $valor = (float) (
                $chargeInfo['detail_amount'] ?? 0
            );

            $tipo = $chargeInfo['detail_type'] ?? null;

            if ($tipo === 'CHARGE') {
                $cobrancasBilling += $valor;
            }

            $detalhesBilling[] = [
                'detail_id' => $chargeInfo['detail_id'] ?? null,
                'descricao' => $chargeInfo['transaction_detail'] ?? null,
                'valor' => round($valor, 2),
                'tipo' => $tipo,
                'subtipo' => $chargeInfo['detail_sub_type'] ?? null,
                'debitado_da_operacao' =>
                    $chargeInfo['debited_from_operation'] ?? null,
            ];
        }

        $freteVendedor = $this->getSellerShippingCost(
            $shippingCosts,
            $connection
        );

        $freteShipment = $this->findShippingCost(
            $shipment
        );

        $freteFinal = $freteVendedor > 0
            ? $freteVendedor
            : $freteShipment;

        $descontoTotal = $this->getDiscountTotal(
            $discounts
        );

        $valorLiquido = $valorVenda
            - $comissao
            - $freteFinal
            - $descontoTotal;

        $paymentInfo = data_get(
            $billing,
            'results.0.payment_info.0',
            []
        );

        return [
            'order' => $order,
            'discounts' => $discounts,
            'billing' => $billing,
            'payment_charges' => $paymentCharges,
            'shipment' => $shipment,
            'shipping_costs' => $shippingCosts,

            'financeiro' => [
                'pedido' => $order['id'] ?? null,
                'payment_id' => $paymentId,
                'shipping_id' => $shippingId,
                'pack_id' => $order['pack_id'] ?? null,

                'valor_venda' => round($valorVenda, 2),
                'comissao' => round($comissao, 2),
                'frete_vendedor' => round($freteFinal, 2),
                'descontos' => round($descontoTotal, 2),
                'cobrancas_billing' => round($cobrancasBilling, 2),

                'valor_liquido_estimado' =>
                    round($valorLiquido, 2),

                'money_release_status' =>
                    $paymentInfo['money_release_status'] ?? null,

                'money_release_date' =>
                    $paymentInfo['money_release_date'] ?? null,

                'money_release_days' =>
                    $paymentInfo['money_release_days'] ?? null,

                'status' =>
                    $order['status'] ?? null,

                'currency_id' =>
                    $order['currency_id'] ?? 'BRL',

                'detalhes_billing' =>
                    $detalhesBilling,
            ],
        ];
    }

    /**
     * Salva ou atualiza um pedido.
     */
    public function salvarPedido(
        MercadoLivreConnection $connection,
        string $orderId
    ): Pedido {
        $dados = $this->getOrderFinanceiro(
            $connection,
            $orderId
        );

        $order = $dados['order'];
        $financeiro = $dados['financeiro'];
        $shipment = $dados['shipment'];

        return DB::transaction(function () use (
            $order,
            $financeiro,
            $shipment
        ) {
            $pedido = Pedido::where(
                'origem',
                'mercadolivre'
            )
                ->where(
                    'pedido_externo',
                    (string) $order['id']
                )
                ->first();

            if (!$pedido) {
                $pedido = new Pedido();

                $pedido->origem = 'mercadolivre';
                $pedido->pedido_externo =
                    (string) $order['id'];
            }

            $valorProdutos = $this->getOrderProductsValue(
                $order
            );

            $valorFrete = (float) (
                $financeiro['frete_vendedor'] ?? 0
            );

            $valorDesconto = (float) (
                $financeiro['descontos'] ?? 0
            );

            $taxasMarketplace = (float) (
                $financeiro['comissao'] ?? 0
            );

            $valorTotal = (float) (
                $order['total_amount'] ?? 0
            );

            $pedido->status = 'importado';

            $pedido->status_marketplace =
                $order['status'] ?? null;

            $pedido->nome_cliente =
                data_get(
                    $order,
                    'buyer.nickname'
                );

            $pedido->usuario_cliente =
                data_get(
                    $order,
                    'buyer.id'
                );

            $pedido->valor_produtos =
                $valorProdutos;

            $pedido->valor_frete =
                $valorFrete;

            $pedido->valor_desconto =
                $valorDesconto;

            $pedido->valor_total =
                $valorTotal;

            $pedido->taxas_marketplace =
                $taxasMarketplace;

            $pedido->valor_repasse =
                (float) (
                    $financeiro['valor_liquido_estimado'] ?? 0
                );

            $pedido->transportadora =
                $this->getCarrier($shipment);

            $pedido->codigo_rastreio =
                $this->getTrackingCode($shipment);

            $pedido->endereco_entrega =
                $this->getShippingAddress($shipment);

            $pedido->dados_marketplace = [
                'order' => $order,
                'financeiro' => $financeiro,
                'shipment' => $shipment,
                'importado_em' =>
                    now()->toDateTimeString(),
            ];

            $pedido->data_pedido =
                $order['date_created'] ?? null;

            $pedido->save();

            $custoTotal = 0;

            foreach (
                $order['order_items'] ?? []
                as $item
            ) {
                $quantidade = (int) (
                    $item['quantity'] ?? 0
                );

                $precoUnitario = (float) (
                    $item['unit_price'] ?? 0
                );

                $valorTotalItem =
                    $quantidade * $precoUnitario;

                $marketplaceItemId =
                    data_get(
                        $item,
                        'item.id'
                    );

                $variationId =
                    data_get(
                        $item,
                        'item.variation_id'
                    );

                $skuMarketplace =
                    data_get(
                        $item,
                        'item.seller_sku'
                    );

                $produto = null;
                $variacaoProduto = null;

                /*
                 * 1. Procura pela variação.
                 */
                if ($variationId) {
                    $variacaoProduto =
                        ProductVariation::where(
                            'mercadolivre_variation_id',
                            $variationId
                        )->first();

                    if ($variacaoProduto) {
                        $produto =
                            $variacaoProduto->product;
                    }
                }

                /*
                 * 2. Procura pelo anúncio.
                 */
                if (!$produto && $marketplaceItemId) {
                    $produto =
                        Product::where(
                            'mercadolivre_item_id',
                            $marketplaceItemId
                        )->first();

                    if (
                        $produto &&
                        $variationId
                    ) {
                        $variacaoProduto =
                            $produto->variacoes()
                                ->where(
                                    'mercadolivre_variation_id',
                                    $variationId
                                )
                                ->first();
                    }
                }

                /*
                 * 3. Procura pelo SKU.
                 */
                if (
                    !$produto &&
                    $skuMarketplace
                ) {
                    $produto =
                        Product::where(
                            'sku',
                            $skuMarketplace
                        )->first();
                }

                /*
                 * Custo unitário.
                 *
                 * Variação tem prioridade sobre produto.
                 */
                $custoUnitario = 0;

                if ($variacaoProduto) {
                    $custoUnitario =
                        (float) (
                            $variacaoProduto->custo ?? 0
                        );
                } elseif ($produto) {
                    $custoUnitario =
                        (float) (
                            $produto->preco_custo ?? 0
                        );
                }

                $custoItem =
                    $custoUnitario * $quantidade;

                $lucroItem =
                    $valorTotalItem - $custoItem;

                $custoTotal += $custoItem;

                /*
                 * Localiza o item existente.
                 */
                $pedidoItem =
                    $pedido->itens()
                        ->where(
                            'marketplace_item_id',
                            $marketplaceItemId
                        )
                        ->where(
                            'marketplace_model_id',
                            $variationId
                        )
                        ->first();

                if (!$pedidoItem) {
                    $pedidoItem =
                        $pedido->itens()->make();
                }

                $pedidoItem->marketplace_item_id =
                    $marketplaceItemId;

                $pedidoItem->marketplace_model_id =
                    $variationId;

                $pedidoItem->product_variation_id =
                    $variacaoProduto?->id;

                $pedidoItem->produto_id =
                    $produto?->id;

                $pedidoItem->nome_produto =
                    data_get(
                        $item,
                        'item.title'
                    );

                $pedidoItem->sku_marketplace =
                    $skuMarketplace;

                $pedidoItem->variacao =
                    $this->getItemVariation($item);

                $pedidoItem->quantidade =
                    $quantidade;

                $pedidoItem->preco_unitario =
                    $precoUnitario;

                $pedidoItem->valor_total =
                    $valorTotalItem;

                $pedidoItem->custo =
                    $custoItem;

                $pedidoItem->lucro =
                    $lucroItem;

                $pedidoItem->dados_marketplace =
                    $item;

                $pedidoItem->save();

                if (!$produto) {
                    Log::warning(
                        '[Mercado Livre] Produto não encontrado.',
                        [
                            'pedido_id' =>
                                $order['id'] ?? null,

                            'marketplace_item_id' =>
                                $marketplaceItemId,

                            'variation_id' =>
                                $variationId,

                            'sku' =>
                                $skuMarketplace,
                        ]
                    );
                }
            }

            /*
             * Custo total.
             */
            $pedido->custo_total =
                round($custoTotal, 2);

            /*
             * Lucro:
             *
             * Venda
             * - Comissão
             * - Frete
             * - Desconto
             * - Custo
             */
            $lucroBruto =
                $valorTotal
                - $taxasMarketplace
                - $valorFrete
                - $valorDesconto
                - $custoTotal;

            $pedido->lucro_bruto =
                round($lucroBruto, 2);

            /*
             * Margem percentual.
             */
            $margemPercentual =
                $valorTotal > 0
                    ? ($lucroBruto / $valorTotal) * 100
                    : 0;

            if (
                \Schema::hasColumn(
                    'pedidos',
                    'margem_percentual'
                )
            ) {
                $pedido->margem_percentual =
                    round(
                        $margemPercentual,
                        2
                    );
            }

            $pedido->save();

            return $pedido->load('itens');
        });
    }

    /**
     * Busca descontos.
     */
    protected function getDiscounts(
        MercadoLivreConnection $connection,
        string $orderId
    ): array {
        try {
            return $this->api->get(
                $connection,
                "/orders/{$orderId}/discounts"
            );
        } catch (\Throwable $e) {
            Log::info(
                '[Mercado Livre] Descontos indisponíveis.',
                [
                    'order_id' => $orderId,
                    'message' => $e->getMessage(),
                ]
            );

            return ['details' => []];
        }
    }

    /**
     * Busca Billing dinamicamente pelo mês do pedido.
     */
    protected function getBilling(
        MercadoLivreConnection $connection,
        array $order
    ): array {
        try {
            $data = data_get(
                $order,
                'date_created'
            );

            $periodo = $data
                ? date('Y-m-01', strtotime($data))
                : now()->startOfMonth()->format('Y-m-d');

            return $this->api->get(
                $connection,
                "/billing/integration/periods/key/{$periodo}/group/ML/details",
                [
                    'document_type' => 'BILL',
                    'order_ids' =>
                        $order['id'] ?? null,
                    'limit' => 100,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Erro no Billing.',
                [
                    'order_id' =>
                        $order['id'] ?? null,

                    'message' =>
                        $e->getMessage(),
                ]
            );

            return ['results' => []];
        }
    }

    /**
     * Busca cobranças do pagamento.
     */
    protected function getPaymentCharges(
        MercadoLivreConnection $connection,
        ?string $paymentId
    ): array {
        if (!$paymentId) {
            return ['payment_details' => []];
        }

        try {
            return $this->api->get(
                $connection,
                "/billing/integration/payment/{$paymentId}/charges",
                ['limit' => 100]
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Erro nas cobranças.',
                [
                    'payment_id' => $paymentId,
                    'message' => $e->getMessage(),
                ]
            );

            return ['payment_details' => []];
        }
    }

    /**
     * Busca Shipment.
     */
    protected function getShipment(
        MercadoLivreConnection $connection,
        ?string $shippingId
    ): array {
        if (!$shippingId) {
            return [];
        }

        try {
            return $this->api->get(
                $connection,
                "/shipments/{$shippingId}"
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Erro no Shipment.',
                [
                    'shipping_id' => $shippingId,
                    'message' => $e->getMessage(),
                ]
            );

            return [];
        }
    }

    /**
     * Busca custos do Shipment.
     */
    protected function getShippingCosts(
        MercadoLivreConnection $connection,
        ?string $shippingId
    ): array {
        if (!$shippingId) {
            return [];
        }

        try {
            return $this->api->get(
                $connection,
                "/shipments/{$shippingId}/costs"
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Erro nos custos do envio.',
                [
                    'shipping_id' => $shippingId,
                    'message' => $e->getMessage(),
                ]
            );

            return [];
        }
    }

    /**
     * Obtém comissão.
     */
    protected function getComissao(
        array $billing
    ): float {
        foreach (
            $billing['results'] ?? []
            as $billingItem
        ) {
            $saleFee = data_get(
                $billingItem,
                'sales_info.0.sale_fee.net'
            );

            if ($saleFee !== null) {
                return (float) $saleFee;
            }
        }

        return 0;
    }

    /**
     * Soma descontos.
     */
    protected function getDiscountTotal(
        array $discounts
    ): float {
        $total = 0;

        foreach (
            $discounts['details'] ?? []
            as $detail
        ) {
            foreach (
                $detail['items'] ?? []
                as $item
            ) {
                $total += (float) (
                    $item['discount_amount'] ?? 0
                );
            }
        }

        return round($total, 2);
    }

    /**
     * Custo de envio pago pelo vendedor.
     */
    protected function getSellerShippingCost(
        array $shippingCosts,
        MercadoLivreConnection $connection
    ): float {
        $total = 0;

        foreach (
            $shippingCosts['senders'] ?? []
            as $sender
        ) {
            if (
                (string) (
                    $sender['user_id'] ?? ''
                ) ===
                (string) (
                    $connection->mercadolivre_user_id
                )
            ) {
                $total += (float) (
                    $sender['cost'] ?? 0
                );
            }
        }

        return round($total, 2);
    }

    /**
     * Localiza custo no Shipment.
     */
    protected function findShippingCost(
        array $shipment
    ): float {
        $paths = [
            'cost',
            'shipping_cost',
            'lead_time.cost',
            'lead_time.list_cost',
            'shipping_option.cost',
            'shipping_option.list_cost',
        ];

        foreach ($paths as $path) {
            $value = data_get(
                $shipment,
                $path
            );

            if (
                is_numeric($value) &&
                (float) $value > 0
            ) {
                return (float) $value;
            }
        }

        return 0;
    }

    /**
     * Valor dos produtos.
     */
    protected function getOrderProductsValue(
        array $order
    ): float {
        $total = 0;

        foreach (
            $order['order_items'] ?? []
            as $item
        ) {
            $total +=
                (float) (
                    $item['unit_price'] ?? 0
                ) *
                (int) (
                    $item['quantity'] ?? 0
                );
        }

        return round($total, 2);
    }

    /**
     * Transportadora.
     */
    protected function getCarrier(
        array $shipment
    ): ?string {
        return data_get(
            $shipment,
            'tracking_method'
        )
        ?? data_get(
            $shipment,
            'shipping_option.name'
        )
        ?? data_get(
            $shipment,
            'carrier'
        );
    }

    /**
     * Código de rastreamento.
     */
    protected function getTrackingCode(
        array $shipment
    ): ?string {
        return data_get(
            $shipment,
            'tracking_number'
        )
        ?? data_get(
            $shipment,
            'tracking_code'
        );
    }

    /**
     * Endereço de entrega.
     */
    protected function getShippingAddress(
        array $shipment
    ): ?array {
        return data_get(
            $shipment,
            'receiver_address'
        )
        ?? data_get(
            $shipment,
            'destination.receiver_address'
        );
    }

    /**
     * Nome da variação.
     */
    protected function getItemVariation(
        array $item
    ): ?string {
        $attributes = data_get(
            $item,
            'item.variation_attributes'
        );

        if (!$attributes) {
            return null;
        }

        $variations = [];

        foreach ($attributes as $attribute) {
            $name = $attribute['name'] ?? null;
            $value = $attribute['value_name'] ?? null;

            if ($name && $value) {
                $variations[] =
                    "{$name}: {$value}";
            }
        }

        return $variations
            ? implode(' | ', $variations)
            : null;
    }

    /**
     * Conexão ativa.
     */
    public function getConnection(
        int $userId
    ): MercadoLivreConnection {
        $connection =
            MercadoLivreConnection::where(
                'user_id',
                $userId
            )
            ->where(
                'active',
                true
            )
            ->latest()
            ->first();

        if (!$connection) {
            throw new RuntimeException(
                'Nenhuma conta do Mercado Livre conectada.'
            );
        }

        return $connection;
    }
    public function adsPeriodo(
        MercadoLivreConnection $connection,
        $dataInicio,
        $dataFim
    ): array {
        $dataInicio = Carbon::parse($dataInicio)->format('Y-m-d');
        $dataFim = Carbon::parse($dataFim)->format('Y-m-d');

        $anunciantes = $this->api->get(
            $connection,
            '/advertising/advertisers',
            [
                'product_id' => 'PADS',
            ],
            [
                'Api-Version' => '1',
            ]
        );

        $advertiser = collect(
            $anunciantes['advertisers'] ?? []
        )->first(
            fn ($item) =>
                ($item['site_id'] ?? null) === 'MLB'
        );

        if (!$advertiser) {
            return [
                'investimento' => 0,
                'cliques' => 0,
                'impressoes' => 0,
                'pedidos' => 0,
                'faturamento' => 0,
                'roas' => 0,
            ];
        }

        $advertiserId = $advertiser['advertiser_id'];
        $siteId = $advertiser['site_id'];

        $response = $this->api->get(
            $connection,
            "/advertising/{$siteId}/advertisers/{$advertiserId}/product_ads/campaigns/search",
            [
                'limit' => 50,
                'offset' => 0,
                'date_from' => $dataInicio,
                'date_to' => $dataFim,
                'metrics' => implode(',', [
                    'clicks',
                    'prints',
                    'cost',
                    'direct_amount',
                    'indirect_amount',
                    'total_amount',
                    'direct_units_quantity',
                    'indirect_units_quantity',
                    'units_quantity',
                    'roas',
                ]),
                'metrics_summary' => 'true',
            ],
            [
                'api-version' => '2',
            ]
        );

        $metricas = $response['metrics_summary'] ?? [];

        $investimento = (float) (
            $metricas['cost'] ?? 0
        );

        $faturamento = (float) (
            $metricas['total_amount'] ?? 0
        );

        $cliques = (int) (
            $metricas['clicks'] ?? 0
        );

        $impressoes = (int) (
            $metricas['prints'] ?? 0
        );

        $pedidos = (int) (
            $metricas['advertising_items_quantity']
            ?? 0
        );

        $roas = $investimento > 0
            ? $faturamento / $investimento
            : 0;

        return [
            'investimento' => round($investimento, 2),
            'cliques' => $cliques,
            'impressoes' => $impressoes,
            'pedidos' => $pedidos,
            'faturamento' => round($faturamento, 2),
            'roas' => round($roas, 2),
        ];
    }
}