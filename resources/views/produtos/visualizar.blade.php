<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $produto->nome }} | Produtos</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --fundo: #f5f7fb;
            --branco: #fff;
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
            gap: 12px;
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

        .botao-voltar {
            width: 38px;
            height: 38px;
            border: 1px solid var(--borda);
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--texto);
            background: var(--branco);
            font-size: 17px;
        }

        .conteudo {
            width: 100%;
            max-width: 900px;
            margin: auto;
            padding: 20px 16px 30px;
        }

        .caminho {
            color: var(--texto-secundario);
            font-size: 11px;
            margin-bottom: 15px;
        }

        .caminho a {
            color: var(--primaria);
            font-weight: 700;
        }

        .produto-grid {
            display: grid;
            gap: 15px;
        }

        .card {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 20px;
            box-shadow: var(--sombra);
            overflow: hidden;
        }

        .imagem-area {
            padding: 14px;
        }

        .imagem-produto {
            width: 100%;
            height: 290px;
            border-radius: 16px;
            background: #f7f8fa;
            object-fit: contain;
            display: block;
        }

        .sem-imagem {
            width: 100%;
            height: 290px;
            border-radius: 16px;
            background: #f7f8fa;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            color: #9ca3af;
        }

        .sem-imagem i {
            font-size: 58px;
            margin-bottom: 8px;
        }

        .sem-imagem span {
            font-size: 11px;
        }

        .informacoes {
            padding: 20px;
        }

        .titulo-produto {
            font-size: 23px;
            line-height: 1.2;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .subtitulo {
            color: var(--texto-secundario);
            font-size: 11px;
            margin-top: 5px;
        }

        .separador {
            height: 1px;
            background: var(--borda);
            margin: 18px 0;
        }

        .preco-label {
            color: var(--texto-secundario);
            font-size: 11px;
            font-weight: 600;
        }

        .preco-venda {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -1px;
            margin-top: 3px;
        }

        .metricas {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
            margin-top: 18px;
        }

        .metrica {
            background: #f8f9fc;
            border: 1px solid var(--borda);
            border-radius: 14px;
            padding: 13px;
            min-width: 0;
        }

        .metrica-label {
            color: var(--texto-secundario);
            font-size: 9px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .metrica-valor {
            font-size: 14px;
            font-weight: 800;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .metrica-valor.verde {
            color: var(--verde);
        }

        .status {
            margin-top: 15px;
            border-radius: 14px;
            padding: 13px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 11px;
            font-weight: 700;
        }

        .status i {
            font-size: 17px;
        }

        .status.disponivel {
            color: var(--verde);
            background: var(--verde-clara);
            border: 1px solid #bbf7d0;
        }

        .status.baixo {
            color: var(--laranja);
            background: var(--laranja-clara);
            border: 1px solid #fed7aa;
        }

        .status.sem-estoque {
            color: var(--vermelho);
            background: var(--vermelho-clara);
            border: 1px solid #fecaca;
        }

        .acoes {
            margin-top: 16px;
            display: grid;
            gap: 9px;
        }

        .botao {
            min-height: 48px;
            border-radius: 13px;
            border: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .botao-principal {
            background: var(--primaria);
            color: white;
            box-shadow: 0 7px 18px rgba(79, 70, 229, .2);
        }

        .botao-secundario {
            background: var(--primaria-clara);
            color: var(--primaria);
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

        @media (min-width: 700px) {
            body {
                padding-bottom: 30px;
            }

            .conteudo {
                padding: 28px 25px 40px;
            }

            .produto-grid {
                grid-template-columns: minmax(300px, .9fr) minmax(400px, 1.1fr);
                align-items: start;
            }

            .imagem-produto,
            .sem-imagem {
                height: 390px;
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

            <a href="{{ route('produtos.listar') }}" class="botao-voltar">
                <i class="bi bi-arrow-left"></i>
            </a>

            <div class="marca-icone">
                <i class="bi bi-box-seam"></i>
            </div>

            <div class="marca-texto">
                <strong>Produtos</strong>
                <span>Detalhes do produto</span>
            </div>

        </div>

    </div>
</header>

<main class="conteudo">

    <div class="caminho">
        <a href="{{ route('produtos.listar') }}">
            Produtos
        </a>

        <span> / {{ $produto->nome }}</span>
    </div>

    <div class="produto-grid">

        {{-- IMAGEM --}}
        <div class="card">
            <div class="imagem-area">

                @if($produto->imagem)

                    <img
                        src="{{ asset('storage/' . $produto->imagem) }}"
                        alt="{{ $produto->nome }}"
                        class="imagem-produto"
                    >

                @else

                    <div class="sem-imagem">
                        <i class="bi bi-box-seam"></i>
                        <span>Produto sem imagem</span>
                    </div>

                @endif

            </div>
        </div>

        {{-- INFORMAÇÕES --}}
        <div class="card">

            <div class="informacoes">

                <h1 class="titulo-produto">
                    {{ $produto->nome }}
                </h1>

                <p class="subtitulo">
                    Informações e controle do produto
                </p>

                <div class="separador"></div>

                {{-- PREÇO --}}
                <div>
                    <div class="preco-label">
                        Preço de venda
                    </div>

                    <div class="preco-venda">
                        R$ {{ number_format($produto->preco_venda, 2, ',', '.') }}
                    </div>
                </div>

                {{-- MÉTRICAS --}}
                <div class="metricas">

                    <div class="metrica">
                        <div class="metrica-label">
                            Preço de custo
                        </div>

                        <div class="metrica-valor">
                            R$ {{ number_format($produto->preco_custo, 2, ',', '.') }}
                        </div>
                    </div>

                    <div class="metrica">
                        <div class="metrica-label">
                            Valor ganho
                        </div>

                        <div class="metrica-valor verde">
                            R$ {{ number_format($produto->valor_ganho, 2, ',', '.') }}
                        </div>
                    </div>

                    <div class="metrica">
                        <div class="metrica-label">
                            Margem
                        </div>

                        <div class="metrica-valor">
                            {{ number_format($produto->percentual_ganho, 2, ',', '.') }}%
                        </div>
                    </div>

                    <div class="metrica">
                        <div class="metrica-label">
                            Estoque
                        </div>

                        <div class="metrica-valor">
                            {{ number_format($produto->quantidade_estoque, 0, ',', '.') }}
                            un.
                        </div>
                    </div>

                </div>

                {{-- STATUS --}}
                @if($produto->quantidade_estoque <= 0)

                    <div class="status sem-estoque">
                        <i class="bi bi-x-circle-fill"></i>

                        <span>
                            Produto sem estoque.
                        </span>
                    </div>

                @elseif($produto->estoque_baixo)

                    <div class="status baixo">
                        <i class="bi bi-exclamation-triangle-fill"></i>

                        <span>
                            Atenção: estoque baixo.
                        </span>
                    </div>

                @else

                    <div class="status disponivel">
                        <i class="bi bi-check-circle-fill"></i>

                        <span>
                            Produto disponível em estoque.
                        </span>
                    </div>

                @endif

                {{-- AÇÕES --}}
                <div class="acoes">

                    <a
                        href="{{ route('produtos.editar', $produto) }}"
                        class="botao botao-principal"
                    >
                        <i class="bi bi-pencil-square"></i>
                        Editar produto / controlar estoque
                    </a>

                    <a
                        href="{{ route('produtos.listar') }}"
                        class="botao botao-secundario"
                    >
                        <i class="bi bi-box-seam"></i>
                        Voltar para produtos
                    </a>

                </div>

            </div>

        </div>

    </div>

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
