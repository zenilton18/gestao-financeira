@extends('layouts.app')

@php
    $dinheiro = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $i = $indicadores;
    $maxProduto = max(array_column($topProdutos, 'liquidar') ?: [1]);
@endphp

@section('content')
<style>
    .painel {
        --surface: #fcfcfb; --page: #f9f9f7; --ink: #0b0b0b; --ink-2: #52514e; --muted: #898781;
        --grid: #e1e0d9; --borda: rgba(11,11,11,.10); --serie-1: #2a78d6; --serie-2: #eb6834;
        --bom: #006300; --critico: #d03b3b;
        font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
    }
    .painel .bloco { background: var(--surface); border: 1px solid var(--borda); border-radius: 14px; }
    .painel .rotulo { color: var(--ink-2); font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; }
    .painel .numero { color: var(--ink); font-size: 1.55rem; font-weight: 650; line-height: 1.2; }
    .painel .numero-hero { font-size: 2.2rem; }
    .painel .sub { color: var(--muted); font-size: .8rem; }
    .painel .positivo { color: var(--bom); }
    .painel .negativo { color: var(--critico); }
    .painel .atalhos .btn { border-radius: 999px; }
    .painel .barra-produto { height: 8px; border-radius: 4px; background: var(--serie-1); }
    .painel .trilho { background: var(--grid); border-radius: 4px; }
    .painel .legenda-ponto { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
    .painel .tabular { font-variant-numeric: tabular-nums; }
</style>

<div class="container-fluid py-4 painel">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1">Painel de vendas</h1>
            <p class="text-muted mb-0">{{ $inicio->format('d/m/Y') }} a {{ $fim->format('d/m/Y') }}
                · {{ $lojaId ? $lojas->firstWhere('id', $lojaId)?->nome : 'todas as contas' }}
                · {{ $marketplace ? $marketplaces[$marketplace] : 'todos os marketplaces' }}</p>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- Filtros: uma linha só --}}
    <form method="GET" class="bloco p-3 mb-4 d-flex flex-wrap align-items-end gap-3">
        <div class="atalhos d-flex flex-wrap gap-2">
            @foreach (['hoje' => 'Hoje', '7dias' => '7 dias', '30dias' => '30 dias', 'mes_passado' => 'Mês passado'] as $valor => $texto)
                <a href="{{ request()->fullUrlWithQuery(['atalho' => $valor, 'inicio' => null, 'fim' => null]) }}"
                   class="btn btn-sm {{ request('atalho') === $valor ? 'btn-dark' : 'btn-outline-secondary' }}">{{ $texto }}</a>
            @endforeach
        </div>
        <div>
            <label class="form-label small text-muted mb-1">De</label>
            <input type="date" name="inicio" value="{{ $inicio->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Até</label>
            <input type="date" name="fim" value="{{ $fim->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Conta</label>
            <select name="loja_id" class="form-select form-select-sm">
                <option value="">Todas</option>
                @foreach ($lojas as $loja)
                    <option value="{{ $loja->id }}" @selected($lojaId == $loja->id)>{{ $loja->nome }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Marketplace</label>
            <select name="marketplace" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach ($marketplaces as $valor => $texto)
                    <option value="{{ $valor }}" @selected($marketplace === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Situação</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Todas</option>
                <option value="liquidado" @selected($status === 'liquidado')>Já recebido</option>
                <option value="a_liberar" @selected($status === 'a_liberar')>A liberar</option>
            </select>
        </div>
        <button class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Filtrar</button>
    </form>

    @if ($i['sem_custo'] > 0)
        <div class="alert alert-warning py-2">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>Atenção:</strong> {{ $i['sem_custo'] }} pedido(s) sem custo ficaram fora do lucro.
            <a href="{{ route('catalogo.produtos') }}">Preencher custos</a>
        </div>
    @endif

    {{-- Indicadores --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="bloco p-4 h-100">
                <div class="rotulo">Lucro líquido</div>
                <div class="numero numero-hero {{ $i['lucro_liquido'] < 0 ? 'negativo' : '' }}">{{ $dinheiro($i['lucro_liquido']) }}</div>
                <div class="sub">
                    Margem {{ number_format($i['margem'], 1, ',', '.') }}% sobre o preço de venda
                </div>
                <hr class="my-3">
                <div class="d-flex justify-content-between small tabular"><span class="text-muted">Valor a liquidar{{ $i['sem_custo'] ? ' (pedidos com custo)' : '' }}</span><span>{{ $dinheiro($i['liquidar_com_custo']) }}</span></div>
                <div class="d-flex justify-content-between small tabular"><span class="text-muted">(−) Custo dos produtos</span><span>{{ $dinheiro($i['custo']) }}</span></div>
                <div class="d-flex justify-content-between small tabular"><span class="text-muted">(−) Ads</span><span>{{ $dinheiro($i['ads']) }}</span></div>
                @foreach ($adsPorMarketplace as $mk => $valorAds)
                    <div class="d-flex justify-content-between small tabular text-muted ps-3">
                        <span>· {{ $marketplaces[$mk] ?? 'Geral' }}</span><span>{{ $dinheiro($valorAds) }}</span>
                    </div>
                @endforeach
                @if ($i['sem_custo'])
                    <div class="d-flex justify-content-between small tabular text-warning-emphasis mt-2">
                        <span>Fora da conta: {{ $i['sem_custo'] }} pedido(s) sem custo</span><span>{{ $dinheiro($i['liquidar_sem_custo']) }}</span>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-8">
            <div class="row g-3 h-100">
                @foreach ([
                    ['Vendas', $dinheiro($i['venda']), 'preço de venda, já sem seus cupons'],
                    ['Já recebido', $dinheiro($i['recebido']), $i['pedidos_recebidos'] . ' pedido(s) liquidado(s)'],
                    ['A receber', $dinheiro($i['a_receber']), 'pedidos ainda a liberar'],
                    ['Pedidos', number_format($i['pedidos'], 0, ',', '.'), $i['itens'] . ' itens · ticket ' . $dinheiro($i['ticket'])],
                    ['Custo dos produtos', $dinheiro($i['custo']), 'congelado na importação'],
                    ['Investido em ads', $dinheiro($i['ads']), 'lançado neste período'],
                ] as [$titulo, $valor, $nota])
                    <div class="col-6 col-md-4">
                        <div class="bloco p-3 h-100">
                            <div class="rotulo">{{ $titulo }}</div>
                            <div class="numero">{{ $valor }}</div>
                            <div class="sub">{{ $nota }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Gráficos --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="bloco p-3 h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                    <strong>Por dia</strong>
                    <div class="small text-muted">
                        <span class="me-3"><span class="legenda-ponto" style="background:var(--serie-1)"></span>Valor a liquidar</span>
                        <span><span class="legenda-ponto" style="background:var(--serie-2)"></span>Lucro líquido (− ads)</span>
                    </div>
                </div>
                <div style="height:300px"><canvas id="graficoDiario" aria-label="Valor a liquidar e lucro líquido por dia"></canvas></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="bloco p-3 h-100">
                <strong class="d-block mb-2">Lucro líquido por conta</strong>
                @if (count($graficoLojas['rotulos']))
                    <div style="height:300px"><canvas id="graficoLojas" aria-label="Lucro líquido por conta"></canvas></div>
                @else
                    <p class="text-muted small mb-0">Sem pedidos no período.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Produtos que mais renderam --}}
        <div class="col-xl-7">
            <div class="bloco p-3 h-100">
                <strong class="d-block mb-3">Produtos que mais renderam (valor a liquidar)</strong>
                @forelse ($topProdutos as $produto)
                    <div class="mb-3 d-flex gap-2 align-items-center">
                        @if ($produto['foto'])
                            <img src="{{ $produto['foto'] }}" alt="" class="rounded border flex-shrink-0" style="width:36px;height:36px;object-fit:cover">
                        @else
                            <div class="rounded border bg-light flex-shrink-0" style="width:36px;height:36px"></div>
                        @endif
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="d-flex justify-content-between small mb-1 gap-3">
                                <span class="text-truncate" title="{{ $produto['nome'] }}">{{ $produto['nome'] }}</span>
                                <span class="text-nowrap tabular">{{ $dinheiro($produto['liquidar']) }} · {{ $produto['quantidade'] }} un.</span>
                            </div>
                            <div class="trilho">
                                <div class="barra-produto" style="width: {{ max(2, $produto['liquidar'] / $maxProduto * 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Sem pedidos no período.</p>
                @endforelse
            </div>
        </div>

        {{-- Custos de ads --}}
        <div class="col-xl-5">
            <div class="bloco p-3 h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <strong><i class="bi bi-megaphone"></i> Custo de ads</strong>
                    <form method="POST" action="{{ route('painel.vendas.ads.mercadolivre') }}"
                          onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').innerText = 'Buscando…';">
                        @csrf
                        <input type="hidden" name="inicio" value="{{ $inicio->toDateString() }}">
                        <input type="hidden" name="fim" value="{{ $fim->toDateString() }}">
                        <button class="btn btn-outline-warning btn-sm" title="Busca no Mercado Livre e na Shopee o gasto com ads deste período e grava no sistema">
                            <i class="bi bi-arrow-repeat"></i> Atualizar ads (ML e Shopee)
                        </button>
                    </form>
                </div>
                @error('ads')
                    <div class="alert alert-danger py-1 small">{{ $message }}</div>
                @enderror
                <form method="POST" action="{{ route('painel.vendas.ads.salvar') }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-6">
                        <input type="date" name="data" value="{{ old('data', now()->toDateString()) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <select name="loja_id" class="form-select form-select-sm">
                            <option value="">Geral (sem conta)</option>
                            @foreach ($lojas as $loja)
                                <option value="{{ $loja->id }}" @selected(old('loja_id', $lojaId) == $loja->id)>{{ $loja->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="marketplace" class="form-select form-select-sm">
                            <option value="">Marketplace: geral</option>
                            @foreach ($marketplaces as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('marketplace', $marketplace) === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <input type="number" name="valor" step="0.01" min="0.01" value="{{ old('valor') }}" placeholder="Valor R$" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-7">
                        <input type="text" name="descricao" value="{{ old('descricao') }}" maxlength="150" placeholder="Descrição (opcional)" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg"></i> Lançar ads</button>
                    </div>
                </form>

                <div class="table-responsive" style="max-height:220px">
                    <table class="table table-sm align-middle mb-0 small">
                        <tbody>
                            @forelse ($ads as $item)
                                <tr>
                                    <td class="text-nowrap">{{ $item->data->format('d/m') }}</td>
                                    <td>
                                        {{ $item->loja?->nome ?? 'Geral' }}
                                        · {{ $marketplaces[$item->marketplace] ?? 'geral' }}
                                        @if ($item->origem === 'api')
                                            <span class="badge text-bg-light border" title="Buscado na API">API</span>
                                        @endif
                                        <div class="text-muted">{{ $item->descricao }}</div>
                                    </td>
                                    <td class="text-end text-nowrap tabular">{{ $dinheiro($item->valor) }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('painel.vendas.ads.excluir', $item) }}"
                                              onsubmit="return confirm('Remover este lançamento de ads?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-link btn-sm text-danger p-0" title="Remover"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-muted">Nenhum gasto com ads no período.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(() => {
    const css = getComputedStyle(document.querySelector('.painel'));
    const cor = (nome) => css.getPropertyValue(nome).trim();
    const reais = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", sans-serif';
    Chart.defaults.color = cor('--muted');

    const eixos = {
        x: { grid: { display: false }, border: { color: cor('--grid') }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
        y: { grid: { color: cor('--grid') }, border: { display: false }, ticks: { callback: (v) => reais(v) } },
    };
    const dica = {
        backgroundColor: '#0b0b0b', padding: 10, cornerRadius: 8, boxPadding: 4,
        callbacks: { label: (c) => ` ${c.dataset.label}: ${reais(c.parsed.y ?? c.parsed.x)}` },
    };

    const diario = @json($graficoDiario);
    new Chart(document.getElementById('graficoDiario'), {
        type: 'line',
        data: {
            labels: diario.rotulos,
            datasets: [
                { label: 'Valor a liquidar', data: diario.liquidar, borderColor: cor('--serie-1'), backgroundColor: cor('--serie-1'),
                  borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: .3 },
                { label: 'Lucro líquido', data: diario.lucro, borderColor: cor('--serie-2'), backgroundColor: cor('--serie-2'),
                  borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: .3 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: dica },
            scales: eixos,
        },
    });

    const lojas = @json($graficoLojas);
    const alvoLojas = document.getElementById('graficoLojas');
    if (alvoLojas) {
        new Chart(alvoLojas, {
            type: 'bar',
            data: {
                labels: lojas.rotulos,
                datasets: [{ label: 'Lucro líquido', data: lojas.lucro, backgroundColor: cor('--serie-1'),
                             borderRadius: 4, borderSkipped: 'start', maxBarThickness: 56 }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: dica },
                scales: eixos,
            },
        });
    }
})();
</script>
@endsection
