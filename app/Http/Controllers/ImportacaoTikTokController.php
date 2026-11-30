<?php

namespace App\Http\Controllers;

use App\Imports\ImportacaoTikTok;
use App\Models\PedidoItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class ImportacaoTikTokController extends Controller
{
    public function index()
    {
        return view('tiktok.importacao');
    }

    public function lerArquivo(Request $request)
    {
set_time_limit(120);
    
        $request->validate([
            'arquivo' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        try {
            $arquivo = $request->file('arquivo');
            $importacao = new ImportacaoTikTok();

            Excel::import($importacao, $arquivo);

            if (empty($importacao->linhas)) {
                return back()->withErrors([
                    'arquivo' => 'O arquivo foi lido, mas nenhuma linha foi encontrada.',
                ]);
            }

            $resultadoSalvamento = $importacao->salvarPedidos();

            return view('tiktok.importacao', [
                'nomeArquivo' => $arquivo->getClientOriginalName(),
                'linhas' => $importacao->linhas,
                'resultadoSalvamento' => $resultadoSalvamento,
            ]);
        } catch (\Throwable $e) {
            Log::error('[TikTok] Erro na importação', [
                'mensagem' => $e->getMessage(),
                'arquivo' => $e->getFile(),
                'linha' => $e->getLine(),
            ]);

            return back()->withErrors([
                'arquivo' => 'Erro ao importar o arquivo: ' . $e->getMessage(),
            ]);
        }
    }

    public function importar(Request $request)
    {
        return $this->lerArquivo($request);
    }

    public function diagnosticarChicote()
    {
        $produtos = Product::with('variacoes')
            ->where('nome', 'like', '%Chicote%')
            ->get();

        dd($produtos->map(function ($produto) {
            return [
                'produto' => [
                    'id' => $produto->id,
                    'nome' => $produto->nome,
                    'sku' => $produto->sku,
                    'custo' => $produto->preco_custo,
                    'possui_variacao' => $produto->possui_variacao,
                ],
                'variacoes' => $produto->variacoes->map(function ($variacao) {
                    return [
                        'id' => $variacao->id,
                        'product_id' => $variacao->product_id,
                        'nome' => $variacao->nome,
                        'sku' => $variacao->sku,
                        'custo' => $variacao->custo,
                        'preco' => $variacao->preco,
                        'estoque' => $variacao->estoque,
                    ];
                })->values(),
            ];
        })->values()->toArray());
    }

    public function diagnosticarPedidoItems()
    {
        $colunas = Schema::getColumnListing('pedido_items');

        $pedidoItem = PedidoItem::query()
            ->with('produto')
            ->first();

        dd([
            'tabela' => 'pedido_items',
            'colunas_banco' => $colunas,
            'model_fillable' => (new PedidoItem())->getFillable(),
            'primeiro_registro' => $pedidoItem?->toArray(),
            'tem_product_variation_id_no_banco' => in_array(
                'product_variation_id',
                $colunas
            ),
        ]);
    }
}
