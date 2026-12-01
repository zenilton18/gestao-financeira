@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Produtos</h1>
            <p class="text-muted mb-0">Cadastrados automaticamente ao importar pedidos. Preencha a foto e o custo.</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="busca" value="{{ $busca }}" class="form-control" placeholder="Buscar produto">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif

    @if ($pedidosSemCusto > 0)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <i class="bi bi-exclamation-triangle"></i>
                <strong>{{ $pedidosSemCusto }}</strong> pedido(s) sem custo. Preencha o custo dos produtos e clique em recalcular.
            </span>
            <form method="POST" action="{{ route('catalogo.pedidos.recalcular') }}">
                @csrf
                <button type="submit" class="btn btn-warning btn-sm">
                    <i class="bi bi-arrow-repeat"></i> Recalcular pedidos sem custo
                </button>
            </form>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @forelse ($produtos as $produto)
        <form method="POST" action="{{ route('catalogo.produtos.atualizar', $produto) }}" enctype="multipart/form-data"
              class="card border-0 shadow-sm mb-3">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-auto text-center">
                        <label class="d-block mb-0" style="cursor:pointer" title="Clique para trocar a foto">
                            @if ($produto->urlFoto())
                                <img src="{{ $produto->urlFoto() }}" alt="" class="rounded border" style="width:120px;height:120px;object-fit:cover">
                            @else
                                <div class="rounded border border-2 border-primary-subtle bg-light d-flex flex-column align-items-center justify-content-center text-primary"
                                     style="width:120px;height:120px;border-style:dashed !important">
                                    <i class="bi bi-camera fs-2"></i>
                                    <span class="small fw-semibold">Adicionar foto</span>
                                </div>
                            @endif
                            {{-- escolher a imagem já salva o produto --}}
                            <input type="file" name="foto" accept="image/*" class="d-none" onchange="this.form.submit()">
                        </label>
                        @if ($produto->urlFoto())
                            <div class="small text-muted mt-1">clique para trocar</div>
                        @endif
                    </div>

                    <div class="col">
                        <div class="row g-2 mb-3">
                            <div class="col-lg-9">
                                <label class="form-label small text-muted mb-1">Nome</label>
                                <input type="text" name="nome" value="{{ $produto->nome }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-6 col-lg-3">
                                <label class="form-label small text-muted mb-1">Custo padrão (R$)</label>
                                <input type="number" step="0.01" min="0" name="custo" value="{{ $produto->custo }}" class="form-control form-control-sm">
                            </div>
                        </div>

                        <table class="table table-sm align-middle mb-2">
                            <thead class="table-light">
                                <tr>
                                    <th>Variação</th>
                                    <th>SKU do vendedor</th>
                                    <th class="text-center">Lojas</th>
                                    <th style="width:160px">Custo (R$)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($produto->variacoes as $variacao)
                                    <tr>
                                        <td>{{ $variacao->nome }}</td>
                                        <td class="small">{{ $variacao->sku ?? '—' }}</td>
                                        <td class="text-center small text-muted"
                                            title="{{ $variacao->vinculos->map(fn ($v) => $v->loja->nome)->unique()->join(', ') }}">
                                            {{ $variacao->vinculos->count() }}
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="variacoes[{{ $variacao->id }}][custo]"
                                                   value="{{ $variacao->custo }}" placeholder="usa o padrão"
                                                   class="form-control form-control-sm">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('catalogo.produtos.juntar', $produto) }}" class="btn btn-outline-secondary btn-sm"
                               title="Este produto é o mesmo que outro? Junte os dois">
                                <i class="bi bi-intersect"></i> Juntar com…
                            </a>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Salvar</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">
                Nenhum produto ainda. Importe uma planilha em
                <a href="{{ route('tiktok-shop.importar') }}">Importar pedidos</a>.
            </div>
        </div>
    @endforelse

    <div class="d-flex justify-content-center">{{ $produtos->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
