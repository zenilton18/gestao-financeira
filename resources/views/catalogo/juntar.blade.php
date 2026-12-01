@extends('layouts.app')

@php
    $origemDe = fn ($variacao) => $variacao->vinculos
        ->map(fn ($v) => $v->loja?->nome . ' · ' . (str_starts_with($v->sku_marketplace, 'MLB') || strlen($v->sku_marketplace) < 15 ? 'Mercado Livre' : 'TikTok'))
        ->unique()->join(', ');
@endphp

@section('content')
<div class="container-fluid py-4" style="max-width: 1100px">
    <a href="{{ route('catalogo.produtos') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Meus produtos</a>
    <h1 class="h3 mt-2 mb-1">Juntar produto repetido</h1>
    <p class="text-muted">
        O produto abaixo será juntado no que você escolher e depois apagado. Os anúncios nos marketplaces não mudam:
        só as vendas passam a usar o produto e o custo do que fica.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex gap-3 align-items-center">
            @if ($produto->urlFoto())
                <img src="{{ $produto->urlFoto() }}" alt="" class="rounded border" style="width:64px;height:64px;object-fit:cover">
            @endif
            <div>
                <div class="small text-muted">Produto repetido (será apagado)</div>
                <div class="fw-semibold">{{ $produto->nome }}</div>
                <div class="small text-muted">{{ $produto->variacoes->count() }} variação(ões)</div>
            </div>
        </div>
    </div>

    {{-- 1) escolher o produto que fica --}}
    <form method="GET" class="card border-0 shadow-sm mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-9">
                <label for="destino" class="form-label fw-semibold">Juntar com (produto que fica)</label>
                <select id="destino" name="destino" class="form-select" required onchange="this.form.submit()">
                    <option value="">— escolha —</option>
                    @foreach ($opcoes as $opcao)
                        <option value="{{ $opcao->id }}" @selected($destino?->id === $opcao->id)>{{ $opcao->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-primary w-100">Ver variações</button>
            </div>
        </div>
    </form>

    {{-- 2) confirmar os pares de variação --}}
    @if ($destino)
        <form method="POST" action="{{ route('catalogo.produtos.juntar.salvar', $produto) }}" class="card border-0 shadow-sm"
              onsubmit="return confirm('Juntar e apagar o produto repetido? Isso não pode ser desfeito pelo sistema.')">
            @csrf
            <input type="hidden" name="destino" value="{{ $destino->id }}">
            <div class="card-body">
                <p class="small text-muted mb-2">
                    Para cada variação do produto repetido, escolha a variação igual em <strong>{{ $destino->nome }}</strong>.
                    Já deixei sugerido o que parece ser o mesmo; confira antes de confirmar.
                </p>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Variação repetida</th>
                                <th class="text-center"><i class="bi bi-arrow-right"></i></th>
                                <th style="min-width:260px">Juntar com</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($produto->variacoes as $variacao)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $variacao->nome }}</div>
                                        <div class="small text-muted">
                                            SKU: {{ $variacao->sku ?? '—' }} · custo: {{ $variacao->custo !== null ? 'R$ ' . number_format($variacao->custo, 2, ',', '.') : '—' }}
                                        </div>
                                        <div class="small text-muted">{{ $origemDe($variacao) }}</div>
                                    </td>
                                    <td class="text-center text-muted"><i class="bi bi-arrow-right"></i></td>
                                    <td>
                                        <select name="pares[{{ $variacao->id }}]" class="form-select form-select-sm">
                                            <option value="">Mover como variação nova</option>
                                            @foreach ($destino->variacoes as $alvo)
                                                <option value="{{ $alvo->id }}" @selected(($pares[$variacao->id] ?? null) === $alvo->id)>
                                                    {{ $alvo->nome }}{{ $alvo->sku ? ' (' . $alvo->sku . ')' : '' }}{{ $alvo->custo !== null ? ' · R$ ' . number_format($alvo->custo, 2, ',', '.') : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white text-end">
                <button type="submit" class="btn btn-primary"><i class="bi bi-intersect"></i> Juntar produtos</button>
            </div>
        </form>
    @endif
</div>
@endsection
