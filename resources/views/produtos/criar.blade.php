@extends('layouts.app')

@section('titulo', 'Novo produto')

@section('content')

<div class="container-fluid px-3 px-md-4 py-3">

    <div class="d-flex align-items-center gap-2 mb-3">
        <a
            href="{{ route('produtos.listar') }}"
            class="btn btn-light border rounded-circle"
            style="width: 42px; height: 42px;"
        >
            ←
        </a>

        <div>
            <h1 class="h4 mb-0">Novo produto</h1>
            <small class="text-muted">
                Cadastre o produto e controle seu estoque
            </small>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-3">
            <strong>Verifique os dados informados.</strong>

            <ul class="mb-0 mt-2 ps-3">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ route('produtos.salvar') }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf

        {{-- IMAGEM --}}
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body">

                <label class="form-label fw-semibold">
                    Imagem do produto
                </label>

                <div
                    id="areaImagem"
                    class="border rounded-4 p-3 text-center"
                    style="cursor: pointer;"
                    onclick="document.getElementById('imagem').click()"
                >
                    <div id="previewImagem">

                        <div class="py-4">
                            <div class="fs-1">📷</div>

                            <div class="fw-semibold mt-2">
                                Adicionar imagem
                            </div>

                            <small class="text-muted">
                                JPG, PNG ou WEBP até 5 MB
                            </small>
                        </div>

                    </div>
                </div>

                <input
                    type="file"
                    name="imagem"
                    id="imagem"
                    class="d-none"
                    accept="image/jpeg,image/png,image/webp"
                >

            </div>
        </div>

        {{-- DADOS DO PRODUTO --}}
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body">

                <h2 class="h6 fw-bold mb-3">
                    Dados do produto
                </h2>

                <div class="mb-3">
                    <label
                        for="nome"
                        class="form-label fw-semibold"
                    >
                        Nome do produto
                    </label>

                    <input
                        type="text"
                        name="nome"
                        id="nome"
                        class="form-control form-control-lg"
                        value="{{ old('nome') }}"
                        placeholder="Ex.: Kit organizador"
                        required
                    >
                </div>

                <div class="row g-3">

                    <div class="col-12 col-sm-6">
                        <label
                            for="preco_custo"
                            class="form-label fw-semibold"
                        >
                            Preço de custo
                        </label>

                        <div class="input-group input-group-lg">
                            <span class="input-group-text">
                                R$
                            </span>

                            <input
                                type="number"
                                name="preco_custo"
                                id="preco_custo"
                                class="form-control"
                                value="{{ old('preco_custo', '0,00') }}"
                                min="0"
                                step="0.01"
                                required
                            >
                        </div>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label
                            for="preco_venda"
                            class="form-label fw-semibold"
                        >
                            Preço de venda
                        </label>

                        <div class="input-group input-group-lg">
                            <span class="input-group-text">
                                R$
                            </span>

                            <input
                                type="number"
                                name="preco_venda"
                                id="preco_venda"
                                class="form-control"
                                value="{{ old('preco_venda', '0,00') }}"
                                min="0"
                                step="0.01"
                                required
                            >
                        </div>
                    </div>

                </div>

                {{-- VALOR GANHO --}}
                <div class="mt-3 p-3 bg-light rounded-4">

                    <div class="d-flex justify-content-between align-items-center">

                        <span class="text-muted">
                            Valor ganho por unidade
                        </span>

                        <strong
                            id="valorGanho"
                            class="fs-5"
                        >
                            R$ 0,00
                        </strong>

                    </div>

                    <small class="text-muted">
                        Preço de venda menos preço de custo.
                    </small>

                </div>

            </div>
        </div>

        {{-- ESTOQUE --}}
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body">

                <h2 class="h6 fw-bold mb-3">
                    Estoque
                </h2>

                <div class="row g-3">

                    <div class="col-12 col-sm-6">
                        <label
                            for="quantidade_estoque"
                            class="form-label fw-semibold"
                        >
                            Estoque inicial
                        </label>

                        <input
                            type="number"
                            name="quantidade_estoque"
                            id="quantidade_estoque"
                            class="form-control form-control-lg"
                            value="{{ old('quantidade_estoque', 0) }}"
                            min="0"
                            required
                        >
                    </div>

                    <div class="col-12 col-sm-6">
                        <label
                            for="estoque_minimo"
                            class="form-label fw-semibold"
                        >
                            Estoque mínimo
                        </label>

                        <input
                            type="number"
                            name="estoque_minimo"
                            id="estoque_minimo"
                            class="form-control form-control-lg"
                            value="{{ old('estoque_minimo', 0) }}"
                            min="0"
                            required
                        >
                    </div>

                </div>

                <div class="alert alert-info mt-3 mb-0 rounded-3">
                    <small>
                        O sistema poderá indicar quando o estoque
                        atingir ou ficar abaixo do estoque mínimo.
                    </small>
                </div>

            </div>
        </div>

        {{-- BOTÕES --}}
        <div class="d-grid gap-2 pb-4">

            <button
                type="submit"
                class="btn btn-primary btn-lg rounded-3"
            >
                Cadastrar produto
            </button>

            <a
                href="{{ route('produtos.listar') }}"
                class="btn btn-light border btn-lg rounded-3"
            >
                Cancelar
            </a>

        </div>

    </form>

</div>

@endsection

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    const campoCusto = document.getElementById('preco_custo');
    const campoVenda = document.getElementById('preco_venda');
    const valorGanho = document.getElementById('valorGanho');

    function converterNumero(valor) {
        valor = String(valor).replace(',', '.');

        const numero = parseFloat(valor);

        return isNaN(numero) ? 0 : numero;
    }

    function atualizarValorGanho() {

        const custo = converterNumero(campoCusto.value);
        const venda = converterNumero(campoVenda.value);

        const ganho = venda - custo;

        valorGanho.textContent = ganho.toLocaleString(
            'pt-BR',
            {
                style: 'currency',
                currency: 'BRL'
            }
        );
    }

    campoCusto.addEventListener(
        'input',
        atualizarValorGanho
    );

    campoVenda.addEventListener(
        'input',
        atualizarValorGanho
    );

    atualizarValorGanho();


    const campoImagem = document.getElementById('imagem');
    const previewImagem = document.getElementById('previewImagem');

    campoImagem.addEventListener('change', function (evento) {

        const arquivo = evento.target.files[0];

        if (!arquivo) {
            return;
        }

        const leitor = new FileReader();

        leitor.onload = function (e) {

            previewImagem.innerHTML = `
                <img
                    src="${e.target.result}"
                    alt="Prévia da imagem"
                    class="img-fluid rounded-3"
                    style="max-height: 260px; object-fit: contain;"
                >
                <div class="small text-muted mt-2">
                    Clique para trocar a imagem
                </div>
            `;
        };

        leitor.readAsDataURL(arquivo);
    });

});
</script>

@endpush