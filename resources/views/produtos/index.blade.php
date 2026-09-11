<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Produtos | Gestão Financeira</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --fundo: #f5f7fb;
            --branco: #ffffff;
            --texto: #172033;
            --texto-secundario: #6b7280;
            --borda: #e8ebf1;
            --primaria: #4f46e5;
            --primaria-clara: #eef2ff;
            --verde: #16a34a;
            --verde-clara: #ecfdf3;
            --vermelho: #dc2626;
            --vermelho-clara: #fef2f2;
            --laranja: #ea580c;
            --laranja-clara: #fff7ed;
            --sombra: 0 8px 30px rgba(15, 23, 42, .06);
        }

        body {
            background: var(--fundo);
            color: var(--texto);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            padding-bottom: 90px;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .topo {
            background: var(--branco);
            border-bottom: 1px solid var(--borda);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topo-conteudo {
            max-width: 1180px;
            min-height: 70px;
            margin: auto;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .marca {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .marca-icone {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            background: var(--primaria);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 7px 18px rgba(79, 70, 229, .25);
        }

        .marca-texto strong {
            display: block;
            font-size: 15px;
            font-weight: 800;
        }

        .marca-texto span {
            display: block;
            color: var(--texto-secundario);
            font-size: 10px;
            margin-top: 2px;
        }

        .botao-topo {
            min-height: 39px;
            padding: 0 13px;
            border-radius: 11px;
            background: var(--primaria);
            color: white;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            box-shadow: 0 5px 14px rgba(79, 70, 229, .18);
        }

        .conteudo {
            width: 100%;
            max-width: 1180px;
            margin: auto;
            padding: 20px 16px 30px;
        }

        .cabecalho {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 15px;
            margin-bottom: 18px;
        }

        .cabecalho h1 {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .cabecalho p {
            color: var(--texto-secundario);
            font-size: 11px;
            margin-top: 5px;
        }

        .botao-novo {
            min-height: 43px;
            padding: 0 14px;
            border-radius: 12px;
            background: var(--primaria);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 11px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .mensagem {
            padding: 12px 14px;
            border-radius: 13px;
            background: var(--verde-clara);
            border: 1px solid #bbf7d0;
            color: var(--verde);
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .grade-produtos {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .produto-card {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(15, 23, 42, .04);
        }

        .produto-conteudo {
            padding: 14px;
        }

        .produto-cabecalho {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .produto-imagem {
            width: 82px;
            height: 82px;
            border-radius: 13px;
            flex-shrink: 0;
            object-fit: cover;
            background: #f7f8fa;
        }

        .sem-imagem {
            width: 82px;
            height: 82px;
            border-radius: 13px;
            flex-shrink: 0;
            background: #f7f8fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
            font-size: 30px;
        }

        .produto-info {
            min-width: 0;
            flex: 1;
        }

        .produto-nome {
            font-size: 14px;
            font-weight: 800;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .produto-legenda {
            color: var(--texto-secundario);
            font-size: 9px;
            margin-top: 4px;
        }

        .produto-preco {
            font-size: 18px;
            font-weight: 800;
            margin-top: 4px;
        }

        .separador {
            height: 1px;
            background: var(--borda);
            margin: 13px 0;
        }

        .valores {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
            margin-bottom: 13px;
        }

        .valor-box {
            background: #f8f9fc;
            border: 1px solid var(--borda);
            border-radius: 11px;
            padding: 10px;
        }

        .valor-label {
            color: var(--texto-secundario);
            font-size: 9px;
        }

        .valor {
            display: block;
            font-size: 12px;
            font-weight: 800;
            margin-top: 4px;
        }

        .valor.ganho {
            color: var(--verde);
        }

        .estoque-linha {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 13px;
        }

        .estoque-label {
            color: var(--texto-secundario);
            font-size: 9px;
        }

        .estoque-quantidade {
            display: block;
            font-size: 18px;
            font-weight: 800;
            margin-top: 2px;
        }

        .badge {
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
        }

        .badge-verde {
            color: var(--verde);
            background: var(--verde-clara);
        }

        .badge-laranja {
            color: var(--laranja);
            background: var(--laranja-clara);
        }

        .badge-vermelho {
            color: var(--vermelho);
            background: var(--vermelho-clara);
        }

        .botoes {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .botao {
            min-height: 42px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 700;
        }

        .botao-visualizar {
            color: var(--primaria);
            background: var(--primaria-clara);
        }

        .botao-editar {
            color: var(--texto);
            background: #f3f4f6;
        }

        .vazio {
            background: var(--branco);
            border: 1px dashed var(--borda);
            border-radius: 18px;
            padding: 45px 20px;
            text-align: center;
        }

        .vazio-icone {
            width: 70px;
            height: 70px;
            margin: auto;
            border-radius: 20px;
            background: var(--primaria-clara);
            color: var(--primaria);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        .vazio h2 {
            font-size: 17px;
            font-weight: 800;
            margin-top: 14px;
        }

        .vazio p {
            color: var(--texto-secundario);
            font-size: 11px;
            margin-top: 5px;
        }

        .vazio-botao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 43px;
            padding: 0 16px;
            margin-top: 16px;
            border-radius: 12px;
            background: var(--primaria);
            color: white;
            font-size: 11px;
            font-weight: 700;
        }

        .paginacao {
            margin-top: 20px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .paginacao nav {
            display: flex;
            justify-content: center;
        }

        .paginacao svg {
            width: 18px;
            height: 18px;
        }

        .paginacao nav > div:first-child {
            display: none;
        }

        .paginacao nav > div:last-child {
            display: flex;
            justify-content: center;
            gap: 4px;
        }

        .menu-inferior {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 74px;
            background: rgba(255,255,255,.97);
            backdrop-filter: blur(14px);
            border-top: 1px solid var(--borda);
            z-index: 200;
            display: flex;
            justify-content: center;
        }

        .menu-conteudo {
            width: 100%;
            max-width: 600px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            align-items: center;
            padding: 7px 10px;
        }

        .menu-item {
            height: 58px;
            border-radius: 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            color: #8a91a0;
            font-size: 9px;
            font-weight: 700;
        }

        .menu-item i {
            font-size: 19px;
        }

        .menu-item.ativo {
            color: var(--primaria);
            background: var(--primaria-clara);
        }

        .menu-item.novo {
            color: white;
            background: var(--primaria);
            width: 54px;
            height: 54px;
            border-radius: 50%;
            margin: auto;
            box-shadow: 0 8px 20px rgba(79,70,229,.3);
            font-size: 0;
        }

        .menu-item.novo i {
            font-size: 22px;
        }

        @media (min-width: 600px) {
            .grade-produtos {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 900px) {
            body {
                padding-bottom: 30px;
            }

            .conteudo {
                padding: 28px 25px 40px;
            }

            .grade-produtos {
                grid-template-columns: repeat(3, 1fr);
            }

            .menu-inferior {
                position: static;
                height: auto;
                background: transparent;
                border-top: 0;
                backdrop-filter: none;
                margin-top: 10px;
            }

            .menu-conteudo {
                border: 1px solid var(--borda);
                background: var(--branco);
                border-radius: 18px;
                box-shadow: var(--sombra);
                padding: 8px;
            }
        }
    </style>
</head>

<body>

<header class="topo">
    <div class="topo-conteudo">

        <div class="marca">
            <div class="marca-icone">
                <i class="bi bi-box-seam"></i>
            </div>

            <div class="marca-texto">
                <strong>Produtos</strong>
                <span>Estoque e vendas</span>
            </div>
        </div>

        <a
            href="{{ route('produtos.criar') }}"
            class="botao-topo"
        >
            <i class="bi bi-plus-lg"></i>
            Produto
        </a>

    </div>
</header>

<main class="conteudo">

    <div class="cabecalho">

        <div>
            <h1>Produtos</h1>

            <p>
                {{ $produtos->total() }} produto(s) cadastrado(s)
            </p>
        </div>

        <a
            href="{{ route('produtos.criar') }}"
            class="botao-novo"
        >
            <i class="bi bi-plus-lg"></i>
            Novo produto
        </a>

    </div>

    @if(session('sucesso'))

        <div class="mensagem">
            <i class="bi bi-check-circle"></i>
            {{ session('sucesso') }}
        </div>

    @endif

    @if($produtos->count())

        <div class="grade-produtos">

            @foreach($produtos as $produto)

                <article class="produto-card">

                    <div class="produto-conteudo">

                        <div class="produto-cabecalho">

                            {{-- IMAGEM --}}

                            @if($produto->imagem)

                                <img
                                    src="{{ asset('storage/' . $produto->imagem) }}"
                                    alt="{{ $produto->nome }}"
                                    class="produto-imagem"
                                >

                            @else

                                <div class="sem-imagem">
                                    <i class="bi bi-box-seam"></i>
                                </div>

                            @endif

                            {{-- INFORMAÇÕES --}}

                            <div class="produto-info">

                                <div
                                    class="produto-nome"
                                    title="{{ $produto->nome }}"
                                >
                                    {{ $produto->nome }}
                                </div>

                                <div class="produto-legenda">
                                    Preço de venda
                                </div>

                                <div class="produto-preco">
                                    R$ {{ number_format($produto->preco_venda, 2, ',', '.') }}
                                </div>

                            </div>

                        </div>

                        <div class="separador"></div>

                        {{-- CUSTO / GANHO --}}

                        <div class="valores">

                            <div class="valor-box">

                                <div class="valor-label">
                                    Preço de custo
                                </div>

                                <span class="valor">
                                    R$ {{ number_format($produto->preco_custo, 2, ',', '.') }}
                                </span>

                            </div>

                            <div class="valor-box">

                                <div class="valor-label">
                                    Ganho por unidade
                                </div>

                                <span class="valor ganho">
                                    R$ {{ number_format($produto->valor_ganho, 2, ',', '.') }}
                                </span>

                            </div>

                        </div>

                        {{-- ESTOQUE --}}

                        <div class="estoque-linha">

                            <div>
                                <div class="estoque-label">
                                    Estoque atual
                                </div>

                                <strong class="estoque-quantidade">
                                    {{ number_format($produto->quantidade_estoque, 0, ',', '.') }}
                                    <span style="font-size:10px;font-weight:600;color:#6b7280;">
                                        un.
                                    </span>
                                </strong>
                            </div>

                            <div>

                                @if($produto->quantidade_estoque <= 0)

                                    <span class="badge badge-vermelho">
                                        <i class="bi bi-x-circle"></i>
                                        Sem estoque
                                    </span>

                                @elseif($produto->estoque_baixo)

                                    <span class="badge badge-laranja">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        Estoque baixo
                                    </span>

                                @else

                                    <span class="badge badge-verde">
                                        <i class="bi bi-check-circle"></i>
                                        Em estoque
                                    </span>

                                @endif

                            </div>

                        </div>

                        {{-- BOTÕES --}}

                        <div class="botoes">

                            <a
                                href="{{ route('produtos.visualizar', $produto) }}"
                                class="botao botao-visualizar"
                            >
                                <i class="bi bi-eye"></i>
                                Ver produto
                            </a>

                            <a
                                href="{{ route('produtos.editar', $produto) }}"
                                class="botao botao-editar"
                            >
                                <i class="bi bi-pencil"></i>
                                Editar / Estoque
                            </a>

                        </div>

                    </div>

                </article>

            @endforeach

        </div>

        {{-- PAGINAÇÃO --}}

        @if($produtos->hasPages())

            <div class="paginacao">
                {{ $produtos->links() }}
            </div>

        @endif

    @else

        <div class="vazio">

            <div class="vazio-icone">
                <i class="bi bi-box-seam"></i>
            </div>

            <h2>Nenhum produto cadastrado</h2>

            <p>
                Comece cadastrando seu primeiro produto.
            </p>

            <a
                href="{{ route('produtos.criar') }}"
                class="vazio-botao"
            >
                <i class="bi bi-plus-lg"></i>
                Cadastrar produto
            </a>

        </div>

    @endif

</main>

<nav class="menu-inferior">

    <div class="menu-conteudo">

        <a
            href="{{ route('dashboard') }}"
            class="menu-item"
        >
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <a
            href="{{ route('contas.create') }}"
            class="menu-item novo"
        >
            <i class="bi bi-plus-lg"></i>
        </a>

        <a
            href="{{ route('produtos.listar') }}"
            class="menu-item ativo"
        >
            <i class="bi bi-box-seam-fill"></i>
            <span>Produtos</span>
        </a>

    </div>

</nav>

</body>
</html>
