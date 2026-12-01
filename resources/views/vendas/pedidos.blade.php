@extends('layouts.app')

@php
    $dinheiro = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');

    // Margem: >= 30% verde · 10% a 30% amarela · < 10% vermelha
    $faixaMargem = function (?float $margem): array {
        if ($margem === null) return ['sem-custo', 'bi-question-circle', 'sem custo'];
        if ($margem >= 30)    return ['boa', 'bi-arrow-up-circle', number_format($margem, 1, ',', '.') . '%'];
        if ($margem >= 10)    return ['media', 'bi-dash-circle', number_format($margem, 1, ',', '.') . '%'];
        return ['ruim', 'bi-arrow-down-circle', number_format($margem, 1, ',', '.') . '%'];
    };

    $margemTotal = $totais->venda_com_custo > 0 ? $totais->lucro / $totais->venda_com_custo * 100 : null;
@endphp

@section('content')
<style>
    .vendas { --ink-2: #52514e; --muted: #898781; --borda: rgba(11,11,11,.10); font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
    .vendas .bloco { background: #fcfcfb; border: 1px solid var(--borda); border-radius: 14px; }
    .vendas .rotulo { color: var(--ink-2); font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; }
    .vendas .numero { font-size: 1.3rem; font-weight: 650; }
    .vendas .tabular { font-variant-numeric: tabular-nums; }
    .vendas .margem { display: inline-flex; align-items: center; gap: 4px; padding: 2px 10px; border-radius: 999px;
                      font-size: .8rem; font-weight: 600; white-space: nowrap; }
    .vendas .margem.boa { background: #e3f4e3; color: #006300; }
    .vendas .margem.media { background: #fff3d6; color: #8a5a00; }
    .vendas .margem.ruim { background: #fbe4e4; color: #b42828; }
    .vendas .margem.sem-custo { background: #f0efec; color: #52514e; }
    .vendas .bi-chevron-right { transition: transform .15s; display: inline-block; }
    .vendas .detalhe { background: #f9f9f7; }
</style>

<div class="container-fluid py-4 vendas">
    <div class="mb-3">
        <h1 class="h3 mb-1">Pedidos</h1>
        <p class="text-muted mb-0">{{ $filtros['inicio']->format('d/m/Y') }} a {{ $filtros['fim']->format('d/m/Y') }} · margem = lucro ÷ preço de venda</p>
    </div>

    {{-- Filtros --}}
    <form method="GET" class="bloco p-3 mb-3 d-flex flex-wrap align-items-end gap-3">
        <div>
            <label class="form-label small text-muted mb-1">De</label>
            <input type="date" name="inicio" value="{{ $filtros['inicio']->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Até</label>
            <input type="date" name="fim" value="{{ $filtros['fim']->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Conta</label>
            <select name="loja_id" class="form-select form-select-sm">
                <option value="">Todas</option>
                @foreach ($lojas as $loja)
                    <option value="{{ $loja->id }}" @selected($filtros['loja_id'] == $loja->id)>{{ $loja->nome }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Marketplace</label>
            <select name="marketplace" class="form-select form-select-sm">
                <option value="">Todos</option>
                @foreach ($marketplaces as $valor => $texto)
                    <option value="{{ $valor }}" @selected($filtros['marketplace'] === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Situação</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Todas</option>
                <option value="liquidado" @selected($filtros['status'] === 'liquidado')>Já recebido</option>
                <option value="a_liberar" @selected($filtros['status'] === 'a_liberar')>A liberar</option>
            </select>
        </div>
        <div>
            <label class="form-label small text-muted mb-1">Ordenar</label>
            <select name="ordem" class="form-select form-select-sm">
                @foreach ($ordenacoes as $valor => $texto)
                    <option value="{{ $valor }}" @selected($filtros['ordem'] === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-grow-1" style="min-width:200px">
            <label class="form-label small text-muted mb-1">Buscar</label>
            <input type="search" name="busca" value="{{ $filtros['busca'] }}" placeholder="Nº do pedido ou produto" class="form-control form-control-sm">
        </div>
        <div class="form-check mb-1">
            <input type="checkbox" name="sem_custo" value="1" id="sem_custo" class="form-check-input" @checked($filtros['sem_custo'])>
            <label for="sem_custo" class="form-check-label small">Só sem custo</label>
        </div>
        <button class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Filtrar</button>
    </form>

    {{-- Totais do filtro --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Pedidos', number_format($totais->pedidos, 0, ',', '.'), $totais->sem_custo ? $totais->sem_custo . ' sem custo' : 'todos com custo'],
            ['Vendas', $dinheiro($totais->venda), 'preço de venda, já sem seus cupons'],
            ['A liquidar', $dinheiro($totais->liquidar), 'o que cai na conta'],
            ['Custo', $dinheiro($totais->custo), 'dos produtos'],
            ['Lucro', $dinheiro($totais->lucro), 'sem descontar ads'],
        ] as [$titulo, $valor, $nota])
            <div class="col-6 col-md-4 col-xl">
                <div class="bloco p-3 h-100">
                    <div class="rotulo">{{ $titulo }}</div>
                    <div class="numero tabular">{{ $valor }}</div>
                    <div class="small text-muted">{{ $nota }}</div>
                </div>
            </div>
        @endforeach
        <div class="col-6 col-md-4 col-xl">
            <div class="bloco p-3 h-100">
                <div class="rotulo">Margem média</div>
                @php [$classe, $icone, $texto] = $faixaMargem($margemTotal); @endphp
                <div class="mt-1"><span class="margem {{ $classe }} fs-6"><i class="bi {{ $icone }}"></i> {{ $texto }}</span></div>
                <div class="small text-muted mt-1">verde ≥ 30% · vermelho &lt; 10%</div>
            </div>
        </div>
    </div>

    {{-- Lista --}}
    <div class="bloco">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Pedido</th>
                        <th>Produtos</th>
                        <th class="text-center">Qtd</th>
                        <th class="text-end">Venda</th>
                        <th class="text-end">A liquidar</th>
                        <th class="text-end">Custo</th>
                        <th class="text-end">Lucro</th>
                        <th class="text-center">Margem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pedidos as $pedido)
                        @php [$classe, $icone, $texto] = $faixaMargem($pedido->margem()); @endphp
                        <tr>
                            <td class="small text-nowrap">
                                <div class="fw-semibold">{{ $pedido->data_pedido?->format('d/m/Y') }}</div>
                                <div class="text-muted">{{ $pedido->identificador_pedido }}</div>
                                <div>
                                    <span class="text-muted">{{ $pedido->loja?->nome }} · {{ $marketplaces[$pedido->marketplace] ?? $pedido->marketplace }}</span> ·
                                    @if ($pedido->status === 'liquidado')
                                        <span class="text-success"><i class="bi bi-check2"></i> recebido</span>
                                    @else
                                        <span class="text-warning-emphasis"><i class="bi bi-hourglass-split"></i> a liberar</span>
                                    @endif
                                </div>
                            </td>
                            <td class="small" style="min-width:280px">
                                <button type="button" class="btn btn-link btn-sm p-0 text-start text-body text-decoration-none abrir-detalhe"
                                        data-alvo="detalhe-{{ $pedido->id }}" title="Ver taxas do pedido">
                                    <i class="bi bi-chevron-right text-muted"></i>
                                    {!! nl2br(e(\Illuminate\Support\Str::limit($pedido->produtos, 140))) !!}
                                </button>
                            </td>
                            <td class="text-center">{{ $pedido->quantidade }}</td>
                            <td class="text-end text-nowrap tabular text-muted">{{ $dinheiro($pedido->valor_venda) }}</td>
                            <td class="text-end text-nowrap tabular">{{ $dinheiro($pedido->valor_liquidar) }}</td>
                            <td class="text-end text-nowrap tabular">{{ $pedido->custo_total !== null ? $dinheiro($pedido->custo_total) : '—' }}</td>
                            <td class="text-end text-nowrap tabular fw-semibold {{ $pedido->lucro !== null && $pedido->lucro < 0 ? 'text-danger' : '' }}">
                                {{ $pedido->lucro !== null ? $dinheiro($pedido->lucro) : '—' }}
                            </td>
                            <td class="text-center">
                                <span class="margem {{ $classe }}"><i class="bi {{ $icone }}"></i> {{ $texto }}</span>
                            </td>
                        </tr>
                        <tr id="detalhe-{{ $pedido->id }}" class="d-none">
                            <td colspan="8" class="detalhe">
                                    <div class="p-2">
                                        <table class="table table-sm small mb-0 tabular">
                                            <thead>
                                                <tr class="text-muted">
                                                    <th>Item</th><th class="text-end">Venda</th><th class="text-end">Comissão</th>
                                                    <th class="text-end">Taxa serviço</th><th class="text-end">Afiliado</th>
                                                    <th class="text-end">Frete</th><th class="text-end">Impostos</th><th class="text-end">Recebe</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($pedido->pedido_completo ?? [] as $item)
                                                    <tr>
                                                        <td>{{ $item['variacao'] ?? '—' }} <span class="text-muted">x{{ (int) ($item['quantidade'] ?? 1) }}</span></td>
                                                        <td class="text-end">{{ $dinheiro($item['venda_liquida'] ?? 0) }}</td>
                                                        <td class="text-end text-danger">{{ $dinheiro($item['comissao'] ?? 0) }}</td>
                                                        <td class="text-end text-danger">{{ $dinheiro($item['taxa_servico'] ?? 0) }}</td>
                                                        <td class="text-end text-danger">{{ $dinheiro($item['comissao_afiliado'] ?? 0) }}</td>
                                                        <td class="text-end text-danger">{{ $dinheiro($item['frete'] ?? 0) }}</td>
                                                        <td class="text-end text-danger">{{ $dinheiro($item['impostos'] ?? 0) }}</td>
                                                        <td class="text-end fw-semibold">{{ $dinheiro($item['valor_receber'] ?? 0) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        @if ($pedido->data_liquidacao)
                                            <div class="text-muted small mt-1">Pago pelo TikTok em {{ $pedido->data_liquidacao->format('d/m/Y') }}</div>
                                        @endif
                                    </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">Nenhum pedido com esses filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3 d-flex justify-content-center">{{ $pedidos->links('pagination::bootstrap-5') }}</div>
</div>

<script>
    document.querySelectorAll('.abrir-detalhe').forEach((botao) => {
        botao.addEventListener('click', () => {
            const linha = document.getElementById(botao.dataset.alvo);
            const abriu = linha.classList.toggle('d-none') === false;
            botao.querySelector('.bi-chevron-right').style.transform = abriu ? 'rotate(90deg)' : '';
        });
    });
</script>
@endsection
