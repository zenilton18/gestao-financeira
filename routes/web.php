<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\ShopeeAuthController;
use App\Http\Controllers\Shopee\ShopeeProductController;
use App\Http\Controllers\ShopeeDashboardController;
use App\Http\Controllers\ShopeeOrderController;
use App\Services\ShopeeService;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\DividaController;
use App\Http\Controllers\ShopeeWebhookController;
use App\Http\Controllers\MercadoLivre\MercadoLivreAuthController;
use App\Http\Controllers\MercadoLivre\MercadoLivreOrderController;
use App\Http\Controllers\MercadoLivre\MercadoLivreProductController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\PedidosGeral;
use App\Http\Controllers\MercadoLivreWebhookController;
use App\Models\Divida;
use App\Http\Controllers\ImportacaoTikTokController;
use App\Http\Controllers\FechamentoController;

Route::get('/fechamento', [FechamentoController::class, 'index'])
    ->name('fechamento.index');

Route::get('/tiktok/diagnosticar-pedido-items', [\App\Http\Controllers\ImportacaoTikTokController::class, 'diagnosticarPedidoItems']);

Route::get('/tiktok/diagnosticar-chicote', [\App\Http\Controllers\ImportacaoTikTokController::class, 'diagnosticarChicote']);



Route::get('/tiktok/importacao', [ImportacaoTikTokController::class, 'index'])->name('tiktok.importacao');
Route::post('/tiktok/importacao', [ImportacaoTikTokController::class, 'lerArquivo'])->name('tiktok.importar');
Route::post('/tiktok/importacao/confirmar', [ImportacaoTikTokController::class, 'confirmar'])->name('tiktok.importacao.confirmar');

/*
|--------------------------------------------------------------------------
| Contas / Dashboard
|--------------------------------------------------------------------------
*/

Route::post('/contas', [ContaController::class, 'store'])
    ->name('contas.store');

Route::get('/contas', [ContaController::class, 'create'])
    ->name('contas.create');

Route::patch('/contas/{id}/dar-baixa', [ContaController::class, 'darBaixa'])
    ->name('contas.darBaixa');

    Route::get('/diagnostico-tiktok', [\App\Http\Controllers\ShopeeDashboardController::class, 'diagnosticarTikTok']);


Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');
    Route::get('/dashboard/grafico', [
    DashboardController::class,
    'grafico'
])->name('dashboard.grafico');

Route::get('/dashboard/lancamentos-data', [
    DashboardController::class,
    'lancamentosPorData'
])->name('dashboard.lancamentos.data');

Route::get('/dividas', [DividaController::class, 'index'])
    ->name('dividas.index');

Route::get('/dividas/criar', [DividaController::class, 'create'])
    ->name('dividas.create');

Route::post('/dividas', [DividaController::class, 'store'])
    ->name('dividas.store');

Route::get('/dividas/{divida}', [DividaController::class, 'show'])
    ->name('dividas.show');

Route::post('/dividas/{divida}/lancamento', [DividaController::class, 'adicionarLancamento'])
    ->name('dividas.lancamento');
    Route::post('/dividas/{divida}/lancamento', [DividaController::class, 'adicionarLancamento'])
    ->name('dividas.adicionarLancamento');


Route::prefix('produtos')->group(function () {

    /*
     * Busca de produtos usada no cadastro financeiro.
     *
     * IMPORTANTE:
     * Esta rota precisa ficar antes de /{produto}.
     */

    Route::get('/buscar', [
        ContaController::class,
        'buscarProdutos'
    ])->name('produtos.buscar');


    Route::get('/', [
        ProdutoController::class,
        'listar'
    ])->name('produtos.listar');


    Route::get('/criar', [
        ProdutoController::class,
        'criar'
    ])->name('produtos.criar');


    Route::post('/', [
        ProdutoController::class,
        'salvar'
    ])->name('produtos.salvar');


    Route::get('/{produto}', [
        ProdutoController::class,
        'visualizar'
    ])->name('produtos.visualizar');


    Route::get('/{produto}/editar', [
        ProdutoController::class,
        'editar'
    ])->name('produtos.editar');


    Route::put('/{produto}', [
        ProdutoController::class,
        'atualizar'
    ])->name('produtos.atualizar');


    Route::delete('/{produto}', [
        ProdutoController::class,
        'excluir'
    ])->name('produtos.excluir');


    Route::post('/{produto}/estoque/adicionar', [
        ProdutoController::class,
        'adicionarEstoque'
    ])->name('produtos.estoque.adicionar');


    Route::post('/{produto}/estoque/retirar', [
        ProdutoController::class,
        'retirarEstoque'
    ])->name('produtos.estoque.retirar');

});

/*
|--------------------------------------------------------------------------
| Rotas Autenticadas
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {


    Route::get('pedidos/dashboard', [PedidosGeral::class, 'dashboard'])->name('pedidosgeral');
    
    /*
    |--------------------------------------------------------------------------
    | Connect & OAuth Shopee
    |--------------------------------------------------------------------------
    */

    // ?loja_id=2 diz de qual conta (Bianca, Zenilton) é a loja Shopee que vai ser autorizada
    Route::get('/shopee/connect', function (\Illuminate\Http\Request $request, ShopeeService $service) {
        session(['shopee_conectar_loja' => $request->integer('loja_id') ?: null]);

        return redirect()->away($service->getAuthorizationUrl());
    })->name('shopee.connect');

    Route::get('/shopee/callback', [ShopeeAuthController::class, 'callback'])
        ->name('shopee.callback');

    /*
    |--------------------------------------------------------------------------
    | Dashboard Shopee
    |--------------------------------------------------------------------------
    */

    Route::get('/', function () {
        return redirect()->route('painel.vendas');
    });

    Route::get('/shopee/dashboard', [PedidosGeral::class, 'dashboard'])
        ->name('shopee.dashboard');

    /*
    |--------------------------------------------------------------------------
    | Produtos Shopee
    |--------------------------------------------------------------------------
    */

    Route::prefix('shopee/produtos')->group(function () {

        Route::get('/sincronizar', [ShopeeProductController::class, 'sincronizarProdutos'])
            ->name('shopee.produtos.sincronizar');

        Route::get('/lista', [ShopeeProductController::class, 'listarProdutosComDetalhes'])
            ->name('shopee.produtos.lista');

        Route::get('/{id}/editar', [ShopeeProductController::class, 'editar'])
            ->name('shopee.produtos.editar');

        Route::put('/{id}', [ShopeeProductController::class, 'atualizar'])
            ->name('shopee.produtos.atualizar');
    });

    /*
    |--------------------------------------------------------------------------
    | Pedidos Shopee
    |--------------------------------------------------------------------------
    */

    Route::prefix('shopee/orders')->group(function () {

        Route::get('/lista', [ShopeeOrderController::class, 'index'])
            ->name('orders.index');

        Route::get('/sync', [ShopeeOrderController::class, 'sync'])
            ->name('shopee.orders.sync');

        Route::post('/etiquetas', [ShopeeOrderController::class, 'imprimirEtiquetas'])
            ->name('shopee.orders.etiquetas');

        Route::get('/{order}', [ShopeeOrderController::class, 'show'])
            ->name('shopee.orders.show');

        Route::post('/{order}/sync', [ShopeeOrderController::class, 'syncOne'])
            ->name('shopee.orders.syncOne');
    });

    /*
    |--------------------------------------------------------------------------
    | Financeiro
    |--------------------------------------------------------------------------
    */

    Route::get('/lancamento/cadastro', function () {
        return view('cadastroLancamento');
    })->name('financeiro.lancamento');

    Route::post('/financeiro/salvar', [FinanceiroController::class, 'store'])
        ->name('financeiro.salvar');

    /*
    |--------------------------------------------------------------------------
    | Mercado Livre
    |--------------------------------------------------------------------------
    */

    Route::prefix('mercadolivre')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Autenticação
        |--------------------------------------------------------------------------
        */

        Route::get('/auth', [MercadoLivreAuthController::class, 'redirect'])
            ->name('mercadolivre.auth');

        Route::get('/callback', [MercadoLivreAuthController::class, 'callback'])
            ->name('mercadolivre.callback');

        /*
        |--------------------------------------------------------------------------
        | Pedidos
        |--------------------------------------------------------------------------
        */

        Route::get('/orders', [MercadoLivreOrderController::class, 'index'])
            ->name('mercadolivre.orders');

        Route::get('/pedidos/importar', [MercadoLivreOrderController::class, 'importar'])
            ->name('mercadolivre.pedidos.importar');
        Route::get('/produtos',[MercadoLivreProductController::class, 'show']
            )->name('mercadolivre.produtos.show');
        Route::get('/pedidos/importar-todos', [MercadoLivreOrderController::class, 'importarTodos']
            )->name('mercadolivre.pedidos.importar.todos');

         
        Route::get(
            '/produtos',
            [MercadoLivreProductController::class, 'show']
        )->name('mercadolivre.produtos.show');

    Route::get(
        '/produtos/lista',
        [MercadoLivreProductController::class, 'listar']
    )->name('mercadolivre.produtos.lista');

    Route::get(
        '/produtos/sincronizar',
        [MercadoLivreProductController::class, 'sincronizar']
    )->name('mercadolivre.produtos.sincronizar');

    Route::get(
        '/produtos/{id}/editar',
        [MercadoLivreProductController::class, 'editar']
    )->name('mercadolivre.produtos.editar');
    });
});

/*
|--------------------------------------------------------------------------
| Autenticação Breeze
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';

/*
|--------------------------------------------------------------------------
| TikTok Shop — importação de planilha (novo)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('tiktok-shop')->name('tiktok-shop.')->group(function () {
    Route::get('/importar', [\App\Http\Controllers\TikTokShop\ImportacaoPlanilhaController::class, 'formulario'])
        ->name('importar');
    Route::post('/importar', [\App\Http\Controllers\TikTokShop\ImportacaoPlanilhaController::class, 'ler'])
        ->name('importar.ler');
    Route::post('/importar/confirmar', [\App\Http\Controllers\TikTokShop\ImportacaoPlanilhaController::class, 'confirmar'])
        ->name('importar.confirmar');
    Route::get('/importar-produtos', [\App\Http\Controllers\TikTokShop\ImportacaoProdutosController::class, 'formulario'])
        ->name('importar-produtos');
    Route::post('/importar-produtos', [\App\Http\Controllers\TikTokShop\ImportacaoProdutosController::class, 'importar'])
        ->name('importar-produtos.enviar');
});

/*
|--------------------------------------------------------------------------
| Catálogo de produtos (novo)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('catalogo')->name('catalogo.')->group(function () {
    Route::get('/produtos', [\App\Http\Controllers\Catalogo\ProdutoController::class, 'lista'])
        ->name('produtos');
    Route::put('/produtos/{produto}', [\App\Http\Controllers\Catalogo\ProdutoController::class, 'atualizar'])
        ->name('produtos.atualizar');
    Route::post('/pedidos/recalcular', [\App\Http\Controllers\Catalogo\ProdutoController::class, 'recalcularPedidos'])
        ->name('pedidos.recalcular');
    Route::get('/produtos/{produto}/juntar', [\App\Http\Controllers\Catalogo\ProdutoController::class, 'juntarFormulario'])
        ->name('produtos.juntar');
    Route::post('/produtos/{produto}/juntar', [\App\Http\Controllers\Catalogo\ProdutoController::class, 'juntar'])
        ->name('produtos.juntar.salvar');
});

/*
|--------------------------------------------------------------------------
| Lista de pedidos dos marketplaces (novo)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/vendas/pedidos', [\App\Http\Controllers\Vendas\PedidosController::class, 'lista'])
    ->name('vendas.pedidos');

/*
|--------------------------------------------------------------------------
| Painel de vendas (novo)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('painel-vendas')->name('painel.vendas')->group(function () {
    Route::get('/', [\App\Http\Controllers\Painel\PainelVendasController::class, 'index']);
    Route::post('/ads', [\App\Http\Controllers\Painel\PainelVendasController::class, 'salvarAds'])->name('.ads.salvar');
    Route::post('/ads/mercadolivre', [\App\Http\Controllers\Painel\PainelVendasController::class, 'atualizarAdsMercadoLivre'])->name('.ads.mercadolivre');
    Route::delete('/ads/{custoAds}', [\App\Http\Controllers\Painel\PainelVendasController::class, 'excluirAds'])->name('.ads.excluir');
});

/*
| Vigia da loja: alertas de promoções, rebate, ads, reputação e produtos parados
*/
Route::middleware('auth')->prefix('anuncios')->name('anuncios')->group(function () {
    Route::get('/', [\App\Http\Controllers\Painel\AnunciosController::class, 'index']);
    Route::post('/atualizar', [\App\Http\Controllers\Painel\AnunciosController::class, 'atualizar'])->name('.atualizar');
});

Route::middleware('auth')->prefix('vigia')->name('vigia')->group(function () {
    Route::get('/', [\App\Http\Controllers\Painel\VigiaController::class, 'index']);
    Route::post('/verificar', [\App\Http\Controllers\Painel\VigiaController::class, 'verificar'])->name('.verificar');
    Route::post('/alertas/{alerta}/visto', [\App\Http\Controllers\Painel\VigiaController::class, 'marcarVisto'])->name('.visto');
});
