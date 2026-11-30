<?php

namespace App\Http\Controllers\Shopee;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\ShopeeConnection;
use App\Services\Shopee\ShopeeApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopeeProductController extends Controller
{
    public function __construct(
        protected ShopeeApiService $api
    ) {
    }

    /**
     * Tela de listagem (consulta o banco)
     */
   public function listarProdutosComDetalhes()
{
    $produtos = Product::with('variacoes')
        ->where('marketplace', 'shopee')
        ->orderBy('nome')
        ->paginate(20);

    $marketplace = 'shopee';

    return view(
        'shopee.produtos.listaProdutos',
        compact(
            'produtos',
            'marketplace'
        )
    );
}
    /**
     * Lista produtos da Shopee
     */
    private function listarProdutos()
    {
       
       
        return $this->api->get(
            '/api/v2/product/get_item_list',
            [
                'offset' => 0,
                'page_size' => 100,
                'item_status' => 'NORMAL'
            ]
        );
    }

    /**
     * Busca um produto
     */
    private function buscarProduto($itemId)
    {
        $resposta = $this->api->get(
            '/api/v2/product/get_item_base_info',
            [
                'item_id_list' => $itemId
            ]
        );

        return $resposta['response']['item_list'][0] ?? [];
    }

    /**
     * Busca variações
     */
    private function buscarVariacoes($itemId)
    {
        return $this->api->get(
            '/api/v2/product/get_model_list',
            [
                'item_id' => $itemId
            ]
        );
    }

    /**
     * Normaliza o produto
     */
    private function normalizarProduto(array $produto)
    {
        $possuiVariacao = $produto['has_model'];

        $variacoes = [];
        $estoque = 0;
        $preco = null;

        if ($possuiVariacao) {

            $models = $this->buscarVariacoes($produto['item_id']);

            foreach ($models['response']['model'] ?? [] as $model) {

                $variacoes[] = [

                    'model_id' => $model['model_id'],

                    'nome' => $model['model_name'],

                    'sku' => $model['model_sku'],

                    'preco' => $model['price_info'][0]['current_price'] ?? 0,

                    'estoque' => $model['stock_info_v2']['summary_info']['total_available_stock'] ?? 0,

                ];

                $estoque += $model['stock_info_v2']['summary_info']['total_available_stock'] ?? 0;
            }

            $preco = $variacoes[0]['preco'] ?? 0;

        } else {

            $estoque = $produto['stock_info_v2']['summary_info']['total_available_stock'] ?? 0;

            $preco = $produto['price_info'][0]['current_price'] ?? 0;
        }

        return [

            'item_id' => $produto['item_id'],

            'nome' => $produto['item_name'],

            'sku' => $produto['item_sku'],

            'marca' => $produto['brand']['original_brand_name'] ?? null,

            'categoria' => $produto['category_id'],

            'imagem' => $produto['image']['image_url_list'][0] ?? null,

            'status' => $produto['item_status'],

            'possui_variacao' => $possuiVariacao,

            'estoque_total' => $estoque,

            'preco_venda' => $preco,

            'peso' => $produto['weight'],

            'comprimento' => $produto['dimension']['package_length'],

            'largura' => $produto['dimension']['package_width'],

            'altura' => $produto['dimension']['package_height'],

            'variacoes' => $variacoes,
        ];
    }

    /**
     * Salva no banco
     */
    /**
 * Salva um produto da Shopee no banco.
 */
private function salvarProduto(array $produto)
{
    $connection = ShopeeConnection::first();

    if (!$connection) {
        throw new RuntimeException(
            'Nenhuma conexão ativa com a Shopee encontrada.'
        );
    }

    $product = Product::updateOrCreate(

        [
            'shopee_item_id' => $produto['item_id'],
        ],

        [
            /*
             * Identifica que este produto pertence à Shopee.
             */
            'marketplace' => 'shopee',

            /*
             * Conta / loja Shopee.
             */
            'shop_id' => $connection->shop_id,

            /*
             * Dados principais.
             */
            'nome' => $produto['nome'],

            'sku' => $produto['sku'],

            'marca' => $produto['marca'],

            'categoria_id' => $produto['categoria'],

            'imagem' => $produto['imagem'],

            'status' => $produto['status'],

            /*
             * Variações.
             */
            'possui_variacao' => $produto['possui_variacao'],

            /*
             * Estoque.
             */
            'estoque_total' => $produto['estoque_total'],

            /*
             * Dimensões.
             */
            'peso' => $produto['peso'],

            'comprimento' => $produto['comprimento'],

            'largura' => $produto['largura'],

            'altura' => $produto['altura'],

            /*
             * Preço.
             */
            'preco_venda' => $produto['preco_venda'],
        ]
    );


    /*
     |--------------------------------------------------------------------------
     | Variações
     |--------------------------------------------------------------------------
     |
     | A sincronização da Shopee recria as variações para garantir
     | que alterações de SKU, preço e estoque sejam atualizadas.
     |
     */

    $product->variacoes()->delete();


    foreach ($produto['variacoes'] ?? [] as $variacao) {

        ProductVariation::create([

            /*
             * Produto principal.
             */
            'product_id' => $product->id,

            /*
             * ID da variação na Shopee.
             */
            'shopee_model_id' => $variacao['model_id'],

            /*
             * Mercado Livre não utiliza este campo.
             */
            'mercadolivre_variation_id' => null,

            /*
             * Dados da variação.
             */
            'nome' => $variacao['nome'],

            'sku' => $variacao['sku'],

            'preco' => $variacao['preco'],

            'estoque' => $variacao['estoque'],

            /*
             * Custo é interno do sistema.
             */
            'custo' => $variacao['custo'] ?? 0,
        ]);
    }


    return $product;
}

    /**
     * Sincroniza com a Shopee
     */
    public function sincronizarProdutos()
    {
        $lista = $this->listarProdutos();

        foreach ($lista['response']['item'] as $item) {

            $produto = $this->buscarProduto($item['item_id']);

            if (empty($produto)) {
                continue;
            }

            $produto = $this->normalizarProduto($produto);

            $this->salvarProduto($produto);
        }

        return redirect('/shopee/produtos/lista')
            ->with('success', 'Produtos sincronizados com sucesso.');
    }
    public function editar($id)
    {
     
        $produto = Product::with('variacoes')
            ->findOrFail($id);

        return view(
            'shopee.produtos.editar',
            compact('produto')
        );
    }
   
public function atualizar(Request $request, $id)
{
    $produto = Product::findOrFail($id);

    $dados = $request->validate([
        'sku' => ['nullable', 'string', 'max:255'],
        'preco_custo' => ['nullable', 'numeric', 'min:0'],
        'preco_venda' => ['nullable', 'numeric', 'min:0'],
        'estoque_minimo' => ['nullable', 'integer', 'min:0'],
        'codigo_interno' => ['nullable', 'string', 'max:255'],
        'codigo_barras' => ['nullable', 'string', 'max:255'],
        'localizacao' => ['nullable', 'string', 'max:255'],
        'observacoes' => ['nullable', 'string'],
        'variacoes' => ['nullable', 'array'],
        'variacoes.*.id' => ['required', 'integer'],
        'variacoes.*.sku' => ['nullable', 'string', 'max:255'],
        'variacoes.*.custo' => ['nullable', 'numeric', 'min:0'],
    ]);

    $produto->update([
        'sku' => $dados['sku'] ?? null,
        'preco_custo' => $dados['preco_custo'] ?? 0,
        'preco_venda' => $dados['preco_venda'] ?? 0,
        'estoque_minimo' => $dados['estoque_minimo'] ?? 0,
        'codigo_interno' => $dados['codigo_interno'] ?? null,
        'codigo_barras' => $dados['codigo_barras'] ?? null,
        'localizacao' => $dados['localizacao'] ?? null,
        'observacoes' => $dados['observacoes'] ?? null,
    ]);

    foreach ($dados['variacoes'] ?? [] as $dadosVariacao) {
        $variacao = ProductVariation::where('id', $dadosVariacao['id'])
            ->where('product_id', $produto->id)
            ->first();

        if ($variacao) {
            $variacao->update([
                'sku' => $dadosVariacao['sku'] ?? null,
                'custo' => $dadosVariacao['custo'] ?? 0,
            ]);
        }
    }

    return redirect()
        ->route('shopee.produtos.editar', $produto->id)
        ->with('success', 'Produto atualizado com sucesso.');
}
}