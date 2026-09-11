
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1"
    >

    <title>Novo Lançamento</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #f5f7fa;
            color: #212529;
            font-family: Arial, sans-serif;
            margin: 0;
            padding-bottom: 30px;
        }

        .cabecalho {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 14px 16px;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .cabecalho-conteudo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .titulo {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }

        .botao-dashboard {
            white-space: nowrap;
        }

        .container-principal {
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
            padding: 16px;
        }

        .cartao {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .titulo-secao {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-control,
        .form-select {
            min-height: 48px;
            border-radius: 10px;
            font-size: 16px;
        }

        .form-check-input {
            width: 20px;
            height: 20px;
            margin-top: 0;
        }

        .form-check-label {
            font-size: 15px;
        }

        .tipo-lancamento {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .tipo-opcao {
            position: relative;
        }

        .tipo-opcao input {
            position: absolute;
            opacity: 0;
        }

        .tipo-opcao label {
            width: 100%;
            min-height: 52px;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 10px;
            cursor: pointer;
            background: #ffffff;
            font-weight: 600;
        }

        .tipo-opcao input:checked + label {
            border-color: #0d6efd;
            background: #eaf3ff;
            color: #0d6efd;
        }

        /* PRODUTOS */

        .campo-produto {
            position: relative;
        }

        .busca-produto-wrapper {
            position: relative;
        }

        .icone-busca {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 2;
        }

        #busca_produto {
            padding-left: 42px;
        }

        .lista-produtos {
            margin-top: 8px;
            display: none;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            background: #ffffff;
            overflow: hidden;
            max-height: 330px;
            overflow-y: auto;
        }

        .lista-produtos.visivel {
            display: block;
        }

        .produto-item {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px;
            border: 0;
            border-bottom: 1px solid #eeeeee;
            background: #ffffff;
            text-align: left;
            cursor: pointer;
        }

        .produto-item:last-child {
            border-bottom: 0;
        }

        .produto-item:active {
            background: #f1f5f9;
        }

        .produto-item-imagem {
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            border-radius: 10px;
            object-fit: cover;
            background: #f1f3f5;
            border: 1px solid #e9ecef;
        }

        .produto-item-sem-imagem {
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            border-radius: 10px;
            background: #f1f3f5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            font-size: 24px;
            border: 1px solid #e9ecef;
        }

        .produto-item-info {
            min-width: 0;
            flex: 1;
        }

        .produto-item-nome {
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .produto-item-detalhes {
            font-size: 13px;
            color: #6c757d;
        }

        .produto-item-preco {
            font-size: 16px;
            font-weight: 700;
            color: #198754;
            margin-top: 3px;
        }

        .produto-estoque-baixo {
            color: #dc3545;
            font-weight: 600;
        }

        .produto-card-selecionado {
            display: none;
            margin-top: 12px;
            border: 2px solid #198754;
            border-radius: 14px;
            padding: 14px;
            background: #f7fff9;
        }

        .produto-card-selecionado.visivel {
            display: block;
        }

        .produto-card-topo {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .produto-imagem {
            width: 82px;
            height: 82px;
            flex: 0 0 82px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #dee2e6;
            background: #f1f3f5;
        }

        .produto-sem-imagem {
            width: 82px;
            height: 82px;
            flex: 0 0 82px;
            border-radius: 12px;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 32px;
        }

        .produto-dados {
            flex: 1;
            min-width: 0;
        }

        .produto-nome-selecionado {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .produto-info-linha {
            font-size: 14px;
            margin-bottom: 3px;
            color: #495057;
        }

        .produto-info-linha strong {
            color: #212529;
        }

        .botao-remover-produto {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 0;
            background: #ffe5e8;
            color: #dc3545;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 40px;
        }

        .produto-controles {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #d9eee0;
        }

        .quantidade-titulo {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .quantidade-controle {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .botao-quantidade {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            border: 1px solid #ced4da;
            border-radius: 10px;
            background: #ffffff;
            font-size: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .botao-quantidade:active {
            background: #e9ecef;
        }

        #quantidade_produto {
            text-align: center;
            font-weight: 700;
            min-width: 80px;
            flex: 1;
        }

        .produto-estoque-disponivel {
            margin-top: 8px;
            font-size: 13px;
            color: #6c757d;
        }

        .produto-total {
            margin-top: 14px;
            padding: 12px;
            border-radius: 10px;
            background: #e9f7ef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .produto-total-label {
            font-size: 14px;
            color: #495057;
        }

        .produto-total-valor {
            font-size: 22px;
            font-weight: 800;
            color: #198754;
        }

        .mensagem-produtos {
            padding: 16px;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }

        .carregando-produtos {
            padding: 16px;
            text-align: center;
        }

        .produto-selecionado-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
            padding: 4px 8px;
            border-radius: 20px;
            background: #d1e7dd;
            color: #0f5132;
            font-size: 12px;
            font-weight: 700;
        }

        .campo-centro-custo-desabilitado {
            opacity: 0.45;
            pointer-events: none;
        }

        .aviso-venda-produto {
            display: none;
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: #e7f1ff;
            color: #084298;
            font-size: 14px;
        }

        .aviso-venda-produto.visivel {
            display: block;
        }

        /* ALERTA */

        .alert {
            border-radius: 12px;
        }

        /* BOTÃO SALVAR */

        .botao-salvar {
            width: 100%;
            min-height: 52px;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 700;
        }

        /* RESPONSIVO */

        @media (min-width: 576px) {

            .container-principal {
                padding: 24px;
            }

            .cartao {
                padding: 22px;
            }

            .tipo-lancamento {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (min-width: 768px) {

            .cabecalho {
                padding: 16px 24px;
            }

            .container-principal {
                padding-top: 28px;
            }

            .produto-card-topo {
                align-items: center;
            }
        }
    </style>
</head>

<body>

<header class="cabecalho">
    <div class="cabecalho-conteudo">
        <h1 class="titulo">
            Novo Lançamento
        </h1>

        <a
            href="{{ route('dashboard') }}"
            class="btn btn-outline-primary btn-sm botao-dashboard"
        >
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>
    </div>
</header>

<main class="container-principal">

    @if(session('sucesso'))
        <div class="alert alert-success d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill"></i>

            <div>
                {{ session('sucesso') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <div class="fw-bold mb-2">
                Não foi possível salvar o lançamento:
            </div>

            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ route('contas.store') }}"
        method="POST"
        id="formLancamento"
    >
        @csrf

        {{-- TIPO RECEBIDO / PAGO --}}
        <div class="cartao">

            <div class="titulo-secao">
                Tipo de movimentação
            </div>

            <div class="btn-group w-100" role="group">

                <input
                    type="radio"
                    class="btn-check"
                    name="tipo"
                    id="tipo_receber"
                    value="receber"
                    autocomplete="off"
                    {{ old('tipo', 'receber') === 'receber' ? 'checked' : '' }}
                >

                <label
                    class="btn btn-outline-success"
                    for="tipo_receber"
                >
                    <i class="bi bi-arrow-down-circle me-1"></i>
                    Recebido
                </label>

                <input
                    type="radio"
                    class="btn-check"
                    name="tipo"
                    id="tipo_pagar"
                    value="pagar"
                    autocomplete="off"
                    {{ old('tipo') === 'pagar' ? 'checked' : '' }}
                >

                <label
                    class="btn btn-outline-danger"
                    for="tipo_pagar"
                >
                    <i class="bi bi-arrow-up-circle me-1"></i>
                    Pago
                </label>

            </div>

        </div>

        {{-- PRODUTO --}}
        <div class="cartao" id="cartaoProduto">

            <div class="titulo-secao">
                <i class="bi bi-box-seam me-1"></i>
                Venda de produto
            </div>

            <div class="campo-produto">

                <label
                    for="busca_produto"
                    class="form-label"
                >
                    Buscar produto
                </label>

                <div class="busca-produto-wrapper">

                    <i class="bi bi-search icone-busca"></i>

                    <input
                        type="search"
                        id="busca_produto"
                        class="form-control"
                        placeholder="Digite o nome do produto..."
                        autocomplete="off"
                    >

                </div>

                <div
                    id="lista_produtos"
                    class="lista-produtos"
                ></div>

                {{-- PRODUTO SELECIONADO --}}
                <div
                    id="produto_selecionado"
                    class="produto-card-selecionado"
                >

                    <div class="produto-card-topo">

                        <div id="produto_imagem_container">
                            <div class="produto-sem-imagem">
                                <i class="bi bi-box-seam"></i>
                            </div>
                        </div>

                        <div class="produto-dados">

                            <div
                                id="produto_nome_selecionado"
                                class="produto-nome-selecionado"
                            ></div>

                            <div class="produto-info-linha">
                                Preço de venda:
                                <strong id="produto_preco_venda"></strong>
                            </div>

                            <div class="produto-info-linha">
                                Preço de custo:
                                <strong id="produto_preco_custo"></strong>
                            </div>

                            <div class="produto-info-linha">
                                Ganho:
                                <strong id="produto_ganho"></strong>
                            </div>

                            <div class="produto-selecionado-badge">
                                <i class="bi bi-check-circle-fill"></i>
                                Produto selecionado
                            </div>

                        </div>

                        <button
                            type="button"
                            class="botao-remover-produto"
                            id="remover_produto"
                            title="Remover produto"
                        >
                            <i class="bi bi-x-lg"></i>
                        </button>

                    </div>

                    <div class="produto-controles">

                        <div class="quantidade-titulo">
                            Quantidade
                        </div>

                        <div class="quantidade-controle">

                            <button
                                type="button"
                                class="botao-quantidade"
                                id="diminuir_quantidade"
                            >
                                <i class="bi bi-dash"></i>
                            </button>

                            <input
                                type="number"
                                id="quantidade_produto"
                                class="form-control"
                                min="1"
                                step="1"
                                value="1"
                                inputmode="numeric"
                            >

                            <button
                                type="button"
                                class="botao-quantidade"
                                id="aumentar_quantidade"
                            >
                                <i class="bi bi-plus"></i>
                            </button>

                        </div>

                        <div
                            class="produto-estoque-disponivel"
                            id="produto_estoque"
                        ></div>

                        <div class="produto-total">

                            <span class="produto-total-label">
                                Total da venda
                            </span>

                            <span
                                class="produto-total-valor"
                                id="produto_total"
                            >
                                R$ 0,00
                            </span>

                        </div>

                    </div>

                </div>

                <div
                    id="aviso_venda_produto"
                    class="aviso-venda-produto"
                >
                    <i class="bi bi-info-circle me-1"></i>

                    O centro de custo será registrado automaticamente como
                    <strong>Venda de Produtos</strong>.
                </div>

            </div>

            <input
                type="hidden"
                name="produto_id"
                id="produto_id"
                value="{{ old('produto_id') }}"
            >

            <input
                type="hidden"
                name="quantidade"
                id="quantidade"
                value="{{ old('quantidade', 1) }}"
            >

        </div>

        {{-- TIPO DE LANÇAMENTO --}}
        <div class="cartao" id="cartaoCentroCusto">

            <div class="titulo-secao">
                Tipo de lançamento
            </div>

            <div id="campo_centro_custo">

                <div class="tipo-lancamento">

                    <div class="tipo-opcao">

                        <input
                            type="radio"
                            name="centro_custo"
                            id="centro_corte"
                            value="corte"
                            {{ old('centro_custo') === 'corte' ? 'checked' : '' }}
                        >

                        <label for="centro_corte">
                            <i class="bi bi-scissors me-1"></i>
                            Corte
                        </label>

                    </div>

                    <div class="tipo-opcao">

                        <input
                            type="radio"
                            name="centro_custo"
                            id="centro_barba"
                            value="barba"
                            {{ old('centro_custo') === 'barba' ? 'checked' : '' }}
                        >

                        <label for="centro_barba">
                            <i class="bi bi-person me-1"></i>
                            Barba
                        </label>

                    </div>

                    <div class="tipo-opcao">

                        <input
                            type="radio"
                            name="centro_custo"
                            id="centro_f1"
                            value="f1"
                            {{ old('centro_custo') === 'f1' ? 'checked' : '' }}
                        >

                        <label for="centro_f1">
                            F1
                        </label>

                    </div>

                    <div class="tipo-opcao">

                        <input
                            type="radio"
                            name="centro_custo"
                            id="centro_outros"
                            value="outros"
                            {{ old('centro_custo') === 'outros' ? 'checked' : '' }}
                        >

                        <label for="centro_outros">
                            <i class="bi bi-three-dots me-1"></i>
                            Outros
                        </label>

                    </div>

                </div>

            </div>

        </div>

        {{-- DESCRIÇÃO --}}
        <div class="cartao">

            <div class="titulo-secao">
                Informações do lançamento
            </div>

            <div class="mb-3">

                <label
                    for="descricao"
                    class="form-label"
                >
                    Descrição / Cliente
                </label>

                <input
                    type="text"
                    name="descricao"
                    id="descricao"
                    class="form-control"
                    maxlength="255"
                    value="{{ old('descricao') }}"
                    placeholder="Ex.: João, venda de produto..."
                >

            </div>

            {{-- VALOR --}}
            <div class="mb-3">

                <label
                    for="valor_total"
                    class="form-label"
                >
                    Valor total
                </label>

                <div class="input-group">

                    <span class="input-group-text">
                        R$
                    </span>

                    <input
                        type="number"
                        name="valor_total"
                        id="valor_total"
                        class="form-control"
                        min="0.01"
                        step="0.01"
                        inputmode="decimal"
                        value="{{ old('valor_total') }}"
                        placeholder="0,00"
                        required
                    >

                </div>

                <div
                    id="aviso_valor_produto"
                    class="form-text"
                >
                    O valor será calculado automaticamente conforme o produto
                    e a quantidade.
                </div>

            </div>

            {{-- DATA --}}
            <div class="mb-3">

                <label
                    for="data_vencimento"
                    class="form-label"
                >
                    Data
                </label>

                <input
                    type="date"
                    name="data_vencimento"
                    id="data_vencimento"
                    class="form-control"
                    value="{{ old('data_vencimento', now()->format('Y-m-d')) }}"
                    required
                >

            </div>

        </div>

        {{-- STATUS --}}
        <div class="cartao">

            <div class="titulo-secao">
                Status do lançamento
            </div>

            <div class="mb-3">

                <label
                    for="status"
                    class="form-label"
                >
                    Status
                </label>

                <select
                    name="status"
                    id="status"
                    class="form-select"
                    required
                >

                    <option
                        value="pago"
                        {{ old('status', 'pago') === 'pago' ? 'selected' : '' }}
                    >
                        Pago
                    </option>

                    <option
                        value="pendente"
                        {{ old('status') === 'pendente' ? 'selected' : '' }}
                    >
                        Pendente
                    </option>

                </select>

            </div>

            <div
                class="mb-0"
                id="campo_data_pagamento"
            >

                <label
                    for="data_pagamento"
                    class="form-label"
                >
                    Data do pagamento
                </label>

                <input
                    type="date"
                    name="data_pagamento"
                    id="data_pagamento"
                    class="form-control"
                    value="{{ old('data_pagamento', now()->format('Y-m-d')) }}"
                >

            </div>

        </div>

        {{-- PARCELAMENTO --}}
        <div class="cartao">

            <div class="titulo-secao">
                Parcelamento
            </div>

            <div class="row g-3">

                <div class="col-12 col-sm-6">

                    <label
                        for="parcelas"
                        class="form-label"
                    >
                        Quantidade de parcelas
                    </label>

                    <select
                        name="parcelas"
                        id="parcelas"
                        class="form-select"
                        required
                    >

                        @for($i = 1; $i <= 120; $i++)

                            <option
                                value="{{ $i }}"
                                {{ (int) old('parcelas', 1) === $i ? 'selected' : '' }}
                            >
                                {{ $i }} {{ $i === 1 ? 'parcela' : 'parcelas' }}
                            </option>

                        @endfor

                    </select>

                </div>

                <div class="col-12 col-sm-6">

                    <label
                        for="intervalo"
                        class="form-label"
                    >
                        Intervalo
                    </label>

                    <select
                        name="intervalo"
                        id="intervalo"
                        class="form-select"
                        required
                    >

                        <option
                            value="mensal"
                            {{ old('intervalo', 'mensal') === 'mensal' ? 'selected' : '' }}
                        >
                            Mensal
                        </option>

                        <option
                            value="30_dias"
                            {{ old('intervalo') === '30_dias' ? 'selected' : '' }}
                        >
                            A cada 30 dias
                        </option>

                        <option
                            value="quinzenal"
                            {{ old('intervalo') === 'quinzenal' ? 'selected' : '' }}
                        >
                            Quinzenal
                        </option>

                        <option
                            value="semanal"
                            {{ old('intervalo') === 'semanal' ? 'selected' : '' }}
                        >
                            Semanal
                        </option>

                        <option
                            value="diario"
                            {{ old('intervalo') === 'diario' ? 'selected' : '' }}
                        >
                            Diário
                        </option>

                    </select>

                </div>

            </div>

        </div>

        {{-- SALVAR --}}
        <div class="cartao">

            <button
                type="submit"
                class="btn btn-primary botao-salvar"
                id="botao_salvar"
            >
                <i class="bi bi-check-lg me-1"></i>
                Salvar lançamento
            </button>

        </div>

    </form>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        /*
        |--------------------------------------------------------------------------
        | ELEMENTOS
        |--------------------------------------------------------------------------
        */

        const tipoReceber = document.getElementById('tipo_receber');
        const tipoPagar = document.getElementById('tipo_pagar');

        const campoCentroCusto = document.getElementById('campo_centro_custo');
        const cartaoCentroCusto = document.getElementById('cartaoCentroCusto');

        const status = document.getElementById('status');
        const campoDataPagamento = document.getElementById('campo_data_pagamento');

        const buscaProduto = document.getElementById('busca_produto');
        const listaProdutos = document.getElementById('lista_produtos');

        const produtoSelecionado = document.getElementById('produto_selecionado');
        const produtoId = document.getElementById('produto_id');
        const quantidade = document.getElementById('quantidade');

        const quantidadeProduto = document.getElementById('quantidade_produto');

        const produtoImagemContainer =
            document.getElementById('produto_imagem_container');

        const produtoNomeSelecionado =
            document.getElementById('produto_nome_selecionado');

        const produtoPrecoVenda =
            document.getElementById('produto_preco_venda');

        const produtoPrecoCusto =
            document.getElementById('produto_preco_custo');

        const produtoGanho =
            document.getElementById('produto_ganho');

        const produtoEstoque =
            document.getElementById('produto_estoque');

        const produtoTotal =
            document.getElementById('produto_total');

        const removerProduto =
            document.getElementById('remover_produto');

        const diminuirQuantidade =
            document.getElementById('diminuir_quantidade');

        const aumentarQuantidade =
            document.getElementById('aumentar_quantidade');

        const valorTotal =
            document.getElementById('valor_total');

        const descricao =
            document.getElementById('descricao');

        const avisoVendaProduto =
            document.getElementById('aviso_venda_produto');

        const formLancamento =
            document.getElementById('formLancamento');

        /*
        |--------------------------------------------------------------------------
        | DADOS DO PRODUTO SELECIONADO
        |--------------------------------------------------------------------------
        */

        let produtoAtual = null;

        let temporizadorBusca = null;

        /*
        |--------------------------------------------------------------------------
        | FORMATAÇÃO DE VALORES
        |--------------------------------------------------------------------------
        */

        function formatarMoeda(valor) {

            const numero = Number(valor || 0);

            return numero.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });
        }

        /*
        |--------------------------------------------------------------------------
        | ATUALIZA STATUS
        |--------------------------------------------------------------------------
        */

        function atualizarCampoDataPagamento() {

            if (status.value === 'pago') {

                campoDataPagamento.style.display = 'block';

            } else {

                campoDataPagamento.style.display = 'none';

            }
        }

        status.addEventListener(
            'change',
            atualizarCampoDataPagamento
        );

        atualizarCampoDataPagamento();

        /*
        |--------------------------------------------------------------------------
        | MOSTRAR / OCULTAR CENTRO DE CUSTO
        |--------------------------------------------------------------------------
        */

        function atualizarTipoLancamento() {

            if (tipoReceber.checked) {

                cartaoCentroCusto.style.display = 'block';

            } else {

                cartaoCentroCusto.style.display = 'none';

            }

        }

        tipoReceber.addEventListener(
            'change',
            atualizarTipoLancamento
        );

        tipoPagar.addEventListener(
            'change',
            atualizarTipoLancamento
        );

        atualizarTipoLancamento();

        /*
        |--------------------------------------------------------------------------
        | DESABILITAR CENTRO DE CUSTO QUANDO HÁ PRODUTO
        |--------------------------------------------------------------------------
        */

        function atualizarCentroCustoProduto() {

            const radios =
                campoCentroCusto.querySelectorAll(
                    'input[name="centro_custo"]'
                );

            if (produtoAtual) {

                campoCentroCusto.classList.add(
                    'campo-centro-custo-desabilitado'
                );

                radios.forEach(function (radio) {
                    radio.disabled = true;
                });

                avisoVendaProduto.classList.add('visivel');

            } else {

                campoCentroCusto.classList.remove(
                    'campo-centro-custo-desabilitado'
                );

                radios.forEach(function (radio) {
                    radio.disabled = false;
                });

                avisoVendaProduto.classList.remove('visivel');

            }
        }

        /*
        |--------------------------------------------------------------------------
        | ATUALIZAR VALOR DO PRODUTO
        |--------------------------------------------------------------------------
        */

        function atualizarValorProduto() {

            if (!produtoAtual) {
                return;
            }

            let quantidadeInformada =
                parseInt(quantidadeProduto.value || 1, 10);

            if (isNaN(quantidadeInformada)) {
                quantidadeInformada = 1;
            }

            const estoque =
                parseInt(
                    produtoAtual.quantidade_estoque || 0,
                    10
                );

            if (quantidadeInformada < 1) {
                quantidadeInformada = 1;
            }

            if (quantidadeInformada > estoque) {
                quantidadeInformada = estoque;
            }

            if (estoque <= 0) {
                quantidadeInformada = 0;
            }

            quantidadeProduto.value =
                quantidadeInformada;

            quantidade.value =
                quantidadeInformada;

            const total =
                Number(produtoAtual.preco_venda) *
                quantidadeInformada;

            produtoTotal.textContent =
                formatarMoeda(total);

            valorTotal.value =
                total.toFixed(2);
        }

        /*
        |--------------------------------------------------------------------------
        | RENDERIZAR PRODUTO SELECIONADO
        |--------------------------------------------------------------------------
        */

        function renderizarProdutoSelecionado(produto) {

            produtoAtual = produto;

            produtoId.value =
                produto.id;

            produtoNomeSelecionado.textContent =
                produto.nome;

            produtoPrecoVenda.textContent =
                formatarMoeda(produto.preco_venda);

            produtoPrecoCusto.textContent =
                formatarMoeda(produto.preco_custo);

            produtoGanho.textContent =
                formatarMoeda(produto.valor_ganho);

            produtoEstoque.innerHTML =
                '<i class="bi bi-box-seam me-1"></i>' +
                'Estoque disponível: <strong>' +
                Number(produto.quantidade_estoque) +
                '</strong>';

            /*
            |--------------------------------------------------------------------------
            | IMAGEM
            |--------------------------------------------------------------------------
            */

            if (produto.imagem) {

                produtoImagemContainer.innerHTML =
                    '<img ' +
                    'src="' + produto.imagem + '" ' +
                    'alt="' + escaparHtml(produto.nome) + '" ' +
                    'class="produto-imagem">' ;

            } else {

                produtoImagemContainer.innerHTML =
                    '<div class="produto-sem-imagem">' +
                    '<i class="bi bi-box-seam"></i>' +
                    '</div>';

            }

            /*
            |--------------------------------------------------------------------------
            | QUANTIDADE
            |--------------------------------------------------------------------------
            */

            let quantidadeInicial =
                parseInt(quantidade.value || 1, 10);

            if (isNaN(quantidadeInicial)) {
                quantidadeInicial = 1;
            }

            if (quantidadeInicial > Number(produto.quantidade_estoque)) {
                quantidadeInicial =
                    Number(produto.quantidade_estoque);
            }

            if (quantidadeInicial < 1 &&
                Number(produto.quantidade_estoque) > 0
            ) {
                quantidadeInicial = 1;
            }

            quantidadeProduto.value =
                quantidadeInicial;

            quantidade.value =
                quantidadeInicial;

            /*
            |--------------------------------------------------------------------------
            | DESCRIÇÃO AUTOMÁTICA
            |--------------------------------------------------------------------------
            */

            if (!descricao.value.trim()) {

                descricao.value =
                    'Venda de ' + produto.nome;

            }

            /*
            |--------------------------------------------------------------------------
            | EXIBIR CARD
            |--------------------------------------------------------------------------
            */

            produtoSelecionado.classList.add('visivel');

            buscaProduto.value = '';

            listaProdutos.innerHTML = '';

            listaProdutos.classList.remove('visivel');

            atualizarCentroCustoProduto();

            atualizarValorProduto();

        }

        /*
        |--------------------------------------------------------------------------
        | ESCAPAR HTML
        |--------------------------------------------------------------------------
        */

        function escaparHtml(texto) {

            const div =
                document.createElement('div');

            div.textContent =
                texto ?? '';

            return div.innerHTML;
        }

        /*
        |--------------------------------------------------------------------------
        | RENDERIZAR LISTA DE PRODUTOS
        |--------------------------------------------------------------------------
        */

        function renderizarListaProdutos(produtos) {

            listaProdutos.innerHTML = '';

            if (!produtos || produtos.length === 0) {

                listaProdutos.innerHTML =
                    '<div class="mensagem-produtos">' +
                    '<i class="bi bi-search d-block fs-3 mb-2"></i>' +
                    'Nenhum produto encontrado.' +
                    '</div>';

                listaProdutos.classList.add('visivel');

                return;
            }

            produtos.forEach(function (produto) {

                const botao =
                    document.createElement('button');

                botao.type = 'button';

                botao.className =
                    'produto-item';

                let imagemHtml = '';

                if (produto.imagem) {

                    imagemHtml =
                        '<img ' +
                        'src="' + produto.imagem + '" ' +
                        'alt="' + escaparHtml(produto.nome) + '" ' +
                        'class="produto-item-imagem">';

                } else {

                    imagemHtml =
                        '<div class="produto-item-sem-imagem">' +
                        '<i class="bi bi-box-seam"></i>' +
                        '</div>';

                }

                const estoque =
                    Number(produto.quantidade_estoque || 0);

                const classeEstoque =
                    estoque <= 0
                        ? 'produto-estoque-baixo'
                        : '';

                botao.innerHTML =
                    imagemHtml +

                    '<div class="produto-item-info">' +

                        '<div class="produto-item-nome">' +
                            escaparHtml(produto.nome) +
                        '</div>' +

                        '<div class="produto-item-detalhes">' +
                            'Estoque: ' +
                            '<span class="' + classeEstoque + '">' +
                                estoque +
                            '</span>' +
                        '</div>' +

                        '<div class="produto-item-preco">' +
                            formatarMoeda(produto.preco_venda) +
                        '</div>' +

                    '</div>';

                botao.addEventListener(
                    'click',
                    function () {

                        if (estoque <= 0) {

                            alert(
                                'Este produto está sem estoque.'
                            );

                            return;
                        }

                        renderizarProdutoSelecionado(
                            produto
                        );

                    }
                );

                listaProdutos.appendChild(botao);

            });

            listaProdutos.classList.add('visivel');
        }

        /*
        |--------------------------------------------------------------------------
        | BUSCAR PRODUTOS
        |--------------------------------------------------------------------------
        */

        async function buscarProdutos(termo) {

            if (!termo || termo.trim().length < 2) {

                listaProdutos.innerHTML = '';

                listaProdutos.classList.remove('visivel');

                return;
            }

            listaProdutos.innerHTML =
                '<div class="carregando-produtos">' +
                '<div class="spinner-border spinner-border-sm text-primary me-2"></div>' +
                'Buscando produtos...' +
                '</div>';

            listaProdutos.classList.add('visivel');

            try {

                const resposta =
                    await fetch(
                        '{{ route('produtos.buscar') }}?busca=' +
                        encodeURIComponent(termo),
                        {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        }
                    );

                if (!resposta.ok) {
                    throw new Error(
                        'Erro ao buscar produtos.'
                    );
                }

                const produtos =
                    await resposta.json();

                renderizarListaProdutos(produtos);

            } catch (erro) {

                console.error(erro);

                listaProdutos.innerHTML =
                    '<div class="mensagem-produtos text-danger">' +
                    '<i class="bi bi-exclamation-triangle d-block fs-3 mb-2"></i>' +
                    'Não foi possível buscar os produtos.' +
                    '</div>';

                listaProdutos.classList.add('visivel');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | DIGITAÇÃO DA BUSCA
        |--------------------------------------------------------------------------
        */

        buscaProduto.addEventListener(
            'input',
            function () {

                clearTimeout(
                    temporizadorBusca
                );

                const termo =
                    this.value.trim();

                temporizadorBusca =
                    setTimeout(
                        function () {
                            buscarProdutos(termo);
                        },
                        250
                    );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | FECHAR LISTA AO CLICAR FORA
        |--------------------------------------------------------------------------
        */

        document.addEventListener(
            'click',
            function (evento) {

                const dentroDoCampo =
                    buscaProduto.contains(evento.target);

                const dentroDaLista =
                    listaProdutos.contains(evento.target);

                if (!dentroDoCampo && !dentroDaLista) {

                    listaProdutos.classList.remove(
                        'visivel'
                    );
                }
            }
        );

        /*
        |--------------------------------------------------------------------------
        | AUMENTAR QUANTIDADE
        |--------------------------------------------------------------------------
        */

        aumentarQuantidade.addEventListener(
            'click',
            function () {

                if (!produtoAtual) {
                    return;
                }

                const estoque =
                    Number(
                        produtoAtual.quantidade_estoque
                    );

                let valor =
                    parseInt(
                        quantidadeProduto.value || 1,
                        10
                    );

                if (isNaN(valor)) {
                    valor = 1;
                }

                if (valor < estoque) {

                    quantidadeProduto.value =
                        valor + 1;

                    atualizarValorProduto();
                }
            }
        );

        /*
        |--------------------------------------------------------------------------
        | DIMINUIR QUANTIDADE
        |--------------------------------------------------------------------------
        */

        diminuirQuantidade.addEventListener(
            'click',
            function () {

                if (!produtoAtual) {
                    return;
                }

                let valor =
                    parseInt(
                        quantidadeProduto.value || 1,
                        10
                    );

                if (isNaN(valor)) {
                    valor = 1;
                }

                if (valor > 1) {

                    quantidadeProduto.value =
                        valor - 1;

                    atualizarValorProduto();
                }
            }
        );

        /*
        |--------------------------------------------------------------------------
        | ALTERAÇÃO MANUAL DA QUANTIDADE
        |--------------------------------------------------------------------------
        */

        quantidadeProduto.addEventListener(
            'input',
            function () {

                if (!produtoAtual) {
                    return;
                }

                atualizarValorProduto();

            }
        );

        /*
        |--------------------------------------------------------------------------
        | REMOVER PRODUTO
        |--------------------------------------------------------------------------
        */

        removerProduto.addEventListener(
            'click',
            function () {

                produtoAtual = null;

                produtoId.value = '';

                quantidade.value = 1;

                quantidadeProduto.value = 1;

                produtoSelecionado.classList.remove(
                    'visivel'
                );

                produtoImagemContainer.innerHTML =
                    '<div class="produto-sem-imagem">' +
                    '<i class="bi bi-box-seam"></i>' +
                    '</div>';

                produtoNomeSelecionado.textContent = '';

                produtoPrecoVenda.textContent = '';

                produtoPrecoCusto.textContent = '';

                produtoGanho.textContent = '';

                produtoEstoque.textContent = '';

                produtoTotal.textContent =
                    'R$ 0,00';

                valorTotal.value = '';

                avisoVendaProduto.classList.remove(
                    'visivel'
                );

                atualizarCentroCustoProduto();

            }
        );

        /*
        |--------------------------------------------------------------------------
        | SUBMIT
        |--------------------------------------------------------------------------
        */

        formLancamento.addEventListener(
            'submit',
            function (evento) {

                if (produtoAtual) {

                    const estoque =
                        Number(
                            produtoAtual.quantidade_estoque
                        );

                    const quantidadeInformada =
                        Number(
                            quantidadeProduto.value
                        );

                    if (
                        quantidadeInformada < 1 ||
                        quantidadeInformada > estoque
                    ) {

                        evento.preventDefault();

                        alert(
                            'A quantidade informada não pode ser maior que o estoque disponível.'
                        );

                        quantidadeProduto.focus();

                        return;
                    }

                    quantidade.value =
                        quantidadeInformada;

                    /*
                    |--------------------------------------------------------------------------
                    | O BACKEND CALCULA O VALOR CORRETO.
                    | Aqui apenas garantimos que a tela esteja sincronizada.
                    |--------------------------------------------------------------------------
                    */

                    valorTotal.value =
                        (
                            Number(produtoAtual.preco_venda) *
                            quantidadeInformada
                        ).toFixed(2);
                }

                /*
                |--------------------------------------------------------------------------
                | EVITA DUPLO CLIQUE
                |--------------------------------------------------------------------------
                */

                const botaoSalvar =
                    document.getElementById(
                        'botao_salvar'
                    );

                if (botaoSalvar) {

                    botaoSalvar.disabled = true;

                    botaoSalvar.innerHTML =
                        '<span ' +
                        'class="spinner-border spinner-border-sm me-2">' +
                        '</span>' +
                        'Salvando...';
                }

            }
        );

        /*
        |--------------------------------------------------------------------------
        | RECUPERAR PRODUTO APÓS ERRO DE VALIDAÇÃO
        |--------------------------------------------------------------------------
        |
        | Se o Laravel retornar com produto_id antigo, tentamos carregá-lo
        | através da busca pelo ID usando o endpoint existente.
        |
        */

        const produtoIdInicial =
            produtoId.value;

        if (produtoIdInicial) {

            fetch(
                '{{ route('produtos.buscar') }}?id=' +
                encodeURIComponent(produtoIdInicial),
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            )
            .then(function (resposta) {

                if (!resposta.ok) {
                    throw new Error(
                        'Não foi possível recuperar o produto.'
                    );
                }

                return resposta.json();

            })
            .then(function (produtos) {

                if (
                    Array.isArray(produtos) &&
                    produtos.length > 0
                ) {

                    renderizarProdutoSelecionado(
                        produtos[0]
                    );
                }

            })
            .catch(function (erro) {

                console.error(
                    'Produto anterior não pôde ser recuperado:',
                    erro
                );

            });
        }

    });
</script>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>
</html>
