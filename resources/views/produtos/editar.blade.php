@extends('layouts.app')

@section('titulo', 'Editar produto')

@section('content')

<div>

    {{-- CABEÇALHO --}}

    <div class="mb-4">

        <a
            href="{{ route('produtos.listar') }}"
            class="text-decoration-none"
        >
            ← Voltar para produtos
        </a>

        <h1 class="mt-3 mb-1">
            Editar produto
        </h1>

        <p class="text-muted mb-0">
            {{ $produto->nome }}
        </p>

    </div>


    {{-- ERROS --}}

    @if($errors->any())

        <div class="alert alert-danger">

            <ul class="mb-0">

                @foreach($errors->all() as $erro)

                    <li>
                        {{ $erro }}
                    </li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="row g-3">

        {{-- DADOS DO PRODUTO --}}

        <div class="col-12 col-lg-8">

            <form
                action="{{ route('produtos.atualizar', $produto) }}"
                method="POST"
                enctype="multipart/form-data"
            >

                @csrf

                @method('PUT')


                <div class="card">

                    <div class="card-body">

                        <h5 class="mb-4">
                            Dados do produto
                        </h5>


                        {{-- IMAGEM --}}

                        <div class="mb-4">

                            <label class="form-label">
                                Imagem
                            </label>

                            @if($produto->imagem)

                                <div class="mb-3">

                                    <img
                                        src="{{ asset('storage/' . $produto->imagem) }}"
                                        alt="{{ $produto->nome }}"
                                        style="
                                            width: 120px;
                                            height: 120px;
                                            object-fit: cover;
                                            border-radius: 10px;
                                        "
                                    >

                                </div>

                            @endif

                            <input
                                type="file"
                                name="imagem"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >

                        </div>


                        {{-- NOME --}}

                        <div class="mb-4">

                            <label class="form-label">
                                Nome do produto
                            </label>

                            <input
                                type="text"
                                name="nome"
                                class="form-control"
                                value="{{ old('nome', $produto->nome) }}"
                                required
                            >

                        </div>


                        {{-- PREÇOS --}}

                        <div class="row">

                            <div class="col-12 col-md-4 mb-4">

                                <label class="form-label">
                                    Preço de custo
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        R$
                                    </span>

                                    <input
                                        type="number"
                                        name="preco_custo"
                                        id="preco_custo"
                                        class="form-control"
                                        step="0.01"
                                        min="0"
                                        value="{{ old('preco_custo', $produto->preco_custo) }}"
                                        required
                                    >

                                </div>

                            </div>


                            <div class="col-12 col-md-4 mb-4">

                                <label class="form-label">
                                    Preço de venda
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        R$
                                    </span>

                                    <input
                                        type="number"
                                        name="preco_venda"
                                        id="preco_venda"
                                        class="form-control"
                                        step="0.01"
                                        min="0"
                                        value="{{ old('preco_venda', $produto->preco_venda) }}"
                                        required
                                    >

                                </div>

                            </div>


                            <div class="col-12 col-md-4 mb-4">

                                <label class="form-label">
                                    Valor ganho
                                </label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                        R$
                                    </span>

                                    <input
                                        type="text"
                                        id="valor_ganho"
                                        class="form-control"
                                        readonly
                                    >

                                </div>

                            </div>

                        </div>


                        {{-- ESTOQUE --}}

                        <div class="row">

                            <div class="col-12 col-md-6 mb-4">

                                <label class="form-label">
                                    Estoque atual
                                </label>

                                <input
                                    type="number"
                                    name="quantidade_estoque"
                                    class="form-control"
                                    min="0"
                                    value="{{ old('quantidade_estoque', $produto->quantidade_estoque) }}"
                                    required
                                >

                            </div>


                            <div class="col-12 col-md-6 mb-4">

                                <label class="form-label">
                                    Estoque mínimo
                                </label>

                                <input
                                    type="number"
                                    name="estoque_minimo"
                                    class="form-control"
                                    min="0"
                                    value="{{ old('estoque_minimo', $produto->estoque_minimo) }}"
                                    required
                                >

                            </div>

                        </div>

                    </div>


                    <div class="card-footer">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Salvar alterações
                        </button>

                    </div>

                </div>

            </form>

        </div>


        {{-- ESTOQUE --}}

        <div class="col-12 col-lg-4">

            <div class="card">

                <div class="card-body">

                    <h5 class="mb-4">
                        Controle de estoque
                    </h5>


                    <div class="text-center mb-4">

                        <div class="text-muted">
                            Estoque atual
                        </div>

                        <div
                            style="
                                font-size: 48px;
                                font-weight: 700;
                            "
                        >
                            {{ $produto->quantidade_estoque }}
                        </div>


                        @if($produto->quantidade_estoque <= 0)

                            <span class="badge bg-danger">
                                Sem estoque
                            </span>

                        @elseif($produto->estoque_baixo)

                            <span class="badge bg-warning text-dark">
                                Estoque baixo
                            </span>

                        @else

                            <span class="badge bg-success">
                                Estoque normal
                            </span>

                        @endif

                    </div>


                    <hr>


                    {{-- ENTRADA --}}

                    <form
                        action="{{ route('produtos.estoque.adicionar', $produto) }}"
                        method="POST"
                        class="mb-4"
                    >

                        @csrf

                        <label class="form-label">
                            Adicionar estoque
                        </label>

                        <div class="input-group">

                            <input
                                type="number"
                                name="quantidade"
                                class="form-control"
                                min="1"
                                placeholder="Quantidade"
                                required
                            >

                            <button
                                type="submit"
                                class="btn btn-success"
                            >
                                +
                            </button>

                        </div>

                    </form>


                    {{-- SAÍDA --}}

                    <form
                        action="{{ route('produtos.estoque.retirar', $produto) }}"
                        method="POST"
                    >

                        @csrf

                        <label class="form-label">
                            Retirar estoque
                        </label>

                        <div class="input-group">

                            <input
                                type="number"
                                name="quantidade"
                                class="form-control"
                                min="1"
                                max="{{ $produto->quantidade_estoque }}"
                                placeholder="Quantidade"
                                required
                            >

                            <button
                                type="submit"
                                class="btn btn-danger"
                            >
                                −
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>


    {{-- EXCLUIR --}}

    <div class="card mt-3">

        <div class="card-body">

            <h6 class="text-danger">
                Excluir produto
            </h6>

            <p class="text-muted small">
                Essa ação não poderá ser desfeita.
            </p>

            <form
                action="{{ route('produtos.excluir', $produto) }}"
                method="POST"
                onsubmit="return confirm('Deseja realmente excluir este produto?')"
            >

                @csrf

                @method('DELETE')

                <button
                    type="submit"
                    class="btn btn-outline-danger"
                >
                    Excluir produto
                </button>

            </form>

        </div>

    </div>

</div>


<script>

function calcularValorGanho() {

    const precoCusto =
        parseFloat(
            document.getElementById('preco_custo').value
        ) || 0;

    const precoVenda =
        parseFloat(
            document.getElementById('preco_venda').value
        ) || 0;

    const valorGanho =
        precoVenda - precoCusto;

    document.getElementById('valor_ganho').value =
        valorGanho
            .toFixed(2)
            .replace('.', ',');

}

document
    .getElementById('preco_custo')
    .addEventListener(
        'input',
        calcularValorGanho
    );

document
    .getElementById('preco_venda')
    .addEventListener(
        'input',
        calcularValorGanho
    );

calcularValorGanho();

</script>

@endsection