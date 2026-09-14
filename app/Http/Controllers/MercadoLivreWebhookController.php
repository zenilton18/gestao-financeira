<?php

namespace App\Http\Controllers;

use App\Models\MercadoLivreConnection;
use App\Services\MercadoLivre\MercadoLivreOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MercadoLivreWebhookController extends Controller
{
    public function receber(Request $request, MercadoLivreOrderService $mercadoLivreOrderService)
    {
        $dados = $request->all();

        Log::info('[Mercado Livre] Webhook recebido.', [
            'dados' => $dados,
        ]);

        $resource = $dados['resource'] ?? null;
        $mercadoLivreUserId = $dados['user_id'] ?? null;
        $topic = $dados['topic'] ?? null;

        if (!$resource || !$mercadoLivreUserId) {
            Log::warning('[Mercado Livre] Webhook sem resource ou user_id.', [
                'dados' => $dados,
            ]);

            return response()->json(['ok' => true]);
        }

        if ($topic !== 'orders_v2') {
            Log::info('[Mercado Livre] Webhook ignorado por tópico.', [
                'topic' => $topic,
                'resource' => $resource,
            ]);

            return response()->json(['ok' => true]);
        }

        preg_match('/\/orders\/(\d+)/', $resource, $matches);

        $orderId = $matches[1] ?? null;

        if (!$orderId) {
            Log::warning('[Mercado Livre] Não foi possível identificar o ID do pedido.', [
                'resource' => $resource,
            ]);

            return response()->json(['ok' => true]);
        }

        $connection = MercadoLivreConnection::where('mercadolivre_user_id', $mercadoLivreUserId)
            ->where('active', true)
            ->latest()
            ->first();

        if (!$connection) {
            Log::warning('[Mercado Livre] Conexão não encontrada.', [
                'mercadolivre_user_id' => $mercadoLivreUserId,
                'order_id' => $orderId,
            ]);

            return response()->json(['ok' => true]);
        }

        try {
            $pedido = $mercadoLivreOrderService->salvarPedido(
                $connection,
                (string) $orderId
            );

            Log::info('[Mercado Livre] Pedido processado pelo webhook.', [
                'order_id' => $orderId,
                'pedido_id' => $pedido->id,
                'topic' => $topic,
            ]);
        } catch (\Throwable $e) {
            Log::error('[Mercado Livre] Erro ao processar webhook.', [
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
