<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Nova dívida | Gestão Financeira</title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
        }

        :root{
            --fundo:#f5f7fb;
            --branco:#fff;
            --texto:#172033;
            --texto-secundario:#6b7280;
            --borda:#e8ebf1;
            --primaria:#4f46e5;
            --primaria-clara:#eef2ff;
            --verde:#16a34a;
            --verde-clara:#ecfdf3;
            --vermelho:#dc2626;
            --vermelho-clara:#fef2f2;
            --roxo:#7c3aed;
            --roxo-claro:#f5f3ff;
        }

        body{
            background:var(--fundo);
            color:var(--texto);
            font-family:'Inter',sans-serif;
            min-height:100vh;
        }

        a{
            color:inherit;
            text-decoration:none;
        }

        .topo{
            background:var(--branco);
            border-bottom:1px solid var(--borda);
        }

        .topo-conteudo{
            width:100%;
            max-width:1180px;
            min-height:70px;
            margin:auto;
            padding:12px 18px;
            display:flex;
            align-items:center;
            justify-content:space-between;
        }

        .marca{
            display:flex;
            align-items:center;
            gap:12px;
        }

        .marca-icone{
            width:42px;
            height:42px;
            border-radius:13px;
            background:var(--primaria);
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:20px;
        }

        .marca-texto strong{
            display:block;
            font-size:15px;
            font-weight:800;
        }

        .marca-texto span{
            display:block;
            color:var(--texto-secundario);
            font-size:11px;
            margin-top:2px;
        }

        .conteudo{
            width:100%;
            max-width:700px;
            margin:auto;
            padding:25px 16px 40px;
        }

        .cabecalho{
            margin-bottom:20px;
        }

        .cabecalho-topo{
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:10px;
        }

        .voltar{
            width:38px;
            height:38px;
            border-radius:11px;
            background:var(--branco);
            border:1px solid var(--borda);
            display:flex;
            align-items:center;
            justify-content:center;
            color:var(--texto);
            transition:.2s;
        }

        .voltar:hover{
            border-color:var(--primaria);
            color:var(--primaria);
        }

        .cabecalho h1{
            font-size:23px;
            font-weight:800;
            letter-spacing:-.5px;
        }

        .cabecalho p{
            color:var(--texto-secundario);
            font-size:13px;
            line-height:1.5;
        }

        .card{
            background:var(--branco);
            border:1px solid var(--borda);
            border-radius:20px;
            padding:20px;
            box-shadow:0 5px 20px rgba(15,23,42,.04);
        }

        .erros{
            margin-bottom:16px;
            padding:13px;
            border-radius:12px;
            background:var(--vermelho-claro);
            border:1px solid #fecaca;
            color:var(--vermelho);
            font-size:11px;
        }

        .erros strong{
            display:block;
            margin-bottom:5px;
        }

        .erros ul{
            padding-left:17px;
        }

        .campo{
            margin-bottom:17px;
        }

        .campo:last-of-type{
            margin-bottom:0;
        }

        .campo label{
            display:block;
            font-size:11px;
            font-weight:700;
            margin-bottom:7px;
        }

        .campo input,
        .campo textarea{
            width:100%;
            border:1px solid var(--borda);
            border-radius:11px;
            background:#fff;
            color:var(--texto);
            font-family:inherit;
            font-size:13px;
            padding:11px 12px;
            outline:none;
            transition:.2s;
        }

        .campo input:focus,
        .campo textarea:focus{
            border-color:var(--primaria);
            box-shadow:0 0 0 3px rgba(79,70,229,.08);
        }

        .campo textarea{
            min-height:90px;
            resize:vertical;
        }

        .campo-valor{
            position:relative;
        }

        .campo-valor span{
            position:absolute;
            left:12px;
            top:50%;
            transform:translateY(-50%);
            font-size:12px;
            font-weight:700;
            color:var(--texto-secundario);
            pointer-events:none;
        }

        .campo-valor input{
            padding-left:38px;
        }

        .linha{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:12px;
        }

        .informacao{
            margin-top:20px;
            padding:13px;
            border-radius:12px;
            background:var(--roxo-claro);
            color:var(--roxo);
            font-size:10px;
            line-height:1.5;
        }

        .informacao i{
            margin-right:5px;
        }

        .informacao strong{
            font-weight:800;
        }

        .acoes{
            display:flex;
            justify-content:flex-end;
            gap:10px;
            margin-top:22px;
        }

        .botao{
            border:0;
            border-radius:11px;
            padding:11px 16px;
            font-family:inherit;
            font-size:11px;
            font-weight:700;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:7px;
            transition:.2s;
        }

        .botao-cancelar{
            background:var(--fundo);
            color:var(--texto-secundario);
            border:1px solid var(--borda);
        }

        .botao-cancelar:hover{
            border-color:#d1d5db;
            color:var(--texto);
        }

        .botao-salvar{
            background:var(--primaria);
            color:#fff;
            box-shadow:0 7px 16px rgba(79,70,229,.22);
        }

        .botao-salvar:hover{
            transform:translateY(-1px);
            box-shadow:0 9px 20px rgba(79,70,229,.28);
        }

        @media(max-width:500px){

            .linha{
                grid-template-columns:1fr;
                gap:0;
            }

            .acoes{
                display:grid;
                grid-template-columns:1fr 1fr;
            }

            .botao{
                width:100%;
            }

            .cabecalho h1{
                font-size:20px;
            }

        }

    </style>

</head>

<body>

<header class="topo">

    <div class="topo-conteudo">

        <a
            href="{{ route('dashboard') }}"
            class="marca"
        >

            <div class="marca-icone">
                <i class="bi bi-wallet2"></i>
            </div>

            <div class="marca-texto">

                <strong>
                    Gestão Financeira
                </strong>

                <span>
                    Nova dívida
                </span>

            </div>

        </a>

    </div>

</header>

<main class="conteudo">

    <div class="cabecalho">

        <div class="cabecalho-topo">

            <a
                href="{{ route('dashboard') }}"
                class="voltar"
            >
                <i class="bi bi-arrow-left"></i>
            </a>

            <h1>
                Nova dívida
            </h1>

        </div>

        <p>
            Cadastre uma dívida para acompanhar o valor original,
            acréscimos, abatimentos e saldo restante.
        </p>

    </div>

    @if($errors->any())

        <div class="erros">

            <strong>
                Verifique os dados informados:
            </strong>

            <ul>

                @foreach($errors->all() as $erro)

                    <li>
                        {{ $erro }}
                    </li>

                @endforeach

            </ul>

        </div>

    @endif

    <form
        action="{{ route('dividas.store') }}"
        method="POST"
        class="card"
    >

        @csrf

        <div class="campo">

            <label for="nome">
                Nome da dívida
            </label>

            <input
                type="text"
                id="nome"
                name="nome"
                value="{{ old('nome') }}"
                placeholder="Ex.: Cartão Nubank"
                maxlength="255"
                required
            >

        </div>

        <div class="campo">

            <label for="descricao">
                Descrição
            </label>

            <textarea
                id="descricao"
                name="descricao"
                placeholder="Ex.: Fatura do cartão referente a agosto"
            >{{ old('descricao') }}</textarea>

        </div>

        <div class="campo">

            <label for="valor_original">
                Valor original da dívida
            </label>

            <div class="campo-valor">

                <span>
                    R$
                </span>

                <input
                    type="number"
                    id="valor_original"
                    name="valor_original"
                    value="{{ old('valor_original') }}"
                    placeholder="0,00"
                    step="0.01"
                    min="0.01"
                    required
                >

            </div>

        </div>

        <div class="linha">

            <div class="campo">

                <label for="data_inicio">
                    Data de início
                </label>

                <input
                    type="date"
                    id="data_inicio"
                    name="data_inicio"
                    value="{{ old('data_inicio', now()->format('Y-m-d')) }}"
                    required
                >

            </div>

            <div class="campo">

                <label for="data_vencimento">
                    Data de vencimento
                </label>

                <input
                    type="date"
                    id="data_vencimento"
                    name="data_vencimento"
                    value="{{ old('data_vencimento') }}"
                >

            </div>

        </div>

        <div class="informacao">

            <i class="bi bi-info-circle"></i>

            <strong>Como funciona:</strong>

            o valor informado acima será considerado a
            <strong>dívida original</strong>.

            Acréscimos, como juros ou multas, e abatimentos,
            como pagamentos, serão registrados separadamente
            na tela de detalhes da dívida.

        </div>

        <div class="acoes">

            <a
                href="{{ route('dashboard') }}"
                class="botao botao-cancelar"
            >
                Cancelar
            </a>

            <button
                type="submit"
                class="botao botao-salvar"
            >

                <i class="bi bi-check-lg"></i>

                Criar dívida

            </button>

        </div>

    </form>

</main>

</body>

</html>