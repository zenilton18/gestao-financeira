<?php

namespace App\Http\Controllers;

use App\Models\Conta;
use App\Models\Produto;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $agora = Carbon::now();

        $mesAtual = $agora->month;
        $anoAtual = $agora->year;

        $hoje = $agora->copy()->startOfDay();

        /*
         * =========================================================
         * FILTROS
         * =========================================================
         */

        $filtro = $request->get('filtro');

        $periodo = $request->get('periodo', 'mes');

        if (!in_array($periodo, ['dia', 'semana', 'mes'])) {
            $periodo = 'mes';
        }

        $dataSelecionada = $request->get('data');

        try {
            $dataSelecionada = $dataSelecionada
                ? Carbon::parse($dataSelecionada)->startOfDay()
                : $hoje->copy();
        } catch (\Exception $e) {
            $dataSelecionada = $hoje->copy();
        }

        /*
         * =========================================================
         * 1. SALDO FINANCEIRO
         * =========================================================
         *
         * Produtos NÃO entram aqui.
         */

        $totalRecebidoAcumulado = Conta::apenasFinanceiro()
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->sum('valor');

        $totalPagoAcumulado = Conta::apenasFinanceiro()
            ->where('tipo', 'pagar')
            ->where('status', 'pago')
            ->sum('valor');

        $saldoAtual = $totalRecebidoAcumulado - $totalPagoAcumulado;

        /*
         * =========================================================
         * 2. MÉTRICAS FINANCEIRAS DO MÊS
         * =========================================================
         */

        $totalRecebidoMensal = Conta::apenasFinanceiro()
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->whereMonth('data_vencimento', $mesAtual)
            ->whereYear('data_vencimento', $anoAtual)
            ->sum('valor');

        $totalPagoMensal = Conta::apenasFinanceiro()
            ->where('tipo', 'pagar')
            ->where('status', 'pago')
            ->whereMonth('data_vencimento', $mesAtual)
            ->whereYear('data_vencimento', $anoAtual)
            ->sum('valor');

        $resultadoMensal = $totalRecebidoMensal - $totalPagoMensal;

        $totalPendenteMensal = Conta::apenasFinanceiro()
            ->where('status', 'pendente')
            ->whereMonth('data_vencimento', $mesAtual)
            ->whereYear('data_vencimento', $anoAtual)
            ->sum('valor');

        /*
         * =========================================================
         * 3. MOVIMENTAÇÃO FINANCEIRA DE HOJE
         * =========================================================
         */

        $entradasHoje = Conta::apenasFinanceiro()
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->whereDate('data_vencimento', $hoje)
            ->sum('valor');

        $saidasHoje = Conta::apenasFinanceiro()
            ->where('tipo', 'pagar')
            ->where('status', 'pago')
            ->whereDate('data_vencimento', $hoje)
            ->sum('valor');

        /*
         * =========================================================
         * 4. PRODUTOS
         * =========================================================
         *
         * Produtos são calculados separadamente.
         */

        $vendasProdutosMes = Conta::apenasVendasProdutos()
            ->with('produto')
            ->where('status', 'pago')
            ->whereMonth('data_vencimento', $mesAtual)
            ->whereYear('data_vencimento', $anoAtual)
            ->get();

        $faturamentoProdutos = $vendasProdutosMes->sum('valor');

        $quantidadeProdutosVendidos = $vendasProdutosMes->sum(
            fn ($lancamento) => (int) ($lancamento->quantidade ?? 1)
        );

        $custoProdutos = $vendasProdutosMes->sum(function ($lancamento) {
            if (!$lancamento->produto) {
                return 0;
            }

            return (float) $lancamento->produto->preco_custo
                * (int) ($lancamento->quantidade ?? 1);
        });

        $lucroProdutos = $faturamentoProdutos - $custoProdutos;

        /*
         * =========================================================
         * PRODUTOS VENDIDOS HOJE
         * =========================================================
         */

        $vendasProdutosHoje = Conta::apenasVendasProdutos()
            ->with('produto')
            ->where('status', 'pago')
            ->whereDate('data_vencimento', $hoje)
            ->get();

        $faturamentoProdutosHoje = $vendasProdutosHoje->sum('valor');

        $quantidadeProdutosHoje = $vendasProdutosHoje->sum(
            fn ($lancamento) => (int) ($lancamento->quantidade ?? 1)
        );

        $custoProdutosHoje = $vendasProdutosHoje->sum(function ($lancamento) {
            if (!$lancamento->produto) {
                return 0;
            }

            return (float) $lancamento->produto->preco_custo
                * (int) ($lancamento->quantidade ?? 1);
        });

        $lucroProdutosHoje = $faturamentoProdutosHoje - $custoProdutosHoje;

        /*
         * =========================================================
         * ESTOQUE BAIXO
         * =========================================================
         *
         * Agora enviamos os produtos completos para o Blade.
         */

        $produtosEstoqueBaixo = Produto::query()
            ->whereColumn(
                'quantidade_estoque',
                '<=',
                'estoque_minimo'
            )
            ->orderBy('quantidade_estoque')
            ->take(8)
            ->get();

        $quantidadeProdutosEstoqueBaixo = Produto::query()
            ->whereColumn(
                'quantidade_estoque',
                '<=',
                'estoque_minimo'
            )
            ->count();

        $produtosMetricas = [
            'faturamento_mensal' => (float) $faturamentoProdutos,
            'itens_vendidos_mes' => (int) $quantidadeProdutosVendidos,
            'custo_mensal' => (float) $custoProdutos,
            'lucro_mensal' => (float) $lucroProdutos,
            'faturamento_hoje' => (float) $faturamentoProdutosHoje,
            'itens_vendidos_hoje' => (int) $quantidadeProdutosHoje,
            'lucro_hoje' => (float) $lucroProdutosHoje,
            'estoque_baixo' => (int) $quantidadeProdutosEstoqueBaixo,
        ];

        /*
         * =========================================================
         * 5. GRÁFICO FINANCEIRO
         * =========================================================
         *
         * Somente financeiro.
         * Vendas de produtos não entram.
         */

        $labelsGrafico = [];
        $entradasGrafico = [];
        $saidasGrafico = [];
        $datasGrafico = [];

        if ($periodo === 'dia') {

            $inicio = $dataSelecionada->copy()->startOfDay();
            $fim = $dataSelecionada->copy()->endOfDay();

            $datasGrafico[] = $dataSelecionada->copy();
            $labelsGrafico[] = $dataSelecionada->format('d/m');

        } elseif ($periodo === 'semana') {

            $inicio = $dataSelecionada->copy()->startOfWeek();
            $fim = $dataSelecionada->copy()->endOfWeek();

            $data = $inicio->copy();

            while ($data->lte($fim)) {
                $datasGrafico[] = $data->copy();
                $labelsGrafico[] = $data->format('d/m');

                $data->addDay();
            }

        } else {

            $inicio = $dataSelecionada->copy()->startOfMonth();
            $fim = $dataSelecionada->copy()->endOfMonth();

            $data = $inicio->copy();

            while ($data->lte($fim)) {
                $datasGrafico[] = $data->copy();
                $labelsGrafico[] = $data->format('d');

                $data->addDay();
            }
        }

        $movimentacoesGrafico = Conta::apenasFinanceiro()
            ->where('status', 'pago')
            ->whereBetween('data_vencimento', [
                $inicio->toDateString(),
                $fim->toDateString(),
            ])
            ->get();

        foreach ($datasGrafico as $data) {

            $dataString = $data->format('Y-m-d');

            $entrada = $movimentacoesGrafico
                ->where('tipo', 'receber')
                ->filter(function ($item) use ($dataString) {
                    return Carbon::parse($item->data_vencimento)
                        ->format('Y-m-d') === $dataString;
                })
                ->sum('valor');

            $saida = $movimentacoesGrafico
                ->where('tipo', 'pagar')
                ->filter(function ($item) use ($dataString) {
                    return Carbon::parse($item->data_vencimento)
                        ->format('Y-m-d') === $dataString;
                })
                ->sum('valor');

            $entradasGrafico[] = (float) $entrada;
            $saidasGrafico[] = (float) $saida;
        }

        /*
         * =========================================================
         * 6. PERÍODO SELECIONADO
         * =========================================================
         */

        if ($periodo === 'dia') {

            $inicioSelecionado = $dataSelecionada->copy()->startOfDay();
            $fimSelecionado = $dataSelecionada->copy()->endOfDay();

        } elseif ($periodo === 'semana') {

            $inicioSelecionado = $dataSelecionada->copy()->startOfWeek();
            $fimSelecionado = $dataSelecionada->copy()->endOfWeek();

        } else {

            $inicioSelecionado = $dataSelecionada->copy()->startOfMonth();
            $fimSelecionado = $dataSelecionada->copy()->endOfMonth();
        }

        /*
         * =========================================================
         * 7. ENTRADAS E SAÍDAS DO PERÍODO
         * =========================================================
         */

        $entradasDataSelecionada = Conta::apenasFinanceiro()
            ->where('tipo', 'receber')
            ->where('status', 'pago')
            ->whereBetween('data_vencimento', [
                $inicioSelecionado->toDateString(),
                $fimSelecionado->toDateString(),
            ])
            ->sum('valor');

        $saidasDataSelecionada = Conta::apenasFinanceiro()
            ->where('tipo', 'pagar')
            ->where('status', 'pago')
            ->whereBetween('data_vencimento', [
                $inicioSelecionado->toDateString(),
                $fimSelecionado->toDateString(),
            ])
            ->sum('valor');

        /*
         * =========================================================
         * 8. LANÇAMENTOS FINANCEIROS DO PERÍODO
         * =========================================================
         *
         * Produtos não aparecem nesta lista.
         */

        $lancamentosDataSelecionada = Conta::apenasFinanceiro()
            ->with('produto')
            ->whereBetween('data_vencimento', [
                $inicioSelecionado->toDateString(),
                $fimSelecionado->toDateString(),
            ])
            ->orderBy('data_vencimento')
            ->orderBy('created_at')
            ->get();

        /*
         * =========================================================
         * 9. FILTROS
         * =========================================================
         */

        $queryLancamentos = Conta::query();

        switch ($filtro) {

            case 'recebido':

                $queryLancamentos
                    ->apenasFinanceiro()
                    ->where('tipo', 'receber')
                    ->where('status', 'pago')
                    ->whereMonth('data_vencimento', $mesAtual)
                    ->whereYear('data_vencimento', $anoAtual);

                break;

            case 'pago':

                $queryLancamentos
                    ->apenasFinanceiro()
                    ->where('tipo', 'pagar')
                    ->where('status', 'pago')
                    ->whereMonth('data_vencimento', $mesAtual)
                    ->whereYear('data_vencimento', $anoAtual);

                break;

            case 'pendente':

                $queryLancamentos
                    ->apenasFinanceiro()
                    ->where('status', 'pendente')
                    ->whereMonth('data_vencimento', $mesAtual)
                    ->whereYear('data_vencimento', $anoAtual);

                break;

            case 'produtos_mes':

                $queryLancamentos
                    ->apenasVendasProdutos()
                    ->where('status', 'pago')
                    ->whereMonth('data_vencimento', $mesAtual)
                    ->whereYear('data_vencimento', $anoAtual);

                break;

            case 'produtos_hoje':

                $queryLancamentos
                    ->apenasVendasProdutos()
                    ->where('status', 'pago')
                    ->whereDate('data_vencimento', $hoje);

                break;

            default:

                $queryLancamentos = null;

                break;
        }

        /*
         * =========================================================
         * 10. ÚLTIMOS LANÇAMENTOS
         * =========================================================
         *
         * Sem filtro:
         * somente lançamentos financeiros.
         *
         * Com produtos_mes/produtos_hoje:
         * somente produtos.
         */

        if ($filtro && $queryLancamentos) {

            $ultimosLancamentos = $queryLancamentos
                ->with('produto')
                ->orderBy('data_vencimento', 'desc')
                ->orderBy('created_at', 'desc')
                ->take(50)
                ->get();

        } else {

            $ultimosLancamentos = Conta::apenasFinanceiro()
                ->with('produto')
                ->orderBy('created_at', 'desc')
                ->take(8)
                ->get();
        }

        /*
         * =========================================================
         * 11. RETORNO
         * =========================================================
         */

        return view('dashboard', compact(
            'saldoAtual',
            'totalRecebidoAcumulado',
            'totalPagoAcumulado',
            'totalRecebidoMensal',
            'totalPagoMensal',
            'resultadoMensal',
            'totalPendenteMensal',
            'entradasHoje',
            'saidasHoje',

            'faturamentoProdutos',
            'quantidadeProdutosVendidos',
            'custoProdutos',
            'lucroProdutos',

            'faturamentoProdutosHoje',
            'quantidadeProdutosHoje',
            'lucroProdutosHoje',

            'produtosEstoqueBaixo',
            'produtosMetricas',

            'ultimosLancamentos',

            'filtro',
            'periodo',
            'dataSelecionada',

            'labelsGrafico',
            'entradasGrafico',
            'saidasGrafico',

            'entradasDataSelecionada',
            'saidasDataSelecionada',
            'lancamentosDataSelecionada',

            'inicioSelecionado',
            'fimSelecionado'
        ));
    }
}
