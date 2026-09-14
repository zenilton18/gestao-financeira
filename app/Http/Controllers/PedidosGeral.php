<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\MercadoLivre\MercadoLivreOrderService;
use App\Services\Shopee\ShopeeAdsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PedidosGeral extends Controller
{
    public function dashboard( Request $request,
    ShopeeAdsService $shopeeAdsService,
    MercadoLivreOrderService $mercadoLivreAds)
    {

    
        $periodo = $request->input('periodo', 'today');
        $dataInicio = now()->startOfDay();
        $dataFim = now()->endOfDay();
        $marketplace = $request->filled('marketplace') ? [$request->input('marketplace')]: ['shopee','mercadolivre','tiktok', ];

        $statusValidos = [
            'READY_TO_SHIP',
            'PROCESSED',
            'SHIPPED',
            'TO_CONFIRM_RECEIVE',
            'COMPLETED',
            'PAID',
        ];

        $pedidoQuery = Pedido::query()
            ->whereIn('status_marketplace', $statusValidos)
            ->whereIn('origem', $marketplace);

        switch ($periodo) {
            case 'today':

                $dataInicio =
                    now()->startOfDay();

                $dataFim =
                    now()->endOfDay();


                $pedidoQuery->whereDate(
                    'data_pedido',
                    today()
                );

                break;
            case 'custom':

                if (
                    $request->filled('data_inicio') &&
                    $request->filled('data_fim')
                ) {

                    $dataInicio =
                        Carbon::parse(
                            $request->data_inicio
                        )->startOfDay();


                    $dataFim =
                        Carbon::parse(
                            $request->data_fim
                        )->endOfDay();


                    $pedidoQuery->whereBetween(
                        'data_pedido',
                        [
                            $dataInicio,
                            $dataFim
                        ]
                    );

                }

            break;

        }

        $financeiro = (clone $pedidoQuery)

        ->selectRaw('

            COUNT(*) as pedidos,

            SUM(valor_produtos) as faturamento,

            SUM(valor_repasse) as valor_repasse,

            SUM(taxas_marketplace) as taxas_marketplace,

            SUM(custo_total) as custo_produtos,

            SUM(lucro_bruto) as lucro_bruto

        ') ->first();

        $totalPedidos = $financeiro->pedidos ?? 0;
        $faturamento = (float) ($financeiro->faturamento ?? 0);
        $valorRepasse = (float) ($financeiro->valor_repasse ?? 0);
        $taxasMarketplace = (float) ($financeiro->taxas_marketplace ?? 0);
        $custoProdutos = (float) ($financeiro->custo_produtos ?? 0);
        $lucroBruto = (float) ($financeiro->lucro_bruto ?? 0);

        $marketplace = $request->filled('marketplace') ? [$request->input('marketplace')] : ['shopee','mercadolivre','tiktok'];

        $adsShopee = ['investimento' => 0];
        $adsMercadoLivre = ['investimento' => 0];

        switch ($request->input('marketplace')) {
            case 'shopee':
            $adsShopee = $shopeeAdsService->getInvestimento($dataInicio,$dataFim);
            break;
        case 'mercadolivre':
            $connection = $mercadoLivreAds->getConnection(auth()->id());
            $adsMercadoLivre = $mercadoLivreAds->adsPeriodo($connection,$dataInicio,$dataFim);
            break;
        case '':
        default:
            $adsShopee = $shopeeAdsService->getInvestimento($dataInicio,$dataFim);
            $connection = $mercadoLivreAds->getConnection(auth()->id());
            $adsMercadoLivre = $mercadoLivreAds->adsPeriodo($connection,$dataInicio,$dataFim);
            break;
        }

        $adsTotal = $adsShopee['investimento'] + $adsMercadoLivre['investimento'];
        $lucroLiquido = $lucroBruto - $adsTotal ;
        $margem = $faturamento > 0 ? ($lucroLiquido / $faturamento) * 100 : 0;

        $cards = [
            'pedidos' => $totalPedidos,
            'faturamento' => round($faturamento,2),
            'taxas_marketplace' => round($taxasMarketplace,2),
            'valor_liquido' => round($valorRepasse,2),
            'custo_produtos' => round($custoProdutos,2),
            'ads' => round($adsTotal,2),
            'lucro_bruto' => round($lucroBruto,2),
            'lucro_liquido' => round($lucroLiquido,2),
            'margem' => round($margem,2),
        ];

          return view(

            'shopee.dashboard.dashboard',

            compact(
                'cards',
                'periodo'
            )

        );
    }
}