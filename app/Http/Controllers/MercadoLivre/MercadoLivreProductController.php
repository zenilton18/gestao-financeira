<?php

namespace App\Http\Controllers\MercadoLivre;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\MercadoLivre\MercadoLivreProductService;
use Illuminate\Http\Request;

class MercadoLivreProductController extends Controller
{
    /**
     * Consulta/sincroniza produtos do Mercado Livre.
     */
    public function show(
        Request $request,
        MercadoLivreProductService $service
    ) {
        try {

            $connection = $service->getConnection(
                $request->user()->id
            );

            $resultado = $service->sincronizarProdutos(
                $connection
            );

            return response()->json([
                'success' => true,
                'resultado' => $resultado,
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Lista os produtos do Mercado Livre
     * que já estão salvos no banco.
     */
    public function listar()
    {
        $produtos = Product::with('variacoes')
            ->where('marketplace', 'mercadolivre')
            ->orderBy('nome')
            ->paginate(20);

        $marketplace = 'mercadolivre';

        return view(
            'shopee.produtos.listaProdutos',
            compact(
                'produtos',
                'marketplace'
            )
        );
    }


    /**
     * Sincroniza os produtos do Mercado Livre.
     */
    public function sincronizar(
        Request $request,
        MercadoLivreProductService $service
    ) {
        try {

            $connection = $service->getConnection(
                $request->user()->id
            );

            $resultado = $service->sincronizarProdutos(
                $connection
            );

            return redirect()
                ->route('mercadolivre.produtos.lista')
                ->with(
                    'success',
                    'Mercado Livre sincronizado. ' .
                    $resultado['criados'] .
                    ' criados, ' .
                    $resultado['atualizados'] .
                    ' atualizados.'
                );

        } catch (\Throwable $e) {

            return redirect()
                ->route('mercadolivre.produtos.lista')
                ->with(
                    'error',
                    'Erro ao sincronizar Mercado Livre: ' .
                    $e->getMessage()
                );
        }
    }


    /**
     * Edita um produto do Mercado Livre.
     */
    public function editar($id)
    {
        $produto = Product::with('variacoes')
            ->where('marketplace', 'mercadolivre')
            ->findOrFail($id);

        return view(
            'shopee.produtos.editar',
            compact('produto')
        );
    }


    /**
     * Localiza a conexão ativa do Mercado Livre.
     *
     * Mantido aqui por compatibilidade caso alguma parte
     * do sistema utilize este método diretamente.
     */
    protected function getConnection(
        int $userId
    ) {
        return \App\Models\MercadoLivreConnection::where(
            'user_id',
            $userId
        )
            ->where('active', true)
            ->latest()
            ->firstOrFail();
    }
}