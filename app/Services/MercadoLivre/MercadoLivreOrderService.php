<?php

namespace App\Services\MercadoLivre;

use App\Models\MercadoLivreConnection;
use App\Models\Pedido;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class MercadoLivreOrderService
{
    public function __construct(
        protected MercadoLivreApiService $api
    ) {
    }

    public function getOrderFinanceiro(
        MercadoLivreConnection $connection,
        string $orderId
    ): array {
        $order = $this->api->get(
            $connection,
            "/orders/{$orderId}"
        );

        return $this->montarFinanceiro(
            $connection,
            $order
        );
    }

    public function importarTodosPedidos(
        MercadoLivreConnection $connection
    ): array {
        set_time_limit(0);

        $resultado = [
            'success' => true,
            'total_encontrados' => 0,
            'processados' => 0,
            'criados' => 0,
            'atualizados' => 0,
            'erros' => 0,
            'detalhes_erros' => [],
        ];

        $usuario = $this->getUsuario($connection);

        $sellerId = (string) data_get(
            $usuario,
            'id'
        );

        if (!$sellerId) {
            throw new RuntimeException(
                'Não foi possível identificar o vendedor pelo token do Mercado Livre.'
            );
        }

        if (
            (string) $connection->mercadolivre_user_id
            !== $sellerId
        ) {
            Log::warning(
                '[Mercado Livre] Atualizando seller_id da conexão.',
                [
                    'connection_id' => $connection->id,
                    'antigo' => $connection->mercadolivre_user_id,
                    'novo' => $sellerId,
                ]
            );

            $connection->mercadolivre_user_id = $sellerId;
            $connection->save();
        }

        $offset = 0;
        $limit = 50;

        while (true) {
            $pagina = $this->buscarPedidos(
                $connection,
                $sellerId,
                $offset,
                $limit
            );

            $pedidos = $pagina['results'] ?? [];

            if (empty($pedidos)) {
                break;
            }

            $resultado['total_encontrados'] += count($pedidos);

            foreach ($pedidos as $order) {
                $orderId = (string) data_get(
                    $order,
                    'id'
                );

                if (!$orderId) {
                    continue;
                }

                try {
                    $existia = Pedido::where(
                        'origem',
                        'mercadolivre'
                    )
                        ->where(
                            'pedido_externo',
                            $orderId
                        )
                        ->exists();

                    $this->salvarPedidoComDados(
                        $connection,
                        $order
                    );

                    $resultado['processados']++;

                    if ($existia) {
                        $resultado['atualizados']++;
                    } else {
                        $resultado['criados']++;
                    }

                    Log::info(
                        '[Mercado Livre] Pedido importado.',
                        [
                            'order_id' => $orderId,
                        ]
                    );
                } catch (\Throwable $e) {
                    $resultado['erros']++;

                    $resultado['detalhes_erros'][] = [
                        'order_id' => $orderId,
                        'erro' => $e->getMessage(),
                    ];

                    Log::error(
                        '[Mercado Livre] Erro ao importar pedido.',
                        [
                            'order_id' => $orderId,
                            'erro' => $e->getMessage(),
                            'arquivo' => $e->getFile(),
                            'linha' => $e->getLine(),
                        ]
                    );
                }
            }

            $total = (int) data_get(
                $pagina,
                'paging.total',
                0
            );

            $offset += count($pedidos);

            if (
                $offset >= $total
                || count($pedidos) < $limit
            ) {
                break;
            }

            usleep(150000);
        }

        return $resultado;
    }

    protected function buscarPedidos(
        MercadoLivreConnection $connection,
        string $sellerId,
        int $offset,
        int $limit
    ): array {
        return $this->api->get(
            $connection,
            '/orders/search',
            [
                'seller' => $sellerId,
                'sort' => 'date_desc',
                'offset' => $offset,
                'limit' => $limit,
            ]
        );
    }

    public function salvarPedido(
        MercadoLivreConnection $connection,
        string $orderId
    ): Pedido {
        $order = $this->api->get(
            $connection,
            "/orders/{$orderId}"
        );

        return $this->salvarPedidoComDados(
            $connection,
            $order
        );
    }

    protected function salvarPedidoComDados(
        MercadoLivreConnection $connection,
        array $order
    ): Pedido {
        $dados = $this->montarFinanceiro(
            $connection,
            $order
        );

        $financeiro = $dados['financeiro'];
        $shipment = $dados['shipment'];
        $discounts = $dados['discounts'];

        return DB::transaction(function () use (
            $order,
            $financeiro,
            $shipment,
            $discounts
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

            $valorProdutos =
                $this->getOrderProductsValue(
                    $order
                );

            $valorFrete =
                (float) (
                    $financeiro['frete_vendedor'] ?? 0
                );

            $valorDesconto =
                (float) (
                    $financeiro['descontos'] ?? 0
                );

            $taxasMarketplace =
                (float) (
                    $financeiro['comissao'] ?? 0
                );

            $valorTotal =
                (float) (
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
                round($valorProdutos, 2);

            $pedido->valor_frete =
                round($valorFrete, 2);

            $pedido->valor_desconto =
                round($valorDesconto, 2);

            $pedido->valor_total =
                round($valorTotal, 2);

            $pedido->taxas_marketplace =
                round($taxasMarketplace, 2);

            $pedido->valor_repasse =
                round(
                    (float) (
                        $financeiro[
                            'valor_liquido_estimado'
                        ] ?? 0
                    ),
                    2
                );

            $pedido->transportadora =
                $this->getCarrier(
                    $shipment
                );

            $pedido->codigo_rastreio =
                $this->getTrackingCode(
                    $shipment
                );

            $pedido->endereco_entrega =
                $this->getShippingAddress(
                    $shipment
                );

            $pedido->dados_marketplace = [
                'order' => $order,
                'financeiro' => $financeiro,
                'discounts' => $discounts,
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
                $quantidade =
                    (int) (
                        $item['quantity'] ?? 0
                    );

                $precoUnitario =
                    (float) (
                        $item['unit_price'] ?? 0
                    );

                $valorTotalItem =
                    $quantidade
                    * $precoUnitario;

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
                    )
                    ?? data_get(
                        $item,
                        'item.seller_custom_field'
                    );

                $produto = null;
                $variacaoProduto = null;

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

                if (
                    !$produto
                    && $marketplaceItemId
                ) {
                    $produto =
                        Product::where(
                            'mercadolivre_item_id',
                            $marketplaceItemId
                        )->first();

                    if (
                        $produto
                        && $variationId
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

                if (
                    !$produto
                    && $skuMarketplace
                ) {
                    $produto =
                        Product::where(
                            'sku',
                            $skuMarketplace
                        )->first();
                }

                $custoUnitario = 0;

                if ($variacaoProduto) {
                    $custoUnitario =
                        (float) (
                            $variacaoProduto->custo
                            ?? 0
                        );
                } elseif ($produto) {
                    $custoUnitario =
                        (float) (
                            $produto->preco_custo
                            ?? 0
                        );
                }

                $custoItem =
                    $custoUnitario
                    * $quantidade;

                $lucroItem =
                    $valorTotalItem
                    - $custoItem;

                $custoTotal += $custoItem;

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
                    $this->getItemVariation(
                        $item
                    );

                $pedidoItem->quantidade =
                    $quantidade;

                $pedidoItem->preco_unitario =
                    round($precoUnitario, 2);

                $pedidoItem->valor_total =
                    round($valorTotalItem, 2);

                $pedidoItem->custo =
                    round($custoItem, 2);

                $pedidoItem->lucro =
                    round($lucroItem, 2);

                $pedidoItem->dados_marketplace =
                    $item;

                $pedidoItem->save();

                if (!$produto) {
                    Log::warning(
                        '[Mercado Livre] Produto não encontrado.',
                        [
                            'pedido_id' =>
                                $order['id'] ?? null,
                            'item_id' =>
                                $marketplaceItemId,
                            'variation_id' =>
                                $variationId,
                            'sku' =>
                                $skuMarketplace,
                        ]
                    );
                }
            }

            $pedido->custo_total =
                round(
                    $custoTotal,
                    2
                );

            $lucroBruto =
                $valorTotal
                - $taxasMarketplace
                - $valorFrete
                - $valorDesconto
                - $custoTotal;

            $pedido->lucro_bruto =
                round(
                    $lucroBruto,
                    2
                );

            if (
                Schema::hasColumn(
                    'pedidos',
                    'margem_percentual'
                )
            ) {
                $pedido->margem_percentual =
                    $valorTotal > 0
                        ? round(
                            (
                                $lucroBruto
                                / $valorTotal
                            ) * 100,
                            2
                        )
                        : 0;
            }

            $pedido->save();

            return $pedido->load('itens');
        });
    }

    protected function montarFinanceiro(
        MercadoLivreConnection $connection,
        array $order
    ): array {
        $orderId = (string) (
            $order['id'] ?? ''
        );

        $discounts =
            $this->getDiscounts(
                $connection,
                $orderId
            );

        $shippingId =
            data_get(
                $order,
                'shipping.id'
            );

        $shipment = [];

        if ($shippingId) {
            $shipment =
                $this->getShipment(
                    $connection,
                    $shippingId
                );
        } else {
            $shipment =
                $this->getShipmentFromOrder(
                    $connection,
                    $orderId
                );

            $shippingId =
                data_get(
                    $shipment,
                    'id'
                );
        }

        $shippingCosts =
            $this->getShippingCosts(
                $connection,
                $shippingId
            );

        $valorVenda =
            (float) (
                $order['total_amount'] ?? 0
            );

        $comissao =
            $this->getComissao(
                $order
            );

        $freteVendedor =
            $this->getSellerShippingCost(
                $shippingCosts,
                $connection
            );

        if (
            $freteVendedor <= 0
            && $shipment
        ) {
            $freteVendedor =
                $this->findShippingCost(
                    $shipment
                );
        }

        $descontoTotal =
            $this->getDiscountTotal(
                $discounts
            );

        $valorLiquido =
            $valorVenda
            - $comissao
            - $freteVendedor
            - $descontoTotal;

        $payment =
            data_get(
                $order,
                'payments.0',
                []
            );

        return [
            'order' => $order,
            'discounts' => $discounts,
            'shipment' => $shipment,
            'shipping_costs' => $shippingCosts,
            'financeiro' => [
                'pedido' =>
                    $order['id'] ?? null,

                'payment_id' =>
                    $payment['id'] ?? null,

                'shipping_id' =>
                    $shippingId,

                'pack_id' =>
                    $order['pack_id'] ?? null,

                'valor_venda' =>
                    round(
                        $valorVenda,
                        2
                    ),

                'comissao' =>
                    round(
                        $comissao,
                        2
                    ),

                'frete_vendedor' =>
                    round(
                        $freteVendedor,
                        2
                    ),

                'descontos' =>
                    round(
                        $descontoTotal,
                        2
                    ),

                'valor_liquido_estimado' =>
                    round(
                        $valorLiquido,
                        2
                    ),

                'money_release_status' =>
                    $payment[
                        'money_release_status'
                    ] ?? null,

                'money_release_date' =>
                    $payment[
                        'money_release_date'
                    ] ?? null,

                'money_release_days' =>
                    $payment[
                        'money_release_days'
                    ] ?? null,

                'status' =>
                    $order['status'] ?? null,

                'currency_id' =>
                    $order['currency_id'] ?? 'BRL',
            ],
        ];
    }

    protected function getDiscounts(
        MercadoLivreConnection $connection,
        string $orderId
    ): array {
        if (!$orderId) {
            return [
                'details' => []
            ];
        }

        try {
            return $this->api->get(
                $connection,
                "/orders/{$orderId}/discounts"
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Não foi possível consultar descontos.',
                [
                    'order_id' => $orderId,
                    'erro' => $e->getMessage(),
                ]
            );

            return [
                'details' => []
            ];
        }
    }

    protected function getShipment(
        MercadoLivreConnection $connection,
        $shippingId
    ): array {
        if (!$shippingId) {
            return [];
        }

        try {
            return $this->api->get(
                $connection,
                "/shipments/{$shippingId}",
                [
                    'views' =>
                        'origin,destination'
                ],
                [
                    'x-format-new' =>
                        'true',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Erro ao consultar shipment.',
                [
                    'shipping_id' => $shippingId,
                    'erro' => $e->getMessage(),
                ]
            );

            return [];
        }
    }

    protected function getShipmentFromOrder(
        MercadoLivreConnection $connection,
        string $orderId
    ): array {
        if (!$orderId) {
            return [];
        }

        try {
            $response = $this->api->get(
                $connection,
                "/orders/{$orderId}/shipments",
                [],
                [
                    'X-New-Domain' =>
                        'true',
                ]
            );

            if (
                isset($response[0])
                && is_array($response[0])
            ) {
                foreach ($response as $shipment) {
                    if (
                        ($shipment['type'] ?? null)
                        === 'forward'
                    ) {
                        return $this->getShipment(
                            $connection,
                            $shipment['id'] ?? null
                        );
                    }
                }

                return [];
            }

            if (
                isset($response['id'])
            ) {
                return $this->getShipment(
                    $connection,
                    $response['id']
                );
            }

            return [];
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Não foi possível localizar shipment pelo pedido.',
                [
                    'order_id' => $orderId,
                    'erro' => $e->getMessage(),
                ]
            );

            return [];
        }
    }

    protected function getShippingCosts(
        MercadoLivreConnection $connection,
        $shippingId
    ): array {
        if (!$shippingId) {
            return [];
        }

        try {
            return $this->api->get(
                $connection,
                "/shipments/{$shippingId}/costs",
                [],
                [
                    'x-format-new' =>
                        'true',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning(
                '[Mercado Livre] Erro ao consultar custo do shipment.',
                [
                    'shipping_id' => $shippingId,
                    'erro' => $e->getMessage(),
                ]
            );

            return [];
        }
    }

    protected function getComissao(
        array $order
    ): float {
        $marketplaceFee = 0;

        foreach (
            $order['payments'] ?? []
            as $payment
        ) {
            if (
                isset(
                    $payment['marketplace_fee']
                )
                && is_numeric(
                    $payment['marketplace_fee']
                )
            ) {
                $marketplaceFee +=
                    (float) $payment[
                        'marketplace_fee'
                    ];
            }
        }

        if ($marketplaceFee > 0) {
            return round(
                $marketplaceFee,
                2
            );
        }

        $total = 0;

        foreach (
            $order['order_items'] ?? []
            as $item
        ) {
            $saleFee =
                (float) (
                    $item['sale_fee'] ?? 0
                );

            $quantity =
                (int) (
                    $item['quantity'] ?? 0
                );

            $total +=
                $saleFee
                * $quantity;
        }

        return round(
            $total,
            2
        );
    }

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
                $seller =
                    data_get(
                        $item,
                        'amounts.seller'
                    );

                if (
                    $seller !== null
                    && is_numeric($seller)
                ) {
                    $total +=
                        (float) $seller;
                } else {
                    $total +=
                        (float) (
                            data_get(
                                $item,
                                'amounts.total',
                                0
                            )
                        );
                }
            }
        }

        return round(
            $total,
            2
        );
    }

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
                )
                ===
                (string) (
                    $connection->mercadolivre_user_id
                )
            ) {
                $total +=
                    (float) (
                        $sender['cost'] ?? 0
                    );
            }
        }

        return round(
            $total,
            2
        );
    }

    protected function findShippingCost(
        array $shipment
    ): float {
        $paths = [
            'order_cost',
            'shipping_option.cost',
            'shipping_option.list_cost',
            'lead_time.cost',
            'cost',
            'shipping_cost',
        ];

        foreach ($paths as $path) {
            $value =
                data_get(
                    $shipment,
                    $path
                );

            if (
                is_numeric($value)
                && (float) $value > 0
            ) {
                return (float) $value;
            }
        }

        return 0;
    }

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
                )
                *
                (int) (
                    $item['quantity'] ?? 0
                );
        }

        return round(
            $total,
            2
        );
    }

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

    protected function getItemVariation(
        array $item
    ): ?string {
        $attributes =
            data_get(
                $item,
                'item.variation_attributes',
                []
            );

        if (!$attributes) {
            return null;
        }

        $variations = [];

        foreach (
            $attributes
            as $attribute
        ) {
            $name =
                $attribute['name'] ?? null;

            $value =
                $attribute['value_name']
                ?? null;

            if (
                $name
                && $value
            ) {
                $variations[] =
                    "{$name}: {$value}";
            }
        }

        return $variations
            ? implode(
                ' | ',
                $variations
            )
            : null;
    }

    public function getUsuario(
        MercadoLivreConnection $connection
    ): array {
        return $this->api->get(
            $connection,
            '/users/me'
        );
    }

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
}