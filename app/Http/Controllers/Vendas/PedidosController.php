<?php

namespace App\Http\Controllers\Vendas;

use App\Http\Controllers\Controller;
use App\Models\Loja;
use App\Models\PedidoMarketplace;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PedidosController extends Controller
{
    private const ORDENACOES = [
        'recentes' => 'Mais recentes',
        'menor_margem' => 'Menor margem',
        'maior_lucro' => 'Maior lucro',
        'maior_valor' => 'Maior valor',
    ];

    public function lista(Request $requisicao)
    {
        $filtros = [
            'inicio' => $this->data($requisicao->query('inicio')) ?? Carbon::today()->startOfMonth(),
            'fim' => $this->data($requisicao->query('fim')) ?? Carbon::today(),
            'loja_id' => $requisicao->integer('loja_id') ?: null,
            'status' => in_array($requisicao->query('status'), ['liquidado', 'a_liberar'], true) ? $requisicao->query('status') : null,
            'marketplace' => array_key_exists((string) $requisicao->query('marketplace'), \App\Models\CustoAds::MARKETPLACES) ? $requisicao->query('marketplace') : null,
            'busca' => trim((string) $requisicao->query('busca')),
            'sem_custo' => $requisicao->boolean('sem_custo'),
            'ordem' => array_key_exists($requisicao->query('ordem'), self::ORDENACOES) ? $requisicao->query('ordem') : 'recentes',
        ];

        $consulta = PedidoMarketplace::query()
            ->whereBetween('data_pedido', [$filtros['inicio']->toDateString(), $filtros['fim']->toDateString()])
            ->when($filtros['loja_id'], fn ($c) => $c->where('loja_id', $filtros['loja_id']))
            ->when($filtros['status'], fn ($c) => $c->where('status', $filtros['status']))
            ->when($filtros['marketplace'], fn ($c) => $c->where('marketplace', $filtros['marketplace']))
            ->when($filtros['sem_custo'], fn ($c) => $c->whereNull('custo_total'))
            ->when($filtros['busca'] !== '', fn ($c) => $c->where(fn ($q) => $q
                ->where('identificador_pedido', 'like', "%{$filtros['busca']}%")
                ->orWhere('produtos', 'like', "%{$filtros['busca']}%")));

        $totais = (clone $consulta)->selectRaw('
            count(*) as pedidos,
            coalesce(sum(valor_bruto), 0) as bruto,
            coalesce(sum(valor_liquidar), 0) as liquidar,
            coalesce(sum(custo_total), 0) as custo,
            coalesce(sum(lucro), 0) as lucro,
            coalesce(sum(valor_venda), 0) as venda,
            coalesce(sum(case when lucro is not null then valor_venda end), 0) as venda_com_custo,
            sum(case when lucro is null then 1 else 0 end) as sem_custo
        ')->first();

        match ($filtros['ordem']) {
            // pedidos sem custo vão para o fim
            'menor_margem' => $consulta->orderByRaw('lucro is null')->orderByRaw('lucro / nullif(valor_venda, 0)'),
            'maior_lucro' => $consulta->orderByRaw('lucro is null')->orderByDesc('lucro'),
            'maior_valor' => $consulta->orderByDesc('valor_liquidar'),
            default => $consulta->orderByDesc('data_pedido')->orderByDesc('id'),
        };

        return view('vendas.pedidos', [
            'pedidos' => $consulta->with('loja')->paginate(30)->withQueryString(),
            'totais' => $totais,
            'filtros' => $filtros,
            'lojas' => Loja::orderBy('nome')->get(),
            'ordenacoes' => self::ORDENACOES,
            'marketplaces' => \App\Models\CustoAds::MARKETPLACES,
        ]);
    }

    private function data(?string $texto): ?Carbon
    {
        try {
            return $texto ? Carbon::parse($texto)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
