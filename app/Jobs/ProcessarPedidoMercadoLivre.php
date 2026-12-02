<?php

namespace App\Jobs;

use App\Models\MercadoLivreConnection;
use App\Services\MercadoLivre\ImportadorPedidosMercadoLivre;
use App\Services\MercadoLivre\MercadoLivreOrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Processa na fila um pedido avisado pelo webhook do Mercado Livre.
 * O webhook só enfileira e responde na hora: o ML desiste se a resposta demora mais de ~1 segundo.
 */
class ProcessarPedidoMercadoLivre implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public int $conexaoId,
        public string $pedidoId,
    ) {
    }

    public function handle(ImportadorPedidosMercadoLivre $importador, MercadoLivreOrderService $servicoAntigo): void
    {
        $conexao = MercadoLivreConnection::find($this->conexaoId);

        if (!$conexao) {
            return;
        }

        // Estrutura nova (pedidos_marketplace): painel de vendas e tela de pedidos
        try {
            Log::info('[Mercado Livre Webhook] Pedido gravado na estrutura nova.', [
                'order_id' => $this->pedidoId,
                'resultado' => $importador->importar($conexao, $this->pedidoId),
            ]);
        } catch (\Throwable $erro) {
            Log::error('[Mercado Livre Webhook] ERRO NA ESTRUTURA NOVA.', [
                'order_id' => $this->pedidoId,
                'erro' => $erro->getMessage(),
            ]);
        }

        // Estrutura antiga (tabela pedidos), mantida enquanto as telas antigas existirem
        try {
            $pedido = $servicoAntigo->salvarPedido($conexao, $this->pedidoId);

            Log::info('[Mercado Livre Webhook] PEDIDO PROCESSADO COM SUCESSO.', [
                'order_id' => $this->pedidoId,
                'pedido_id' => $pedido->id ?? null,
            ]);
        } catch (\Throwable $erro) {
            Log::error('[Mercado Livre Webhook] ERRO AO PROCESSAR PEDIDO.', [
                'order_id' => $this->pedidoId,
                'erro' => $erro->getMessage(),
            ]);
        }
    }
}
