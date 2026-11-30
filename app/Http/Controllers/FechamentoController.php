<?php

namespace App\Http\Controllers;

use App\Models\Conta;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FechamentoController extends Controller
{
    public function index(Request $request)
    {
        $dataInicial = $request->input(
            'data_inicial',
            now()->startOfMonth()->format('Y-m-d')
        );

        $dataFinal = $request->input(
            'data_final',
            now()->format('Y-m-d')
        );

        try {
            $inicio = Carbon::parse($dataInicial)->startOfDay();
            $fim = Carbon::parse($dataFinal)->endOfDay();
        } catch (\Exception $e) {
            $inicio = now()->startOfMonth()->startOfDay();
            $fim = now()->endOfDay();

            $dataInicial = $inicio->format('Y-m-d');
            $dataFinal = $fim->format('Y-m-d');
        }

        if ($inicio->gt($fim)) {
            [$inicio, $fim] = [$fim, $inicio];
            [$dataInicial, $dataFinal] = [$dataFinal, $dataInicial];
        }

        $contas = Conta::query()
            ->apenasVendasProdutos()
            ->with('produto')
            ->whereNotNull('produto_id')
            ->whereBetween('data_pagamento', [$inicio, $fim])
            ->get();

        $produtos = $contas
            ->groupBy('produto_id')
            ->map(function ($vendas) {
                $produto = $vendas->first()->produto;

                if (!$produto) {
                    return null;
                }

                $quantidade = $vendas->sum(function ($venda) {
                    return (int) ($venda->quantidade ?? 0);
                });

                $totalVendas = $vendas->sum(function ($venda) {
                    return (float) ($venda->valor ?? 0);
                });

                $precoCusto = (float) ($produto->preco_custo ?? 0);
                $totalCusto = $quantidade * $precoCusto;
                $lucro = $totalVendas - $totalCusto;

                $margem = $totalVendas > 0
                    ? ($lucro / $totalVendas) * 100
                    : 0;

                return [
                    'produto' => $produto,
                    'quantidade' => $quantidade,
                    'vendas' => $totalVendas,
                    'custo' => $totalCusto,
                    'lucro' => $lucro,
                    'margem' => $margem,
                ];
            })
            ->filter()
            ->sortByDesc('vendas')
            ->values();

        $quantidadeTotal = $produtos->sum('quantidade');
        $vendasTotal = $produtos->sum('vendas');
        $custoTotal = $produtos->sum('custo');
        $lucroTotal = $produtos->sum('lucro');

        $margemTotal = $vendasTotal > 0
            ? ($lucroTotal / $vendasTotal) * 100
            : 0;

        return view('fechamento.index', compact(
            'produtos',
            'dataInicial',
            'dataFinal',
            'quantidadeTotal',
            'vendasTotal',
            'custoTotal',
            'lucroTotal',
            'margemTotal'
        ));
    }
}