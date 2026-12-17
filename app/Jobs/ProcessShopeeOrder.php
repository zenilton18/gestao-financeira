<?php

namespace App\Jobs;

use App\Models\ShopeeConnection;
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
        public string $orderSn,
        public ?string $shopId = null,
    ) {
    }


    public function handle(
        ShopeeOrderService $service,
        ImportadorPedidosShopee $importadorNovo
    ): void {

        Log::info('Processando pedido Shopee via Push', [
            'order_sn' => $this->orderSn,
            'shop_id' => $this->shopId,
        ]);

        // cada loja Shopee (Bianca, Zenilton) tem a sua conexão; sem shop_id usa a primeira
        $importador = $this->shopId ? $importadorNovo->paraLoja($this->shopId) : $importadorNovo;

        if (!$importador) {
            Log::warning('Pedido Shopee de loja não conectada', ['order_sn' => $this->orderSn, 'shop_id' => $this->shopId]);

            return;
        }

        // Estrutura nova (pedidos_marketplace): painel de vendas e tela de pedidos.
        // Separada da antiga: se uma falhar, a outra continua.
        try {
            Log::info('Pedido Shopee gravado na estrutura nova', [
                'order_sn' => $this->orderSn,
                'resultado' => $importador->importar($this->orderSn),
            ]);
        } catch (\Throwable $erro) {
            Log::error('Pedido Shopee: erro na estrutura nova', [
                'order_sn' => $this->orderSn,
                'erro' => $erro->getMessage(),
            ]);
        }

        // a estrutura antiga só conhece a primeira loja conectada
        $primeira = ShopeeConnection::orderBy('id')->value('shop_id');
        if ($this->shopId && (string) $primeira !== (string) $this->shopId) {
            return;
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
