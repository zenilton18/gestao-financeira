@extends('layouts.app')

@section('content')

<div class="container py-4">

    {{-- Cabeçalho --}}
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h3 class="mb-1">Produtos</h3>

            <small class="text-muted">
                Produtos dos marketplaces
            </small>
        </div>

        {{-- Botão de sincronização --}}
        @if($marketplace === 'shopee')

            <a
                href="{{ route('shopee.produtos.sincronizar') }}"
                class="btn btn-primary">

                Sincronizar Shopee

            </a>

        @elseif($marketplace === 'mercadolivre')

            <a
                href="{{ route('mercadolivre.produtos.sincronizar') }}"
                class="btn btn-primary">

                Sincronizar Mercado Livre

            </a>

        @elseif($marketplace === 'tiktok')

            <a
               >

                Sincronizar TikTok

            </a>

        @endif

    </div>


    {{-- Abas --}}
    <div class="card shadow-sm mb-4">

        <div class="card-body p-2">

            <ul class="nav nav-pills nav-fill">

                {{-- SHOPEE --}}
                <li class="nav-item">

                    <a
                        href="{{ route('shopee.produtos.lista') }}"
                        class="nav-link
                            {{ $marketplace === 'shopee' ? 'active' : '' }}">

                        <i class="bi bi-shop me-1"></i>

                        Shopee

                    </a>

                </li>


                {{-- MERCADO LIVRE --}}
                <li class="nav-item">

                    <a
                        href="{{ route('mercadolivre.produtos.lista') }}"
                        class="nav-link
                            {{ $marketplace === 'mercadolivre' ? 'active' : '' }}">

                        <i class="bi bi-cart me-1"></i>

                        Mercado Livre

                    </a>

                </li>


                {{-- TIKTOK --}}
                <li class="nav-item">

                    <a
                        href=""
                        class="nav-link
                            {{ $marketplace === 'tiktok' ? 'active' : '' }}">

                        <i class="bi bi-play-btn me-1"></i>

                        TikTok

                    </a>

                </li>

            </ul>

        </div>

    </div>


    {{-- Mensagem de sucesso --}}
    @if(session('success'))

        <div class="alert alert-success alert-dismissible fade show">

            {{ session('success') }}

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    @endif


    {{-- Tabela --}}
    <div class="card shadow-sm">

        <div class="card-header bg-white">

            <div class="d-flex justify-content-between align-items-center">

                <strong>

                    @if($marketplace === 'shopee')

                        Produtos Shopee

                    @elseif($marketplace === 'mercadolivre')

                        Produtos Mercado Livre

                    @elseif($marketplace === 'tiktok')

                        Produtos TikTok

                    @endif

                </strong>


                <span class="badge bg-secondary">

                    {{ $produtos->total() }}

                    produtos

                </span>

            </div>

        </div>


        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                <tr>

                    <th width="80">
                        Imagem
                    </th>

                    <th>
                        Produto
                    </th>

                    <th>
                        SKU
                    </th>

                    <th>
                        Marca
                    </th>
                    <th>
                        Preço de Custo
                    </th>

                    <th>
                        Preço
                    </th>

                    <th>
                        Estoque
                    </th>

                    <th>
                        Status
                    </th>

                    <th width="100">
                        Ação
                    </th>

                </tr>

                </thead>


                <tbody>

                @forelse($produtos as $produto)

                

                    <tr>

                        {{-- IMAGEM --}}
                        <td>

                            @if($produto->imagem)

                                <img
                                    src="{{ $produto->imagem }}"
                                    width="60"
                                    height="60"
                                    class="rounded border"
                                    style="object-fit: cover;">

                            @else

                                <div
                                    class="bg-light border rounded d-flex align-items-center justify-content-center"
                                    style="width:60px;height:60px;">

                                    <span class="text-muted">
                                        —
                                    </span>

                                </div>

                            @endif

                        </td>


                        {{-- PRODUTO --}}
                        <td>

                            <strong>
                                {{ $produto->nome }}
                            </strong>

                            <br>

                            <small class="text-muted">

                                @if($marketplace === 'shopee')

                                    Shopee ID:
                                    {{ $produto->shopee_item_id }}

                                @elseif($marketplace === 'mercadolivre')

                                    Mercado Livre ID:
                                    {{ $produto->mercadolivre_item_id }}

                                @elseif($marketplace === 'tiktok')

                                    TikTok ID:
                                    {{ $produto->tiktok_item_id }}

                                @endif

                            </small>

                        </td>


                        {{-- SKU --}}
                        <td>

                            {{ $produto->sku ?: '-' }}

                        </td>


                        {{-- MARCA --}}
                        <td>

                            {{ $produto->marca ?: '-' }}

                        </td>
                        {{-- PREÇO dusot --}}
                        <td>

                            @if($produto->preco_custo !== null)

                                R$
                                {{ number_format(
                                    $produto->preco_custo,
                                    2,
                                    ',',
                                    '.'
                                ) }}

                            @else

                                -

                            @endif

                        </td>
                        


                        {{-- PREÇO --}}
                        <td>

                            @if($produto->preco_venda !== null)

                                R$
                                {{ number_format(
                                    $produto->preco_venda,
                                    2,
                                    ',',
                                    '.'
                                ) }}

                            @else

                                -

                            @endif

                        </td>


                        {{-- ESTOQUE --}}
                        <td>

                            @if($produto->estoque_total > 0)

                                <span class="badge bg-success">

                                    {{ $produto->estoque_total }}

                                </span>

                            @else

                                <span class="badge bg-danger">

                                    0

                                </span>

                            @endif

                        </td>


                        {{-- STATUS --}}
                        <td>

                            @if($produto->status)

                                <span class="badge bg-light text-dark border">

                                    {{ $produto->status }}

                                </span>

                            @else

                                -

                            @endif

                        </td>


                        {{-- AÇÃO --}}
                        <td>

                            @if($marketplace === 'shopee')

                                <a
                                    href="{{ route(
                                        'shopee.produtos.editar',
                                        $produto->id
                                    ) }}"
                                    class="btn btn-sm btn-primary">

                                    Editar

                                </a>

                            @elseif($marketplace === 'mercadolivre')

                                <a
                                    href="{{ route(
                                        'mercadolivre.produtos.editar',
                                        $produto->id
                                    ) }}"
                                    class="btn btn-sm btn-primary">

                                    Editar

                                </a>

                            @elseif($marketplace === 'tiktok')

                                <a
                                    href=""
                                    class="btn btn-sm btn-primary">

                                    Editar

                                </a>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="8"
                            class="text-center py-5">

                            <div class="text-muted">

                                Nenhum produto encontrado.

                            </div>

                        </td>

                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

    </div>


    {{-- PAGINAÇÃO --}}
    <div class="mt-3">

        {{ $produtos->links() }}

    </div>

</div>

@endsection