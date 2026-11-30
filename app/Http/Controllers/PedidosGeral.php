<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\MercadoLivreConnection;
use App\Services\MercadoLivre\MercadoLivreOrderService;
use App\Services\Shopee\ShopeeAdsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PedidosGeral extends Controller
{
    public function dashboard(
        Request $request,
        ShopeeAdsService $shopeeAdsService,
        MercadoLivreOrderService $mercadoLivreAds
    ) {
        $periodo = $request->input('periodo', 'today');
        $marketplaceSelecionado = $request->input('marketplace');
        $lojaSelecionada = $request->input('loja');

        // Conexões ativas do Mercado Livre pertencentes ao usuário logado
        $conexoesMercadoLivre = MercadoLivreConnection::where('user_id', auth()->id())
            ->where('active', true)
            ->orderBy('nickname')
            ->get();

        // Identifica a conexão selecionada, garantindo que pertence ao usuário
        $conexaoSelecionada = $lojaSelecionada
            ? $conexoesMercadoLivre->firstWhere('id', (int) $lojaSelecionada)
            : null;

        // Se uma loja foi selecionada, o marketplace passa a ser Mercado Livre
        if ($conexaoSelecionada) {
            $marketplaceSelecionado = 'mercadolivre';
        } else {
            $lojaSelecionada = '';
        }

        $dataInicio = now()->startOfDay();
        $dataFim = now()->endOfDay();

        // MARKETPLACES
        $marketplaces = $marketplaceSelecionado
            ? [$marketplaceSelecionado]
            : ['shopee', 'mercadolivre', 'tiktok'];

        // STATUS VÁLIDOS
        $statusValidos = [
            'READY_TO_SHIP',
            'PROCESSED',
            'SHIPPED',
            'TO_CONFIRM_RECEIVE',
            'COMPLETED',
            'PAID',
        ];

        // CONSULTA DOS PEDIDOS
        $pedidoQuery = Pedido::query()
            ->whereIn('status_marketplace', $statusValidos)
            ->whereIn('origem', $marketplaces);

        // FILTRO POR LOJA DO MERCADO LIVRE
        if ($conexaoSelecionada) {
            $pedidoQuery->where(
                'mercadolivre_user_id',
                $conexaoSelecionada->mercadolivre_user_id
            );
        }

        // PERÍODO
        switch ($periodo) {
            case 'yesterday':
                $dataInicio = now()->subDay()->startOfDay();
                $dataFim = now()->subDay()->endOfDay();
                $pedidoQuery->whereBetween('data_pedido', [$dataInicio, $dataFim]);
                break;

            case 'week':
                $dataInicio = now()->startOfWeek()->startOfDay();
                $dataFim = now()->endOfWeek()->endOfDay();
                $pedidoQuery->whereBetween('data_pedido', [$dataInicio, $dataFim]);
                break;

            case '30':
                $dataInicio = now()->subDays(29)->startOfDay();
                $dataFim = now()->endOfDay();
                $pedidoQuery->whereBetween('data_pedido', [$dataInicio, $dataFim]);
                break;

            case 'month':
                $dataInicio = now()->startOfMonth()->startOfDay();
                $dataFim = now()->endOfMonth()->endOfDay();
                $pedidoQuery->whereBetween('data_pedido', [$dataInicio, $dataFim]);
                break;

            case 'last_month':
                $dataInicio = now()->subMonth()->startOfMonth()->startOfDay();
                $dataFim = now()->subMonth()->endOfMonth()->endOfDay();
                $pedidoQuery->whereBetween('data_pedido', [$dataInicio, $dataFim]);
                break;

            case 'custom':
                if ($request->filled('data_inicio')) {
                    $dataInicio = Carbon::parse($request->data_inicio)->startOfDay();
                }

                if ($request->filled('data_fim')) {
                    $dataFim = Carbon::parse($request->data_fim)->endOfDay();
                }

                $pedidoQuery->whereBetween('data_pedido', [$dataInicio, $dataFim]);
                break;

            case 'today':
            default:
                $pedidoQuery->whereDate('data_pedido', today());
                break;
        }

        // DADOS FINANCEIROS
        $financeiro = (clone $pedidoQuery)
            ->selectRaw('
                COUNT(*) as pedidos,
                COALESCE(SUM(valor_produtos), 0) as faturamento,
                COALESCE(SUM(valor_repasse), 0) as valor_repasse,
                COALESCE(SUM(taxas_marketplace), 0) as taxas_marketplace,
                COALESCE(SUM(custo_total), 0) as custo_produtos,
                COALESCE(SUM(lucro_bruto), 0) as lucro_bruto
            ')
            ->first();

        $totalPedidos = (int) ($financeiro->pedidos ?? 0);
        $faturamento = (float) ($financeiro->faturamento ?? 0);
        $valorRepasse = (float) ($financeiro->valor_repasse ?? 0);
        $taxasMarketplace = (float) ($financeiro->taxas_marketplace ?? 0);
        $custoProdutos = (float) ($financeiro->custo_produtos ?? 0);
        $lucroBruto = (float) ($financeiro->lucro_bruto ?? 0);

        // ADS
        $adsShopee = ['investimento' => 0];
        $adsMercadoLivre = ['investimento' => 0];
        $adsTikTok = ['investimento' => 0];

        // ADS SHOPEE
        if (!$marketplaceSelecionado || $marketplaceSelecionado === 'shopee') {
            try {
                $adsShopee = $shopeeAdsService->getInvestimento($dataInicio, $dataFim);
            } catch (\Throwable $e) {
                $adsShopee = ['investimento' => 0];
            }
        }

        // // ADS MERCADO LIVRE
        // if (!$marketplaceSelecionado || $marketplaceSelecionado === 'mercadolivre') {
        //     try {
        //         $connection = $conexaoSelecionada
        //             ? $conexaoSelecionada
        //             : $mercadoLivreAds->getConnection(auth()->id());

        //         if ($connection) {
        //             $adsMercadoLivre = $mercadoLivreAds->adsPeriodo(
        //                 $connection,
        //                 $dataInicio,
        //                 $dataFim
        //             );
        //         }
        //     } catch (\Throwable $e) {
        //         $adsMercadoLivre = ['investimento' => 0];
        //     }
        // }

// ============================================================
// ADS MERCADO LIVRE
// Soma o investimento de todas as lojas ou consulta apenas a selecionada
        // ============================================================
        if (!$marketplaceSelecionado || $marketplaceSelecionado === 'mercadolivre') {
            $conexoesParaAds = $conexaoSelecionada
                ? collect([$conexaoSelecionada])
                : $conexoesMercadoLivre;

            $investimentoTotalML = 0;

            foreach ($conexoesParaAds as $conexao) {
                try {
                    $dadosAds = $mercadoLivreAds->adsPeriodo(
                        $conexao,
                        $dataInicio,
                        $dataFim
                    );

                    $investimentoTotalML += (float) ($dadosAds['investimento'] ?? 0);
                } catch (\Throwable $e) {
                    \Log::error('Erro ao consultar Ads do Mercado Livre', [
                        'connection_id' => $conexao->id,
                        'erro' => $e->getMessage(),
                    ]);
                }
            }

            $adsMercadoLivre = [
                'investimento' => $investimentoTotalML,
            ];
        }


        // ADS TIKTOK
        if ($marketplaceSelecionado === 'tiktok') {
            $adsTikTok = ['investimento' => 0];
        }

        // INVESTIMENTO TOTAL EM ADS
        $adsShopeeValor = (float) ($adsShopee['investimento'] ?? 0);
        $adsMercadoLivreValor = (float) ($adsMercadoLivre['investimento'] ?? 0);
        $adsTikTokValor = (float) ($adsTikTok['investimento'] ?? 0);
        $adsTotal = $adsShopeeValor + $adsMercadoLivreValor + $adsTikTokValor;

        // LUCRO
        $lucroLiquido = $lucroBruto - $adsTotal;
        $margem = $faturamento > 0
            ? ($lucroLiquido / $faturamento) * 100
            : 0;

        // CARDS
        $cards = [
            'pedidos' => $totalPedidos,
            'faturamento' => round($faturamento, 2),
            'taxas_marketplace' => round($taxasMarketplace, 2),
            'valor_liquido' => round($valorRepasse, 2),
            'custo_produtos' => round($custoProdutos, 2),
            'ads' => round($adsTotal, 2),
            'lucro_bruto' => round($lucroBruto, 2),
            'lucro_liquido' => round($lucroLiquido, 2),
            'margem' => round($margem, 2),
        ];

        return view(
            'shopee.dashboard.dashboard',
            compact(
                'cards',
                'periodo',
                'marketplaceSelecionado',
                'lojaSelecionada',
                'conexoesMercadoLivre'
            )
        );
    }
}
