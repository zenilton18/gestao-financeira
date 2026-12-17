@extends('layouts.app')

@php
    $rs = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $num = fn ($v, $casas = 1) => $v === null ? '—' : number_format((float) $v, $casas, ',', '.');
    $nomeNota = ['bom' => 'Boa', 'ok' => 'Dando lucro', 'atencao' => 'Quase empatando', 'ruim' => 'Ruim', 'parada' => 'Parada'];
@endphp

@section('content')
@include('painel.partials.vigia-estilo')
<style>
    .vigia .abas a { text-decoration:none; color: var(--ink-2); padding:.35rem .8rem; border-radius:999px; border:1px solid var(--borda); font-size:.85rem; }
    .vigia .abas a.ativa { background: var(--ink); color:#fff; border-color: var(--ink); }
    .vigia table.resumo-campanhas td, .vigia table.resumo-campanhas th { font-size:.85rem; vertical-align: middle; }
    .vigia table.resumo-campanhas a { color: inherit; }
</style>

<div class="container-fluid py-4 vigia">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-megaphone me-1"></i> Avaliação de ads</h1>
            <p class="text-muted mb-0">
                Suas campanhas do Mercado Livre e da Shopee: se estão dando lucro e por quê.
                @if ($atualizado)
                    Dados lidos {{ $atualizado->locale('pt_BR')->diffForHumans() }} (atualiza sozinho a cada 3 horas).
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('anuncios.atualizar') }}" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').innerText='Lendo… (até 1 minuto)';">
            @csrf
            <button class="btn btn-dark"><i class="bi bi-arrow-repeat me-1"></i> Atualizar agora</button>
        </form>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success py-2">{{ session('sucesso') }}</div>
    @endif

    {{-- Resumo geral --}}
    <div class="row g-3 mb-3 tabular">
        <div class="col-6 col-lg-3"><div class="bloco p-3 h-100">
            <div class="rotulo">Gasto com ads (7 dias)</div><div class="numero">{{ $rs($totais['gasto']) }}</div>
        </div></div>
        <div class="col-6 col-lg-3"><div class="bloco p-3 h-100">
            <div class="rotulo">Vendas pelos anúncios</div><div class="numero">{{ $rs($totais['vendas']) }}</div>
            <div class="sub">ROAS geral {{ $totais['gasto'] > 0 ? $num($totais['vendas'] / $totais['gasto']) : '—' }}</div>
        </div></div>
        <div class="col-6 col-lg-3"><div class="bloco p-3 h-100">
            <div class="rotulo">Lucro estimado dos anúncios</div>
            <div class="numero {{ $totais['lucro'] >= 0 ? 'positivo' : 'negativo' }}">{{ $rs($totais['lucro']) }}</div>
            <div class="sub">vendas × margem − gasto</div>
        </div></div>
        <div class="col-6 col-lg-3"><div class="bloco p-3 h-100">
            <div class="rotulo">Campanhas ativas</div>
            <div class="numero"><span class="positivo">{{ $totais['boas'] }}</span> boas · <span class="negativo">{{ $totais['ruins'] }}</span> com problema</div>
        </div></div>
    </div>

    {{-- Filtros --}}
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 abas">
        <a href="{{ route('anuncios', array_filter(['paradas' => $mostrarParadas ? 1 : null])) }}" class="{{ !$filtro ? 'ativa' : '' }}">Todas</a>
        @foreach (['mercadolivre', 'shopee'] as $mp)
            <a href="{{ route('anuncios', array_filter(['marketplace' => $mp, 'paradas' => $mostrarParadas ? 1 : null])) }}" class="{{ $filtro === $mp ? 'ativa' : '' }}">
                {{ $marketplaces[$mp] ?? $mp }} ({{ $contagem[$mp] ?? 0 }})
            </a>
        @endforeach
        @if ($paradas)
            <a href="{{ route('anuncios', array_filter(['marketplace' => $filtro, 'paradas' => $mostrarParadas ? null : 1])) }}" class="ms-auto">
                {{ $mostrarParadas ? 'Esconder pausadas' : "Mostrar pausadas ({$paradas})" }}
            </a>
        @endif
    </div>

    @if (empty($campanhas))
        <div class="bloco p-4 text-center text-muted">
            Nenhuma campanha para mostrar. Clique em <strong>Atualizar agora</strong> para ler as campanhas.
        </div>
    @else
        {{-- Tabela rápida: todas as campanhas lado a lado --}}
        <div class="bloco p-2 mb-4">
            <div class="table-responsive">
                <table class="table table-sm resumo-campanhas tabular mb-0">
                    <thead><tr>
                        <th>Campanha</th><th>Conta</th><th>Situação</th>
                        <th class="text-end">ROAS real 7d</th><th class="text-end">Mínimo</th><th class="text-end">Meta</th>
                        <th class="text-end">Gasto 7d</th><th class="text-end">Lucro est. 7d</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($campanhas as $c)
                            <tr>
                                <td><a href="#campanha-{{ $c['marketplace'] }}-{{ $c['id'] }}">{{ \Illuminate\Support\Str::limit($c['nome'], 55) }}</a></td>
                                <td><span class="selo selo-{{ $c['marketplace'] }}">{{ $marketplaces[$c['marketplace']] ?? $c['marketplace'] }}</span> <span class="sub">{{ $c['loja'] }}</span></td>
                                <td><span class="nota-campanha nota-{{ $c['nivel'] }}">{{ $nomeNota[$c['nivel']] ?? $c['nivel'] }}</span></td>
                                <td class="text-end fw-semibold">{{ $num($c['ultimos7']['roas']) }}</td>
                                <td class="text-end">{{ $num($c['equilibrio']) }}</td>
                                <td class="text-end">{{ $c['meta'] > 0 ? $num($c['meta']) : 'sem meta' }}</td>
                                <td class="text-end">{{ $rs($c['ultimos7']['gasto']) }}</td>
                                <td class="text-end {{ $c['ultimos7']['lucro'] >= 0 ? 'positivo' : 'negativo' }}">{{ $rs($c['ultimos7']['lucro']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @include('painel.partials.vigia-campanhas')
    @endif
</div>
@endsection
