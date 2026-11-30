@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Fechamento</h1>
            <p class="text-muted mb-0">Resumo das vendas de produtos no período selecionado.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('fechamento.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4 col-lg-3">
                    <label for="data_inicial" class="form-label fw-semibold">Data inicial</label>
                    <input
                        type="date"
                        id="data_inicial"
                        name="data_inicial"
                        class="form-control"
                        value="{{ $dataInicial }}"
                    >
                </div>

                <div class="col-md-4 col-lg-3">
                    <label for="data_final" class="form-label fw-semibold">Data final</label>
                    <input
                        type="date"
                        id="data_final"
                        name="data_final"
                        class="form-control"
                        value="{{ $dataFinal }}"
                    >
                </div>

                <div class="col-md-4 col-lg-auto">
                    <button type="submit" class="btn btn-primary w-100">
                        Filtrar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Produtos vendidos</div>
                    <div class="fs-3 fw-bold">{{ $produtos->count() }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Quantidade vendida</div>
                    <div class="fs-3 fw-bold">{{ number_format($quantidadeTotal, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total de vendas</div>
                    <div class="fs-3 fw-bold">R$ {{ number_format($vendasTotal, 2, ',', '.') }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Lucro</div>
                    <div class="fs-3 fw-bold {{ $lucroTotal >= 0 ? 'text-success' : 'text-danger' }}">
                        R$ {{ number_format($lucroTotal, 2, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0 py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1">Produtos</h5>
                    <div class="text-muted small">
                        {{ \Carbon\Carbon::parse($dataInicial)->format('d/m/Y') }}
                        até
                        {{ \Carbon\Carbon::parse($dataFinal)->format('d/m/Y') }}
                    </div>
                </div>

                <span class="badge bg-light text-dark border">
                    {{ $produtos->count() }} {{ $produtos->count() === 1 ? 'produto' : 'produtos' }}
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            @forelse($produtos as $item)
                @php
                    $produto = $item['produto'];
                    $imagem = $produto->imagem
                        ? (str_starts_with($produto->imagem, 'http')
                            ? $produto->imagem
                            : asset('storage/' . ltrim($produto->imagem, '/')))
                        : null;
                @endphp

                <div class="produto-fechamento border-top px-3 px-md-4 py-3">
                    <div class="row align-items-center g-3">
                        <div class="col-auto">
                            @if($imagem)
                                <img
                                    src="{{ $imagem }}"
                                    alt="{{ $produto->nome }}"
                                    class="produto-imagem"
                                >
                            @else
                                <div class="produto-imagem produto-sem-imagem">
                                    <span>Sem foto</span>
                                </div>
                            @endif
                        </div>

                        <div class="col">
                            <div class="fw-bold fs-6 mb-1">
                                {{ $produto->nome }}
                            </div>

                            <div class="text-muted small">
                                {{ number_format($item['quantidade'], 0, ',', '.') }}
                                {{ $item['quantidade'] == 1 ? 'unidade vendida' : 'unidades vendidas' }}
                            </div>
                        </div>

                        <div class="col-6 col-md-auto produto-dado">
                            <div class="text-muted small">Vendas</div>
                            <div class="fw-semibold">
                                R$ {{ number_format($item['vendas'], 2, ',', '.') }}
                            </div>
                        </div>

                        <div class="col-6 col-md-auto produto-dado">
                            <div class="text-muted small">Custo</div>
                            <div class="fw-semibold">
                                R$ {{ number_format($item['custo'], 2, ',', '.') }}
                            </div>
                        </div>

                        <div class="col-6 col-md-auto produto-dado">
                            <div class="text-muted small">Lucro</div>
                            <div class="fw-semibold {{ $item['lucro'] >= 0 ? 'text-success' : 'text-danger' }}">
                                R$ {{ number_format($item['lucro'], 2, ',', '.') }}
                            </div>
                        </div>

                        <div class="col-6 col-md-auto produto-dado">
                            <div class="text-muted small">Margem</div>
                            <div class="fw-semibold {{ $item['margem'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($item['margem'], 2, ',', '.') }}%
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 px-3">
                    <div class="fs-5 fw-semibold mb-1">Nenhuma venda encontrada</div>
                    <div class="text-muted">
                        Não existem vendas de produtos no período selecionado.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="mb-4">Resumo do fechamento</h5>

            <div class="row g-3">
                <div class="col-md-3">
                    <div class="resumo-item">
                        <div class="text-muted small">Produtos</div>
                        <div class="fs-5 fw-bold">{{ $produtos->count() }}</div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="resumo-item">
                        <div class="text-muted small">Unidades vendidas</div>
                        <div class="fs-5 fw-bold">
                            {{ number_format($quantidadeTotal, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="resumo-item">
                        <div class="text-muted small">Total de vendas</div>
                        <div class="fs-5 fw-bold">
                            R$ {{ number_format($vendasTotal, 2, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="resumo-item">
                        <div class="text-muted small">Total de custos</div>
                        <div class="fs-5 fw-bold">
                            R$ {{ number_format($custoTotal, 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <div class="text-muted small">Resultado do período</div>
                    <div class="display-6 fw-bold {{ $lucroTotal >= 0 ? 'text-success' : 'text-danger' }}">
                        R$ {{ number_format($lucroTotal, 2, ',', '.') }}
                    </div>
                </div>

                <div class="col-md-4 text-md-end">
                    <div class="text-muted small">Margem total</div>
                    <div class="fs-3 fw-bold {{ $margemTotal >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($margemTotal, 2, ',', '.') }}%
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .produto-fechamento {
        transition: background-color .15s ease;
    }

    .produto-fechamento:hover {
        background-color: #f8f9fa;
    }

    .produto-imagem {
        width: 72px;
        height: 72px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #e9ecef;
        background: #f8f9fa;
    }

    .produto-sem-imagem {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #8a8f98;
        font-size: 11px;
        text-align: center;
        padding: 5px;
    }

    .produto-dado {
        min-width: 120px;
    }

    .resumo-item {
        padding: 12px 15px;
        background: #f8f9fa;
        border-radius: 10px;
    }

    @media (max-width: 767.98px) {
        .produto-dado {
            min-width: 50%;
        }

        .produto-imagem {
            width: 60px;
            height: 60px;
        }
    }
</style>
@endsection