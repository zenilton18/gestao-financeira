@extends('layouts.app')

@php
    $dinheiro = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $pct = fn ($v) => $v === null ? '—' : (($v >= 0 ? '+' : '') . number_format($v, 0, ',', '.') . '%');
    $niveis = \App\Models\VigiaAlerta::NIVEIS;
    $nomeVerificador = [
        'promocoesMercadoLivre' => 'promoções do Mercado Livre', 'promocoesShopee' => 'promoções da Shopee',
        'reputacaoMercadoLivre' => 'reputação do Mercado Livre', 'saudeShopee' => 'saúde da Shopee',
        'adsMercadoLivre' => 'ads do Mercado Livre', 'adsShopee' => 'ads da Shopee',
        'parouDeVender' => 'produtos parados', 'semCusto' => 'pedidos sem custo', 'campanhasMercadoLivre' => 'campanhas do Mercado Livre',
    ];
@endphp

@section('content')
@include('painel.partials.vigia-estilo')

<div class="container-fluid py-4 vigia">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-binoculars me-1"></i> Vigia da loja</h1>
            <p class="text-muted mb-0">
                Fica de olho no Mercado Livre e na Shopee por você.
                @if ($ultima)
                    Última olhada: {{ $ultima->format('d/m') }} às {{ $ultima->format('H:i') }} ({{ $ultima->locale('pt_BR')->diffForHumans() }}).
                @else
                    Ainda não olhou nenhuma vez.
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('vigia.verificar') }}" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').innerText='Olhando… (até 1 minuto)';">
            @csrf
            <button class="btn btn-dark"><i class="bi bi-arrow-repeat me-1"></i> Verificar agora</button>
        </form>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif
    @if ($errosUltima)
        <div class="alert alert-warning small mb-3">
            Na última olhada não consegui ver: {{ collect(array_keys($errosUltima))->map(fn ($v) => $nomeVerificador[$v] ?? $v)->join(', ') }}.
            Os alertas dessa parte continuam como estavam.
        </div>
    @endif

    {{-- 1. Como está a loja --}}
    <h2 class="h5 mb-1">Como está a loja?</h2>
    <p class="sub mb-2">Últimos 7 dias ({{ $resumo['periodo'] }}) comparados aos 7 anteriores ({{ $resumo['comparado'] }}). Lucro já descontando ads.</p>
    <div class="row g-3 mb-4">
        @forelse ($resumo['cartoes'] as $cartao)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="bloco veredito veredito-{{ $cartao['nivel'] }} p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>{{ $cartao['loja'] }}</strong>
                        <span class="selo selo-{{ $cartao['marketplace'] }}">{{ $marketplaces[$cartao['marketplace']] ?? $cartao['marketplace'] }}</span>
                    </div>
                    <p class="mb-2">
                        @if ($cartao['nivel'] === 'bom') 🟢 @elseif ($cartao['nivel'] === 'ruim') 🔴 @else 🟡 @endif
                        {{ $cartao['frase'] }}
                    </p>
                    <div class="row g-2 tabular small">
                        @foreach (['pedidos' => 'Pedidos', 'venda' => 'Vendas', 'liquido' => 'Lucro', 'ads' => 'Ads'] as $campo => $nome)
                            @php
                                $v = $cartao['variacao'][$campo];
                                $bomSubir = $campo !== 'ads';
                                $classe = $v === null || abs($v) < 1 ? '' : (($v > 0) === $bomSubir ? 'positivo' : 'negativo');
                            @endphp
                            <div class="col-3">
                                <div class="rotulo">{{ $nome }}</div>
                                <div class="fw-semibold">{{ $campo === 'pedidos' ? $cartao['atual'][$campo] : $dinheiro($cartao['atual'][$campo]) }}</div>
                                <div class="{{ $classe }}">{{ $pct($v) }}</div>
                            </div>
                        @endforeach
                    </div>
                    @if ($cartao['atual']['sem_custo'] > 0)
                        <div class="sub mt-2">{{ $cartao['atual']['sem_custo'] }} pedido(s) sem custo ficaram fora do lucro.</div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-12"><div class="bloco p-3 text-muted">Sem pedidos nas duas últimas semanas.</div></div>
        @endforelse
    </div>

    {{-- 2. Alertas --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h5 mb-0">O que precisa da sua atenção</h2>
        <div class="small">
            @foreach ($niveis as $chave => $nivel)
                @if ($porNivel->has($chave))
                    <span class="me-3"><i class="bi {{ $nivel['icone'] }} icone-{{ $chave }}"></i> {{ $nivel['nome'] }}: <strong>{{ $porNivel[$chave]->count() }}</strong></span>
                @endif
            @endforeach
            @if ($vistos)
                <a href="{{ route('vigia', $mostrarVistos ? [] : ['vistos' => 1]) }}" class="text-decoration-none">
                    {{ $mostrarVistos ? 'Esconder os já vistos' : "Mostrar os já vistos ({$vistos})" }}
                </a>
            @endif
        </div>
    </div>

    <div class="d-flex flex-column gap-2 mb-4">
        @forelse ($alertas as $alerta)
            @php $info = $alerta->nivelInfo(); @endphp
            <div class="bloco alerta alerta-{{ $alerta->nivel }} {{ $alerta->visto_em ? 'visto' : '' }} p-3">
                <div class="d-flex gap-3 align-items-start">
                    <i class="bi {{ $info['icone'] }} icone-{{ $alerta->nivel }} fs-5"></i>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                            <strong>{{ $alerta->titulo }}</strong>
                            @if ($alerta->marketplace)
                                <span class="selo selo-{{ $alerta->marketplace }}">{{ $marketplaces[$alerta->marketplace] ?? $alerta->marketplace }}</span>
                            @endif
                            @if ($alerta->loja)
                                <span class="sub">{{ $alerta->loja->nome }}</span>
                            @endif
                        </div>
                        @if ($alerta->detalhe)
                            <div class="text-body-secondary small">{{ $alerta->detalhe }}</div>
                        @endif
                        <div class="sub mt-1">
                            Visto pela primeira vez {{ $alerta->created_at->locale('pt_BR')->diffForHumans() }}
                            @if ($alerta->link)
                                · <a href="{{ $alerta->link }}" target="_blank" rel="noopener">abrir</a>
                            @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('vigia.visto', $alerta) }}">
                        @csrf
                        <button class="btn btn-outline-secondary btn-sm" title="{{ $alerta->visto_em ? 'Mostrar de novo na lista' : 'Já vi, tirar da lista' }}">
                            {{ $alerta->visto_em ? 'Desfazer' : 'Já vi' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bloco p-4 text-center text-muted">
                @if ($ultima)
                    <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i> Nada pedindo atenção agora.
                @else
                    Clique em <strong>Verificar agora</strong> para o vigia dar a primeira olhada.
                @endif
            </div>
        @endforelse
    </div>

    <div class="bloco p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-megaphone me-1"></i> As campanhas de anúncios agora ficam numa tela só delas.</span>
        <a href="{{ route('anuncios') }}" class="btn btn-outline-dark btn-sm">Abrir avaliação de ads</a>
    </div>

    {{-- 3. Saúde das contas --}}
    @if ($saude->isNotEmpty())
        <h2 class="h5 mb-2">Reputação e saúde das contas</h2>
        <div class="row g-3">
            @foreach ($saude as $conta)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="bloco p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>{{ $conta['loja'] }}</strong>
                            <span class="selo selo-{{ $conta['marketplace'] }}">{{ $marketplaces[$conta['marketplace']] ?? $conta['marketplace'] }}</span>
                        </div>
                        <div class="mb-2"><span class="bolinha cor-{{ $conta['cor'] }}"></span>{{ $conta['marketplace'] === 'shopee' ? 'Saúde' : 'Reputação' }}: <strong>{{ $conta['texto'] }}</strong></div>
                        <ul class="list-unstyled small mb-0 tabular">
                            @foreach ($conta['metricas'] as $metrica)
                                <li class="d-flex justify-content-between {{ $metrica['ruim'] ? 'negativo fw-semibold' : '' }}">
                                    <span>{{ ucfirst($metrica['nome']) }}</span><span>{{ $metrica['valor'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if (!empty($conta['vendas_60d']))
                            <div class="sub mt-2">{{ $conta['vendas_60d'] }} vendas concluídas nos últimos 60 dias.</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
