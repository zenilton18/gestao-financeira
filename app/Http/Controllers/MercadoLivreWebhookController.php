<?php

namespace App\Http\Controllers;

use App\Models\MercadoLivreConnection;
use App\Services\MercadoLivre\ImportadorPedidosMercadoLivre;
use App\Services\MercadoLivre\MercadoLivreOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MercadoLivreWebhookController extends Controller
{
    public function receber(
        Request $request,
        MercadoLivreOrderService $mercadoLivreOrderService,
        ImportadorPedidosMercadoLivre $importadorPedidos
    ) {
        $corpo = $request->getContent();
        $dados = json_decode($corpo, true);

        Log::info('[Mercado Livre Webhook] REQUISIÇÃO RECEBIDA', [
            'content_type' => $request->header('Content-Type'),
            'content_length' => $request->header('Content-Length'),
            'corpo' => $corpo,
            'dados_json' => $dados,
            'request_all' => $request->all(),
        ]);

        if (!is_array($dados)) {
            Log::warning('[Mercado Livre Webhook] Corpo não é um JSON válido.', [
                'corpo' => $corpo,
                'erro_json' => json_last_error_msg(),
            ]);

            return response()->json(['ok' => true]);
        }

        $resource = $dados['resource'] ?? null;
        $mercadoLivreUserId = $dados['user_id'] ?? null;
        $topic = $dados['topic'] ?? null;

        Log::info('[Mercado Livre Webhook] Dados identificados.', [
            'resource' => $resource,
            'user_id' => $mercadoLivreUserId,
            'topic' => $topic,
        ]);

        if (!$resource || !$mercadoLivreUserId) {
            Log::warning('[Mercado Livre Webhook] Resource ou user_id não informado.', [
                'dados' => $dados,
            ]);

            return response()->json(['ok' => true]);
        }

        if ($topic !== 'orders_v2') {
            Log::info('[Mercado Livre Webhook] Tópico ignorado.', [
                'topic' => $topic,
                'resource' => $resource,
            ]);

            return response()->json(['ok' => true]);
        }

        if (!preg_match('/\/orders\/(\d+)/', $resource, $matches)) {
            Log::warning('[Mercado Livre Webhook] Não foi possível identificar o ID do pedido.', [
                'resource' => $resource,
            ]);

            return response()->json(['ok' => true]);
        }

        $orderId = $matches[1];

        Log::info('[Mercado Livre Webhook] ID do pedido identificado.', [
            'order_id' => $orderId,
        ]);

        $connection = MercadoLivreConnection::where('mercadolivre_user_id', $mercadoLivreUserId)
            ->where('active', true)
            ->latest()
            ->first();

        if (!$connection) {
            Log::warning('[Mercado Livre Webhook] Conexão não encontrada.', [
                'mercadolivre_user_id' => $mercadoLivreUserId,
                'order_id' => $orderId,
            ]);

            return response()->json(['ok' => true]);
        }

        Log::info('[Mercado Livre Webhook] Conexão encontrada.', [
            'connection_id' => $connection->id,
            'mercadolivre_user_id' => $mercadoLivreUserId,
            'order_id' => $orderId,
        ]);

        // Estrutura nova (pedidos_marketplace): painel de vendas e tela de pedidos
        try {
            $resultado = $importadorPedidos->importar($connection, (string) $orderId);

            Log::info('[Mercado Livre Webhook] Pedido gravado na estrutura nova.', [
                'order_id' => $orderId,
                'resultado' => $resultado,
            ]);
        } catch (\Throwable $e) {
            Log::error('[Mercado Livre Webhook] ERRO NA ESTRUTURA NOVA.', [
                'order_id' => $orderId,
                'erro' => $e->getMessage(),
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
            ]);
        }

        // Estrutura antiga (tabela pedidos), mantida enquanto as telas antigas existirem
        try {
            Log::info('[Mercado Livre Webhook] Iniciando salvamento do pedido.', [
                'order_id' => $orderId,
            ]);

            $pedido = $mercadoLivreOrderService->salvarPedido(
                $connection,
                (string) $orderId
            );

            Log::info('[Mercado Livre Webhook] PEDIDO PROCESSADO COM SUCESSO.', [
                'order_id' => $orderId,
                'pedido_id' => $pedido->id,
                'topic' => $topic,
            ]);
        } catch (\Throwable $e) {
            Log::error('[Mercado Livre Webhook] ERRO AO PROCESSAR PEDIDO.', [
                'order_id' => $orderId,
                'mercadolivre_user_id' => $mercadoLivreUserId,
                'erro' => $e->getMessage(),
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
