<?php

namespace App\Http\Controllers\MercadoLivre;

use App\Http\Controllers\Controller;
use App\Services\MercadoLivre\MercadoLivreOrderService;
use Illuminate\Http\Request;

class MercadoLivreOrderController extends Controller
{
    public function index(Request $request, MercadoLivreOrderService $service)
    {
        $orderId = $request->get('order_id');

        if (!$orderId) {
            return response()->json([
                'success' => false,
                'message' => 'Informe o order_id.',
            ], 422);
        }

        try {
            $connection = $service->getConnection(
                $request->user()->id,
                $request->integer('connection_id') ?: null
            );

            $resultado = $service->getOrderFinanceiro(
                $connection,
                (string) $orderId
            );

            return response()->json([
                'success' => true,
                'order_id' => $orderId,
                'resultado' => $resultado,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    public function importar(Request $request, MercadoLivreOrderService $service)
    {
        $orderId = $request->get('order_id');

        if (!$orderId) {
            return response()->json([
                'success' => false,
                'message' => 'Informe o order_id.',
            ], 422);
        }

        try {
            $connection = $service->getConnection(
                $request->user()->id,
                $request->integer('connection_id') ?: null
            );

            $pedido = $service->salvarPedido(
                $connection,
                (string) $orderId
            );

            return response()->json([
                'success' => true,
                'message' => 'Pedido importado com sucesso.',
                'pedido' => $pedido,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

   


public function importarTodos(
    Request $request,
    MercadoLivreOrderService $service
) {
    $dados = $request->validate([
        'periodo' => 'required|integer|between:0,4',
        'offset' => 'nullable|integer|min:0',
    ]);

    try {
        $connection = $service->getConnection(auth()->id(), 5);

        $resultado = $service->importarTodos(
            $connection,
            (int) $dados['periodo'],
            (int) ($dados['offset'] ?? 0)
        );

        return response()->json([
            'success' => true,
            'loja' => $connection->nickname,
            'mercadolivre_user_id' => $connection->mercadolivre_user_id,
            'resultado' => $resultado,
        ]);
    } catch (\Throwable $e) {
        \Log::error('Erro ao importar pedidos do Mercado Livre', [
            'erro' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}



}
