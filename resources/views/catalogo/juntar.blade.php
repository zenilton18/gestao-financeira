@extends('layouts.app')

@php
    $selosDe = fn ($produto) => $produto->ondeVende();
    $selosDaVariacao = fn ($variacao) => $variacao->vinculos
        ->map(fn ($v) => ['marketplace' => $v->marketplace, 'texto' => $v->loja?->nome . ' · ' . $v->nomeMarketplace()])
        ->unique('texto');
    $dinheiro = fn ($valor) => $valor !== null && (float) $valor > 0 ? 'R$ ' . number_format((float) $valor, 2, ',', '.') : null;
    $foto = fn ($p, $tamanho) => $p->urlFoto()
        ? '<img src="' . e($p->urlFoto()) . '" alt="" class="rounded border flex-shrink-0" style="width:' . $tamanho . 'px;height:' . $tamanho . 'px;object-fit:cover">'
        : '<div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width:' . $tamanho . 'px;height:' . $tamanho . 'px"><i class="bi bi-image"></i></div>';
@endphp

@section('content')
@include('catalogo.partials.estilo-marketplace')
<style>
    .cartao-produto { transition: border-color .15s, box-shadow .15s; }
    .cartao-produto:hover { border-color: var(--bs-primary) !important; box-shadow: 0 .25rem .75rem rgba(0,0,0,.08); }
    .passo { width:1.6rem; height:1.6rem; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:.85rem; font-weight:700; }
</style>

<div class="container-fluid py-4" style="max-width: 1100px">
    <a href="{{ route('catalogo.produtos') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Meus produtos</a>
    <h1 class="h3 mt-2 mb-1">Juntar produto repetido</h1>
    <p class="text-muted mb-4">
        Use quando o mesmo produto aparece duas vezes. As vendas dos dois passam a usar o produto que fica (e o custo dele).
        Nada muda nos anúncios do TikTok, Mercado Livre ou Shopee.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- Os dois produtos lado a lado --}}
    <div class="row g-3 align-items-stretch mb-4">
        <div class="col-md">
            <div class="card h-100 border-danger-subtle">
                <div class="card-header bg-danger-subtle text-danger-emphasis small fw-semibold">
                    <i class="bi bi-trash"></i> Repetido — será apagado
                </div>
                <div class="card-body d-flex gap-3">
                    {!! $foto($produto, 96) !!}
                    <div class="min-w-0">
                        <div class="fw-semibold">{{ $produto->nome }}</div>
                        <div class="small text-muted mb-1">{{ $produto->variacoes->count() }} variação(ões)</div>
                        @include('catalogo.partials.selos', ['itens' => $selosDe($produto)])
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-auto d-flex align-items-center justify-content-center text-muted">
            <i class="bi bi-arrow-right fs-3 d-none d-md-inline"></i>
            <i class="bi bi-arrow-down fs-3 d-md-none"></i>
        </div>
        <div class="col-md">
            <div class="card h-100 {{ $destino ? 'border-success-subtle' : '' }}">
                <div class="card-header {{ $destino ? 'bg-success-subtle text-success-emphasis' : 'bg-light text-muted' }} small fw-semibold d-flex justify-content-between">
                    <span><i class="bi bi-check2-circle"></i> Produto que fica</span>
                    @if ($destino)
                        <a href="{{ route('catalogo.produtos.juntar', $produto) }}" class="text-decoration-none">trocar</a>
                    @endif
                </div>
                <div class="card-body d-flex gap-3">
                    @if ($destino)
                        {!! $foto($destino, 96) !!}
                        <div class="min-w-0">
                            <div class="fw-semibold">{{ $destino->nome }}</div>
                            <div class="small text-muted mb-1">{{ $destino->variacoes->count() }} variação(ões)</div>
                            @include('catalogo.partials.selos', ['itens' => $selosDe($destino)])
                        </div>
                    @else
                        <div class="text-muted small align-self-center">Escolha abaixo qual produto fica.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (!$destino)
        {{-- Passo 1: escolher o produto que fica --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0"><span class="passo bg-primary text-white me-1">1</span> Qual é o produto igual a este?</h2>
            <input type="search" id="filtro-produtos" class="form-control" style="max-width:320px" placeholder="Filtrar pelo nome…" autofocus>
        </div>
        <p class="small text-muted">Os mais parecidos aparecem primeiro. Confira pela foto e clique no produto.</p>

        <div class="row g-3">
            @foreach ($opcoes as $opcao)
                <div class="col-md-6 col-xl-4 item-produto" data-nome="{{ mb_strtolower(\Illuminate\Support\Str::ascii($opcao->nome)) }}">
                    <a href="{{ route('catalogo.produtos.juntar', [$produto, 'destino' => $opcao->id]) }}"
                       class="card cartao-produto h-100 text-reset text-decoration-none">
                        <div class="card-body d-flex gap-3">
                            {!! $foto($opcao, 72) !!}
                            <div class="min-w-0">
                                <div class="fw-semibold small lh-sm mb-1">{{ $opcao->nome }}</div>
                                <div class="small text-muted mb-1">
                                    {{ $opcao->variacoes->count() }} variação(ões)
                                    @if ($opcao->parecido >= 30)
                                        · <span class="text-success fw-semibold">parecido</span>
                                    @endif
                                </div>
                                @include('catalogo.partials.selos', ['itens' => $selosDe($opcao)])
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        <p id="sem-resultado" class="text-muted text-center py-4 d-none">Nenhum produto com esse nome.</p>

        <script>
            (function () {
                const campo = document.getElementById('filtro-produtos');
                const itens = document.querySelectorAll('.item-produto');
                const vazio = document.getElementById('sem-resultado');
                const limpar = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
                campo.addEventListener('input', function () {
                    const termos = limpar(this.value).split(/\s+/).filter(Boolean);
                    let visiveis = 0;
                    itens.forEach((item) => {
                        const ok = termos.every((t) => item.dataset.nome.includes(t));
                        item.classList.toggle('d-none', !ok);
                        visiveis += ok ? 1 : 0;
                    });
                    vazio.classList.toggle('d-none', visiveis > 0);
                });
            })();
        </script>
    @else
        {{-- Passo 2: conferir as variações --}}
        <form method="POST" action="{{ route('catalogo.produtos.juntar.salvar', $produto) }}"
              onsubmit="return confirm('Juntar os dois e apagar o produto repetido?')">
            @csrf
            <input type="hidden" name="destino" value="{{ $destino->id }}">

            <h2 class="h5 mb-1"><span class="passo bg-primary text-white me-1">2</span> Confira as variações</h2>
            <p class="small text-muted mb-3">
                Para cada variação do repetido, escolha a igual no produto que fica.
                <span class="badge text-bg-success">sugerido</span> = já deixei escolhido o que parece igual; confira.
                Se não existir igual, deixe "Adicionar como variação nova".
            </p>

            <div class="card border-0 shadow-sm">
                <div class="list-group list-group-flush">
                    @foreach ($produto->variacoes as $variacao)
                        @php $sugerido = $pares[$variacao->id] ?? null; @endphp
                        <div class="list-group-item py-3">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-5">
                                    <div class="fw-semibold">{{ $variacao->nome }}</div>
                                    <div class="small text-muted">
                                        SKU {{ $variacao->sku ?? '—' }} · custo {{ $dinheiro($variacao->custo) ?? 'sem custo' }}
                                    </div>
                                    @include('catalogo.partials.selos', ['itens' => $selosDaVariacao($variacao)])
                                </div>
                                <div class="col-md-1 text-center text-muted">
                                    <i class="bi bi-arrow-right d-none d-md-inline"></i><i class="bi bi-arrow-down d-md-none"></i>
                                </div>
                                <div class="col-md-6">
                                    <select name="pares[{{ $variacao->id }}]" class="form-select {{ $sugerido ? 'border-success' : '' }}">
                                        <option value="">➕ Adicionar como variação nova</option>
                                        @foreach ($destino->variacoes as $alvo)
                                            <option value="{{ $alvo->id }}" @selected($sugerido === $alvo->id)>
                                                {{ $alvo->nome }}{{ $alvo->sku && $alvo->sku !== $alvo->nome ? ' — ' . $alvo->sku : '' }} · {{ $dinheiro($alvo->custo) ?? 'sem custo' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($sugerido)
                                        <span class="badge text-bg-success mt-1">sugerido</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">
                        Quando a variação já tem custo no produto que fica, vale esse custo.
                    </span>
                    <div class="d-flex gap-2">
                        <a href="{{ route('catalogo.produtos.juntar', $produto) }}" class="btn btn-outline-secondary">Voltar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-intersect"></i> Juntar produtos</button>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>
@endsection
