@extends('layouts.app')

@php
    $dinheiro = fn ($valor) => 'R$ ' . number_format((float) $valor, 2, ',', '.');
@endphp

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">TikTok Shop — Importar planilha</h1>
        <p class="text-muted mb-0">Envie o extrato exportado do Seller Center (Finanças → Extratos).</p>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif

    @if (!empty(session('naoVinculados')))
        <div class="alert alert-warning">
            <strong><i class="bi bi-link-45deg"></i> {{ count(session('naoVinculados')) }} produto(s) da conta {{ session('lojaNaoVinculados') }} ainda não estão no catálogo</strong>
            — os pedidos deles ficaram sem custo.
            <a href="{{ route('tiktok-shop.importar-produtos') }}">Importe os produtos desta conta</a> e depois recalcule.
            <ul class="small mb-0 mt-2">
                @foreach (session('naoVinculados') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('tiktok-shop.importar.ler') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4 col-lg-3">
                    <label for="loja_id" class="form-label fw-semibold">Conta do TikTok</label>
                    <select id="loja_id" name="loja_id" required class="form-select @error('loja_id') is-invalid @enderror">
                        <option value="">— escolha —</option>
                        @foreach ($lojas as $loja)
                            <option value="{{ $loja->id }}" @selected(old('loja_id', $lojaEscolhida->id ?? null) == $loja->id)>{{ $loja->nome }}</option>
                        @endforeach
                    </select>
                    @error('loja_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-8 col-lg-5">
                    <label for="planilha" class="form-label fw-semibold">Planilha (.xlsx, .xls ou .csv)</label>
                    <input type="file" id="planilha" name="planilha" accept=".xlsx,.xls,.csv"
                           class="form-control @error('planilha') is-invalid @enderror" required>
                    @error('planilha')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Ler planilha</button>
                </div>
            </form>
        </div>
    </div>

    @isset($pedidos)
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">Pedidos</div>
                    <div class="h4 mb-0">{{ count($pedidos) }}</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">Vendas líquidas</div>
                    <div class="h4 mb-0">{{ $dinheiro($totais['venda_liquida']) }}</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">Taxas do TikTok</div>
                    <div class="h4 mb-0 text-danger">{{ $dinheiro($totais['comissao'] + $totais['taxa_servico'] + $totais['impostos'] + $totais['comissao_afiliado'] + $totais['frete']) }}</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">Valor a receber</div>
                    <div class="h4 mb-0 text-success">{{ $dinheiro($totais['valor_receber']) }}</div>
                </div></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>{{ $nomeArquivo }}</strong>
                    <span class="text-muted">— conta {{ $lojaEscolhida->nome }}</span>
                </div>
                <form method="POST" action="{{ route('tiktok-shop.importar.confirmar') }}">
                    @csrf
                    <input type="hidden" name="arquivo_temporario" value="{{ $arquivoTemporario }}">
                    <input type="hidden" name="loja_id" value="{{ $lojaEscolhida->id }}">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check2-circle"></i> Confirmar importação
                    </button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Pedido</th>
                            <th>Data</th>
                            <th>Produto</th>
                            <th class="text-center">Qtd</th>
                            <th class="text-end">Venda líquida</th>
                            <th class="text-end">Comissão</th>
                            <th class="text-end">Taxa serviço</th>
                            <th class="text-end">Impostos</th>
                            <th class="text-end">A receber</th>
                            <th>Situação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pedidos as $pedido)
                            <tr>
                                <td class="small">{{ $pedido['pedido'] ?? '—' }}</td>
                                <td class="small text-nowrap">{{ $pedido['data_pedido'] ?? '—' }}</td>
                                <td>
                                    <div class="small fw-semibold">{{ \Illuminate\Support\Str::limit($pedido['produto'] ?? '—', 60) }}</div>
                                    <div class="small text-muted">{{ $pedido['variacao'] ?? '' }}</div>
                                </td>
                                <td class="text-center">{{ (int) ($pedido['quantidade'] ?? 0) }}</td>
                                <td class="text-end text-nowrap">{{ $dinheiro($pedido['venda_liquida'] ?? 0) }}</td>
                                <td class="text-end text-nowrap text-danger">{{ $dinheiro($pedido['comissao'] ?? 0) }}</td>
                                <td class="text-end text-nowrap text-danger">{{ $dinheiro($pedido['taxa_servico'] ?? 0) }}</td>
                                <td class="text-end text-nowrap text-danger">{{ $dinheiro($pedido['impostos'] ?? 0) }}</td>
                                <td class="text-end text-nowrap fw-semibold text-success">{{ $dinheiro($pedido['valor_receber'] ?? 0) }}</td>
                                <td class="small">
                                    @if (($pedido['status'] ?? '') === 'liquidado')
                                        <span class="badge text-bg-success"><i class="bi bi-check2"></i> Liquidado</span>
                                        <div class="text-muted">{{ $pedido['data_liquidacao'] ?? '' }}</div>
                                    @else
                                        <span class="badge text-bg-warning"><i class="bi bi-hourglass-split"></i> A liberar</span>
                                        <div class="text-muted">{{ $pedido['situacao'] ?? '' }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">Nenhum pedido encontrado na planilha.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endisset
</div>
@endsection
