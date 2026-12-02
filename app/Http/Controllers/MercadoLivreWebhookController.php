<?php

namespace App\Http\Controllers;

use App\Models\MercadoLivreConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MercadoLivreWebhookController extends Controller
{
    public function receber(Request $request)
    {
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

        // Responde na hora e processa na fila: o ML desiste se a resposta demora mais de ~1 segundo
        // (antes o pedido era buscado aqui mesmo e as notificações davam tempo esgotado).
        \App\Jobs\ProcessarPedidoMercadoLivre::dispatch($connection->id, (string) $orderId);

        return response()->json(['ok' => true]);
    }
}
