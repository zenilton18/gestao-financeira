<?php

namespace App\Jobs;

use App\Services\Shopee\ShopeeOrderService;
use App\Services\Vendas\Shopee\ImportadorPedidosShopee;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;


class ProcessShopeeOrder implements ShouldQueue
{
    use Queueable;


    public int $tries = 3;

    public int $timeout = 120;


    public function __construct(
        public string $orderSn
    ) {
    }



 public function handle(
    ShopeeOrderService $service,
    ImportadorPedidosShopee $importadorNovo
): void {

    Log::info('Processando pedido Shopee via Push', [
        'order_sn' => $this->orderSn,
    ]);

    // Estrutura nova (pedidos_marketplace): painel de vendas e tela de pedidos.
    // Separada da antiga: se uma falhar, a outra continua.
    try {
        Log::info('Pedido Shopee gravado na estrutura nova', [
            'order_sn' => $this->orderSn,
            'resultado' => $importadorNovo->importar($this->orderSn),
        ]);
    } catch (\Throwable $erro) {
        Log::error('Pedido Shopee: erro na estrutura nova', [
            'order_sn' => $this->orderSn,
            'erro' => $erro->getMessage(),
        ]);
    }

    $pedido = $service->syncOrder(
        $this->orderSn
    );


    Log::info('Pedido Shopee salvo/atualizado', [
        'order_sn' => $this->orderSn,
        'pedido_id' => $pedido->id ?? null,
    ]);

}
}