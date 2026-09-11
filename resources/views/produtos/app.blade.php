<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('titulo', 'Gestão')
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f6f8;
            color: #212529;
            font-family:
                -apple-system,
                BlinkMacSystemFont,
                "Segoe UI",
                Roboto,
                Arial,
                sans-serif;
        }

        /*
        |--------------------------------------------------------------------------
        | Barra superior
        |--------------------------------------------------------------------------
        */

        .barra-superior {
            height: 60px;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 20px;

            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nome-sistema {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
        }

        /*
        |--------------------------------------------------------------------------
        | Conteúdo
        |--------------------------------------------------------------------------
        */

        .conteudo-principal {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;

            padding: 24px;
        }

        /*
        |--------------------------------------------------------------------------
        | Cards
        |--------------------------------------------------------------------------
        */

        .card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        /*
        |--------------------------------------------------------------------------
        | Botões
        |--------------------------------------------------------------------------
        */

        .btn {
            border-radius: 8px;
        }

        /*
        |--------------------------------------------------------------------------
        | Navegação inferior mobile
        |--------------------------------------------------------------------------
        */

        .navegacao-mobile {
            display: none;
        }

        .item-navegacao {
            flex: 1;

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            gap: 3px;

            text-decoration: none;

            color: #6b7280;

            font-size: 11px;
            font-weight: 500;
        }

        .item-navegacao .icone {
            font-size: 21px;
            line-height: 1;
        }

        .item-navegacao.ativo {
            color: #0d6efd;
        }

        /*
        |--------------------------------------------------------------------------
        | Mobile
        |--------------------------------------------------------------------------
        */

        @media (max-width: 767px) {

            body {
                padding-bottom: 70px;
            }

            .barra-superior {
                height: 56px;
                padding: 0 16px;
            }

            .nome-sistema {
                font-size: 17px;
            }

            .conteudo-principal {
                padding: 16px;
            }

            /*
            | Navegação inferior
            */

            .navegacao-mobile {
                position: fixed;

                left: 0;
                right: 0;
                bottom: 0;

                height: 64px;

                background: #ffffff;

                border-top: 1px solid #e5e7eb;

                display: flex;

                z-index: 2000;

                padding-bottom:
                    env(safe-area-inset-bottom);
            }

            /*
            | Cards ocupam toda a largura
            */

            .card {
                border-radius: 10px;
            }

            /*
            | Títulos
            */

            h1 {
                font-size: 24px;
            }

            h2 {
                font-size: 21px;
            }

            h3 {
                font-size: 19px;
            }

            /*
            | Botões maiores para toque
            */

            .btn {
                min-height: 42px;
            }

            /*
            | Inputs mais confortáveis no celular
            */

            .form-control,
            .form-select {
                min-height: 44px;
            }

            /*
            | Evita tabela estourar a tela
            */

            .table-responsive {
                border-radius: 10px;
            }

        }

    </style>

    @stack('estilos')

</head>

<body>

    {{-- BARRA SUPERIOR --}}

    <header class="barra-superior">

        <div class="nome-sistema">
            Gestão
        </div>

        <div>

            @yield('acao_topo')

        </div>

    </header>


    {{-- CONTEÚDO --}}

    <main class="conteudo-principal">

        @if(session('sucesso'))

            <div class="alert alert-success alert-dismissible fade show">

                {{ session('sucesso') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        @endif


        @if(session('erro'))

            <div class="alert alert-danger alert-dismissible fade show">

                {{ session('erro') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        @endif


        @yield('content')

    </main>


    {{-- NAVEGAÇÃO MOBILE --}}

    <nav class="navegacao-mobile">

        <a
            href="{{ url('/') }}"
            class="item-navegacao"
        >

            <span class="icone">
                🏠
            </span>

            <span>
                Início
            </span>

        </a>


        <a
            href="{{ route('produtos.listar') }}"
            class="item-navegacao"
        >

            <span class="icone">
                📦
            </span>

            <span>
                Produtos
            </span>

        </a>


        <a
            href="#"
            class="item-navegacao"
        >

            <span class="icone">
                💰
            </span>

            <span>
                Vendas
            </span>

        </a>


        <a
            href="#"
            class="item-navegacao"
        >

            <span class="icone">
                📊
            </span>

            <span>
                Relatórios
            </span>

        </a>

    </nav>


    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    ></script>

    @stack('scripts')

</body>

</html>