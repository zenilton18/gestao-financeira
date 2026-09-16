<?php

namespace App\Http\Controllers;

use App\Models\Conta;
use App\Models\Divida;
use App\Models\Produto;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $hoje=Carbon::today();
        $inicioMes=Carbon::now()->startOfMonth();
        $fimMes=Carbon::now()->endOfMonth();

        $contas=Conta::apenasFinanceiro();

        $saldoAtual=(clone $contas)
            ->where('status','pago')
            ->selectRaw("
                SUM(
                    CASE
                        WHEN tipo='receber' THEN valor
                        WHEN tipo='pagar' THEN -valor
                        ELSE 0
                    END
                ) as total
            ")
            ->value('total')??0;

        $totalRecebidoAcumulado=(clone $contas)
            ->where('tipo','receber')
            ->where('status','pago')
            ->sum('valor');

        $totalPagoAcumulado=(clone $contas)
            ->where('tipo','pagar')
            ->where('status','pago')
            ->sum('valor');

        $totalRecebidoMensal=(clone $contas)
            ->where('tipo','receber')
            ->where('status','pago')
            ->whereBetween('data_pagamento',[$inicioMes,$fimMes])
            ->sum('valor');

        $totalPagoMensal=(clone $contas)
            ->where('tipo','pagar')
            ->where('status','pago')
            ->whereBetween('data_pagamento',[$inicioMes,$fimMes])
            ->sum('valor');

        $resultadoMensal=$totalRecebidoMensal-$totalPagoMensal;

        $totalPendenteMensal=(clone $contas)
            ->where('status','pendente')
            ->whereBetween('data_vencimento',[$inicioMes,$fimMes])
            ->sum('valor');

        $entradasHoje=(clone $contas)
            ->where('tipo','receber')
            ->where('status','pago')
            ->whereDate('data_pagamento',$hoje)
            ->sum('valor');

        $saidasHoje=(clone $contas)
            ->where('tipo','pagar')
            ->where('status','pago')
            ->whereDate('data_pagamento',$hoje)
            ->sum('valor');

        /*
        |--------------------------------------------------------------------------
        | Vendas de produtos
        |--------------------------------------------------------------------------
        */

        $vendasProdutos=(clone $contas)
            ->apenasVendasProdutos()
            ->where('status','pago')
            ->whereNotNull('produto_id')
            ->get();

        $faturamentoProdutos=0;
        $quantidadeProdutosVendidos=0;
        $custoProdutos=0;
        $lucroProdutos=0;

        foreach($vendasProdutos as $venda){
            $quantidade=(float) ($venda->quantidade??1);
            $valor=(float) ($venda->valor??0);
            $produto=$venda->produto;
            $custo=(float) ($produto->preco_custo??0);

            $faturamentoProdutos+=$valor;
            $quantidadeProdutosVendidos+=$quantidade;
            $custoProdutos+=$quantidade*$custo;
        }

        $lucroProdutos=$faturamentoProdutos-$custoProdutos;

        $vendasProdutosHoje=(clone $contas)
            ->apenasVendasProdutos()
            ->where('status','pago')
            ->whereNotNull('produto_id')
            ->whereDate('data_pagamento',$hoje)
            ->get();

        $faturamentoProdutosHoje=0;
        $quantidadeProdutosVendidosHoje=0;
        $lucroProdutosHoje=0;

        foreach($vendasProdutosHoje as $venda){
            $quantidade=(float) ($venda->quantidade??1);
            $valor=(float) ($venda->valor??0);
            $produto=$venda->produto;
            $custo=(float) ($produto->preco_custo??0);

            $faturamentoProdutosHoje+=$valor;
            $quantidadeProdutosVendidosHoje+=$quantidade;
            $lucroProdutosHoje+=$valor-($quantidade*$custo);
        }

        $produtosMetricas=Produto::query()->get();

        $produtosEstoqueBaixo=Produto::query()
            ->whereColumn('quantidade_estoque','<=','estoque_minimo')
            ->orderBy('quantidade_estoque')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Dívidas
        |--------------------------------------------------------------------------
        */

        $dividas=Divida::latest()->get();

$dividas=Divida::with(['lancamentos'=>fn($query)=>$query->latest()])->latest()->get();

$dividasEmAndamento=$dividas
    ->filter(fn($divida)=>$divida->saldo()>0)
    ->map(function($divida){
        $valorDivida=(float) $divida->valor_original;
        $pago=$divida->pago();
        $juros=$divida->juros();
        $saldo=$divida->saldo();
        $valorGasto=round($pago+$juros,2);

        return [
            'id'=>$divida->id,
            'nome'=>$divida->nome,
            'descricao'=>$divida->descricao,
            'status'=>$divida->status==='quitada'?'Quitada':'Em aberto',
            'valorDivida'=>$valorDivida,
            'pago'=>$pago,
            'juros'=>$juros,
            'valorGasto'=>$valorGasto,
            'saldo'=>$saldo,
            'percentual'=>$divida->percentualPago(),
            'dataInicio'=>$divida->data_inicio?->format('d/m/Y'),
            'dataVencimento'=>$divida->data_vencimento?->format('d/m/Y'),
            'icone'=>'bi-credit-card',
            'historico'=>$divida->lancamentos->map(function($lancamento){
                return [
                    'id'=>$lancamento->id,
                    'tipo'=>$lancamento->tipo_lancamento,
                    'descricao'=>$lancamento->descricao,
                    'valor'=>(float) $lancamento->valor,
                    'data'=>$lancamento->data_vencimento?->format('d/m/Y'),
                ];
            })->values()->all(),
        ];
    })
    ->values();

$totalDividas=$dividas->sum(
    fn($divida)=>(float) $divida->valor_original
);

$totalPagoDividas=$dividas->sum(
    fn($divida)=>$divida->pago()
);

$totalJurosDividas=$dividas->sum(
    fn($divida)=>$divida->juros()
);

$totalGastoDividas=$dividas->sum(
    fn($divida)=>round($divida->pago()+$divida->juros(),2)
);

$totalRestanteDividas=$dividas->sum(
    fn($divida)=>$divida->saldo()
);

$quantidadeDividasEmAndamento=$dividasEmAndamento->count();


        $totalDividas=$dividas->sum(
            fn($divida)=>(float) $divida->valor_original
        );

        $totalPagoDividas=$dividas->sum(
            fn($divida)=>$divida->pago()
        );

        $totalJurosDividas=$dividas->sum(
            fn($divida)=>$divida->juros()
        );

        $totalGastoDividas=$dividas->sum(
            fn($divida)=>$divida->valorGasto()
        );

        $totalRestanteDividas=$dividas->sum(
            fn($divida)=>$divida->saldo()
        );

        $quantidadeDividasEmAndamento=$dividasEmAndamento->count();

        /*
        |--------------------------------------------------------------------------
        | Gráfico
        |--------------------------------------------------------------------------
        */

        $periodo=request('periodo','mes');
        $rotulosGrafico=[];
        $entradasGrafico=[];
        $saidasGrafico=[];

        if($periodo==='dia'){
            for($hora=0;$hora<24;$hora++){
                $rotulosGrafico[]=str_pad($hora,2,'0',STR_PAD_LEFT).'h';

                $entradasGrafico[]=(clone $contas)
                    ->where('tipo','receber')
                    ->where('status','pago')
                    ->whereDate('data_pagamento',$hoje)
                    ->whereRaw('HOUR(data_pagamento)=?',$hora)
                    ->sum('valor');

                $saidasGrafico[]=(clone $contas)
                    ->where('tipo','pagar')
                    ->where('status','pago')
                    ->whereDate('data_pagamento',$hoje)
                    ->whereRaw('HOUR(data_pagamento)=?',$hora)
                    ->sum('valor');
            }
        }elseif($periodo==='semana'){
            for($i=6;$i>=0;$i--){
                $data=$hoje->copy()->subDays($i);
                $rotulosGrafico[]=$data->format('d/m');

                $entradasGrafico[]=(clone $contas)
                    ->where('tipo','receber')
                    ->where('status','pago')
                    ->whereDate('data_pagamento',$data)
                    ->sum('valor');

                $saidasGrafico[]=(clone $contas)
                    ->where('tipo','pagar')
                    ->where('status','pago')
                    ->whereDate('data_pagamento',$data)
                    ->sum('valor');
            }
        }else{
            $dias=$inicioMes->daysInMonth;

            for($i=1;$i<=$dias;$i++){
                $data=$inicioMes->copy()->day($i);
                $rotulosGrafico[]=$data->format('d/m');

                $entradasGrafico[]=(clone $contas)
                    ->where('tipo','receber')
                    ->where('status','pago')
                    ->whereDate('data_pagamento',$data)
                    ->sum('valor');

                $saidasGrafico[]=(clone $contas)
                    ->where('tipo','pagar')
                    ->where('status','pago')
                    ->whereDate('data_pagamento',$data)
                    ->sum('valor');
            }
        }

        return view('dashboard',compact(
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
            'quantidadeProdutosVendidosHoje',
            'lucroProdutosHoje',
            'produtosEstoqueBaixo',
            'produtosMetricas',
            'dividas',
            'dividasEmAndamento',
            'totalDividas',
            'totalPagoDividas',
            'totalJurosDividas',
            'totalGastoDividas',
            'totalRestanteDividas',
            'quantidadeDividasEmAndamento',
            'rotulosGrafico',
            'entradasGrafico',
            'saidasGrafico'
        ));
    }
}