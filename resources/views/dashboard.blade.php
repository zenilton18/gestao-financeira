
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <title>Dashboard | Gestão Financeira</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            --verde-claro: #ecfdf3;
            --vermelho: #dc2626;
            --vermelho-claro: #fef2f2;
            --laranja: #ea580c;
            --laranja-claro: #fff7ed;
            --azul: #2563eb;
            --azul-claro: #eff6ff;
            --sombra: 0 8px 30px rgba(15, 23, 42, .06);
            --raio: 18px;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: var(--fundo);
            color: var(--texto);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            padding-bottom: 90px;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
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
            margin: auto;
            min-height: 70px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .marca {
            display: flex;
            align-items: center;
            gap: 12px;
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
            font-size: 21px;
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
            font-size: 11px;
            margin-top: 2px;
        }

        .data-atual {
            text-align: right;
        }

        .data-atual span {
            display: block;
            color: var(--texto-secundario);
            font-size: 11px;
        }

        .data-atual strong {
            display: block;
            font-size: 12px;
            margin-top: 3px;
        }

        .conteudo {
            width: 100%;
            max-width: 1180px;
            margin: auto;
            padding: 20px 16px 30px;
        }

        .cabecalho-pagina {
            margin-bottom: 20px;
        }

        .cabecalho-pagina h1 {
            font-size: 23px;
            line-height: 1.2;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .cabecalho-pagina p {
            color: var(--texto-secundario);
            font-size: 13px;
            margin-top: 6px;
        }

        .saldo-card {
            position: relative;
            overflow: hidden;
            border-radius: 24px;
            background: linear-gradient(135deg, #4338ca, #6366f1);
            color: white;
            padding: 23px;
            box-shadow: 0 14px 35px rgba(79, 70, 229, .22);
            margin-bottom: 18px;
        }

        .saldo-card::before {
            content: "";
            position: absolute;
            width: 170px;
            height: 170px;
            border-radius: 50%;
            right: -75px;
            top: -85px;
            background: rgba(255,255,255,.09);
        }

        .saldo-card::after {
            content: "";
            position: absolute;
            width: 130px;
            height: 130px;
            border-radius: 50%;
            left: -65px;
            bottom: -80px;
            background: rgba(255,255,255,.06);
        }

        .saldo-topo {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .saldo-label {
            font-size: 12px;
            opacity: .8;
            font-weight: 500;
        }

        .saldo-valor {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -1px;
            margin-top: 5px;
        }

        .saldo-icone {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(255,255,255,.14);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .saldo-rodape {
            position: relative;
            z-index: 1;
            margin-top: 22px;
            padding-top: 15px;
            border-top: 1px solid rgba(255,255,255,.16);
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        .saldo-info span {
            display: block;
            font-size: 10px;
            opacity: .7;
        }

        .saldo-info strong {
            display: block;
            margin-top: 4px;
            font-size: 13px;
        }

        .acoes {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 22px;
        }

        .acao {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 16px;
            min-height: 62px;
            padding: 10px 13px;
            display: flex;
            align-items: center;
            gap: 11px;
            box-shadow: 0 3px 12px rgba(15,23,42,.03);
            transition: .2s;
        }

        .acao:active {
            transform: scale(.98);
        }

        .acao-icone {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 17px;
        }

        .acao.entrada .acao-icone {
            background: var(--verde-claro);
            color: var(--verde);
        }

        .acao.produto .acao-icone {
            background: var(--primaria-clara);
            color: var(--primaria);
        }

        .acao strong {
            display: block;
            font-size: 12px;
        }

        .acao span {
            display: block;
            color: var(--texto-secundario);
            font-size: 10px;
            margin-top: 3px;
        }

        .secao {
            margin-bottom: 24px;
        }

        .secao-cabecalho {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 11px;
        }

        .secao-cabecalho h2 {
            font-size: 15px;
            font-weight: 800;
        }

        .secao-cabecalho a {
            color: var(--primaria);
            font-size: 11px;
            font-weight: 700;
        }

        .cards-financeiros {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .card-metrica {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: var(--raio);
            padding: 15px;
            box-shadow: 0 3px 12px rgba(15,23,42,.03);
            min-width: 0;
        }

        .metrica-topo {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .metrica-icone {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .metrica-icone.verde {
            color: var(--verde);
            background: var(--verde-claro);
        }

        .metrica-icone.vermelho {
            color: var(--vermelho);
            background: var(--vermelho-claro);
        }

        .metrica-icone.laranja {
            color: var(--laranja);
            background: var(--laranja-claro);
        }

        .metrica-icone.azul {
            color: var(--azul);
            background: var(--azul-claro);
        }

        .metrica-label {
            color: var(--texto-secundario);
            font-size: 10px;
            font-weight: 600;
            text-align: right;
        }

        .metrica-valor {
            font-size: 17px;
            font-weight: 800;
            margin-top: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .metrica-legenda {
            color: var(--texto-secundario);
            font-size: 9px;
            margin-top: 5px;
        }

        .produto-resumo {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .produto-card {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: var(--raio);
            padding: 16px;
            box-shadow: 0 3px 12px rgba(15,23,42,.03);
        }

        .produto-card .icone {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            background: var(--primaria-clara);
            color: var(--primaria);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-bottom: 11px;
        }

        .produto-card strong {
            font-size: 18px;
            font-weight: 800;
        }

        .produto-card span {
            display: block;
            color: var(--texto-secundario);
            font-size: 10px;
            margin-top: 4px;
        }

        .lucro {
            color: var(--verde);
        }

        .grafico-card {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: var(--raio);
            padding: 17px;
            box-shadow: 0 3px 12px rgba(15,23,42,.03);
        }

        .grafico-area {
            position: relative;
            height: 250px;
            margin-top: 10px;
        }

        .filtro-grafico {
            display: flex;
            gap: 5px;
            background: var(--fundo);
            padding: 4px;
            border-radius: 10px;
        }

        .filtro-grafico button {
            border: 0;
            background: transparent;
            padding: 6px 9px;
            border-radius: 7px;
            font-family: inherit;
            font-size: 9px;
            font-weight: 700;
            color: var(--texto-secundario);
            cursor: pointer;
        }

        .filtro-grafico button.ativo {
            background: var(--branco);
            color: var(--primaria);
            box-shadow: 0 2px 5px rgba(15,23,42,.07);
        }

        .estoque-lista {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .estoque-item {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 14px;
            padding: 12px;
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .produto-mini-icone {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 11px;
            background: var(--fundo);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: var(--texto-secundario);
        }

        .produto-mini-icone img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .estoque-info {
            flex: 1;
            min-width: 0;
        }

        .estoque-info strong {
            display: block;
            font-size: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .estoque-info span {
            display: block;
            color: var(--texto-secundario);
            font-size: 9px;
            margin-top: 4px;
        }

        .estoque-badge {
            background: var(--vermelho-claro);
            color: var(--vermelho);
            border-radius: 8px;
            padding: 5px 7px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
        }

        .sem-estoque {
            background: var(--branco);
            border: 1px dashed var(--borda);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            color: var(--texto-secundario);
            font-size: 11px;
        }

        .sem-estoque i {
            display: block;
            font-size: 25px;
            margin-bottom: 7px;
        }

        .lancamentos {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .lancamento {
            background: var(--branco);
            border: 1px solid var(--borda);
            border-radius: 15px;
            padding: 13px;
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .lancamento-icone {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .lancamento-icone.entrada {
            color: var(--verde);
            background: var(--verde-claro);
        }

        .lancamento-icone.saida {
            color: var(--vermelho);
            background: var(--vermelho-claro);
        }

        .lancamento-info {
            flex: 1;
            min-width: 0;
        }

        .lancamento-info strong {
            display: block;
            font-size: 11px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lancamento-info span {
            display: block;
            color: var(--texto-secundario);
            font-size: 9px;
            margin-top: 4px;
        }

        .lancamento-valor {
            text-align: right;
            flex-shrink: 0;
        }

        .lancamento-valor strong {
            display: block;
            font-size: 11px;
            font-weight: 800;
        }

        .lancamento-valor.entrada strong {
            color: var(--verde);
        }

        .lancamento-valor.saida strong {
            color: var(--vermelho);
        }

        .lancamento-valor span {
            display: block;
            color: var(--texto-secundario);
            font-size: 8px;
            margin-top: 3px;
        }

        .vazio {
            background: var(--branco);
            border: 1px dashed var(--borda);
            border-radius: 15px;
            padding: 24px 15px;
            text-align: center;
            color: var(--texto-secundario);
            font-size: 11px;
        }

        .vazio i {
            display: block;
            font-size: 27px;
            margin-bottom: 7px;
        }

        .rodape-menu {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 74px;
            background: rgba(255,255,255,.97);
            backdrop-filter: blur(14px);
            border-top: 1px solid var(--borda);
            z-index: 200;
            display: flex;
            justify-content: center;
        }

        .rodape-menu-conteudo {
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
            transition: .2s;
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

        .alertas {
            margin-bottom: 16px;
        }

        .alerta {
            border-radius: 13px;
            padding: 12px 14px;
            margin-bottom: 8px;
            font-size: 11px;
            font-weight: 600;
        }

        .alerta-sucesso {
            background: var(--verde-claro);
            color: var(--verde);
            border: 1px solid #bbf7d0;
        }

        .alerta-erro {
            background: var(--vermelho-claro);
            color: var(--vermelho);
            border: 1px solid #fecaca;
        }

        @media (min-width: 700px) {
            body {
                padding-bottom: 30px;
            }

            .conteudo {
                padding: 28px 25px 40px;
            }

            .cards-financeiros {
                grid-template-columns: repeat(4, 1fr);
            }

            .produto-resumo {
                grid-template-columns: repeat(4, 1fr);
            }

            .acoes {
                grid-template-columns: 220px 220px;
            }

            .rodape-menu {
                position: static;
                border-top: 0;
                background: transparent;
                backdrop-filter: none;
                height: auto;
                margin-top: 10px;
            }

            .rodape-menu-conteudo {
                max-width: 500px;
                border: 1px solid var(--borda);
                background: var(--branco);
                border-radius: 18px;
                padding: 8px;
                box-shadow: var(--sombra);
            }
        }

        @media (min-width: 1000px) {
            .dashboard-grid {
                display: grid;
                grid-template-columns: minmax(0, 1.5fr) minmax(300px, .8fr);
                gap: 18px;
                align-items: start;
            }

            .coluna-principal,
            .coluna-lateral {
                min-width: 0;
            }

            .grafico-area {
                height: 280px;
            }
        }
    </style>
</head>

<body>

@php
    $saldoAtual = $saldoAtual ?? 0;
    $totalRecebidoAcumulado = $totalRecebidoAcumulado ?? 0;
    $totalPagoAcumulado = $totalPagoAcumulado ?? 0;
    $totalRecebidoMensal = $totalRecebidoMensal ?? 0;
    $totalPagoMensal = $totalPagoMensal ?? 0;
    $resultadoMensal = $resultadoMensal ?? 0;
    $totalPendenteMensal = $totalPendenteMensal ?? 0;
    $entradasHoje = $entradasHoje ?? 0;
    $saidasHoje = $saidasHoje ?? 0;

    $faturamentoProdutos = $faturamentoProdutos ?? 0;
    $quantidadeProdutosVendidos = $quantidadeProdutosVendidos ?? 0;
    $custoProdutos = $custoProdutos ?? 0;
    $lucroProdutos = $lucroProdutos ?? 0;

    $faturamentoProdutosHoje = $faturamentoProdutosHoje ?? 0;
    $quantidadeProdutosVendidosHoje = $quantidadeProdutosVendidosHoje ?? 0;
    $lucroProdutosHoje = $lucroProdutosHoje ?? 0;

    $produtosEstoqueBaixo = $produtosEstoqueBaixo ?? collect();
    $produtosMetricas = $produtosMetricas ?? collect();
    $lancamentosDataSelecionada = $lancamentosDataSelecionada ?? collect();
    $ultimosLancamentos = $ultimosLancamentos ?? collect();

    $dataSelecionada = request('data', now()->format('Y-m-d'));
    $periodoSelecionado = request('periodo', 'mes');

    $rotulosGrafico = $rotulosGrafico ?? [];
    $entradasGrafico = $entradasGrafico ?? [];
    $saidasGrafico = $saidasGrafico ?? [];

    if (empty($rotulosGrafico) && isset($dadosGrafico) && is_array($dadosGrafico)) {
        $rotulosGrafico = array_keys($dadosGrafico);
        $entradasGrafico = array_map(function ($item) {
            return is_array($item) ? ($item['entradas'] ?? $item['entrada'] ?? 0) : 0;
        }, $dadosGrafico);
        $saidasGrafico = array_map(function ($item) {
            return is_array($item) ? ($item['saidas'] ?? $item['saida'] ?? 0) : 0;
        }, $dadosGrafico);
    }

    $formatarValor = function ($valor) {
        return 'R$ ' . number_format((float) $valor, 2, ',', '.');
    };
@endphp

<header class="topo">
    <div class="topo-conteudo">
        <a href="{{ route('dashboard') }}" class="marca">
            <div class="marca-icone">
                <i class="bi bi-wallet2"></i>
            </div>

            <div class="marca-texto">
                <strong>Gestão Financeira</strong>
                <span>Painel de controle</span>
            </div>
        </a>

        <div class="data-atual">
            <span>Hoje</span>
            <strong>{{ now()->translatedFormat('d/m/Y') }}</strong>
        </div>
    </div>
</header>

<main class="conteudo">

    <div class="cabecalho-pagina">
        <h1>Olá! 👋</h1>
        <p>Acompanhe sua movimentação financeira.</p>
    </div>

    @if(session('success'))
        <div class="alertas">
            <div class="alerta alerta-sucesso">
                <i class="bi bi-check-circle"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="alertas">
            <div class="alerta alerta-erro">
                <i class="bi bi-exclamation-circle"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    <section class="saldo-card">
        <div class="saldo-topo">
            <div>
                <div class="saldo-label">Saldo atual</div>
                <div class="saldo-valor">{{ $formatarValor($saldoAtual) }}</div>
            </div>

            <div class="saldo-icone">
                <i class="bi bi-wallet2"></i>
            </div>
        </div>

        <div class="saldo-rodape">
            <div class="saldo-info">
                <span>Total recebido</span>
                <strong>{{ $formatarValor($totalRecebidoAcumulado) }}</strong>
            </div>

            <div class="saldo-info">
                <span>Total pago</span>
                <strong>{{ $formatarValor($totalPagoAcumulado) }}</strong>
            </div>
        </div>
    </section>

    <section class="acoes">
        <a href="{{ route('contas.create') }}" class="acao entrada">
            <div class="acao-icone">
                <i class="bi bi-plus-lg"></i>
            </div>

            <div>
                <strong>Novo lançamento</strong>
                <span>Adicionar entrada ou saída</span>
            </div>
        </a>

        <a href="{{ route('produtos.listar') }}" class="acao produto">
            <div class="acao-icone">
                <i class="bi bi-box-seam"></i>
            </div>

            <div>
                <strong>Produtos</strong>
                <span>Estoque e vendas</span>
            </div>
        </a>
    </section>

    <div class="dashboard-grid">

        <div class="coluna-principal">

            <section class="secao">
                <div class="secao-cabecalho">
                    <h2>Resumo financeiro</h2>
                    <span style="font-size:10px;color:#6b7280;">Este mês</span>
                </div>

                <div class="cards-financeiros">

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone verde">
                                <i class="bi bi-arrow-down-left"></i>
                            </div>

                            <div class="metrica-label">Entradas</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($totalRecebidoMensal) }}
                        </div>

                        <div class="metrica-legenda">
                            Hoje: {{ $formatarValor($entradasHoje) }}
                        </div>
                    </div>

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone vermelho">
                                <i class="bi bi-arrow-up-right"></i>
                            </div>

                            <div class="metrica-label">Saídas</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($totalPagoMensal) }}
                        </div>

                        <div class="metrica-legenda">
                            Hoje: {{ $formatarValor($saidasHoje) }}
                        </div>
                    </div>

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone azul">
                                <i class="bi bi-graph-up-arrow"></i>
                            </div>

                            <div class="metrica-label">Resultado</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($resultadoMensal) }}
                        </div>

                        <div class="metrica-legenda">
                            Entradas - saídas
                        </div>
                    </div>

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone laranja">
                                <i class="bi bi-clock-history"></i>
                            </div>

                            <div class="metrica-label">Pendente</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($totalPendenteMensal) }}
                        </div>

                        <div class="metrica-legenda">
                            Valores em aberto
                        </div>
                    </div>

                </div>
            </section>

            <section class="secao">
                <div class="secao-cabecalho">
                    <h2>Movimentação</h2>

                    <div class="filtro-grafico">
                        <button
                            type="button"
                            class="{{ $periodoSelecionado === 'dia' ? 'ativo' : '' }}"
                            onclick="alterarPeriodo('dia')">
                            Dia
                        </button>

                        <button
                            type="button"
                            class="{{ $periodoSelecionado === 'semana' ? 'ativo' : '' }}"
                            onclick="alterarPeriodo('semana')">
                            Semana
                        </button>

                        <button
                            type="button"
                            class="{{ $periodoSelecionado === 'mes' ? 'ativo' : '' }}"
                            onclick="alterarPeriodo('mes')">
                            Mês
                        </button>
                    </div>
                </div>

                <div class="grafico-card">
                    <div class="grafico-area">
                        <canvas id="graficoFinanceiro"></canvas>
                    </div>
                </div>
            </section>

            <section class="secao">
                <div class="secao-cabecalho">
                    <h2>Vendas de produtos</h2>

                    <a href="{{ route('produtos.listar') }}">
                        Ver produtos
                    </a>
                </div>

                <div class="produto-resumo">

                    <div class="produto-card">
                        <div class="icone">
                            <i class="bi bi-cash-stack"></i>
                        </div>

                        <strong>{{ $formatarValor($faturamentoProdutos) }}</strong>
                        <span>Faturamento</span>
                    </div>

                    <div class="produto-card">
                        <div class="icone">
                            <i class="bi bi-box-arrow-up"></i>
                        </div>

                        <strong>{{ number_format($quantidadeProdutosVendidos, 0, ',', '.') }}</strong>
                        <span>Produtos vendidos</span>
                    </div>

                    <div class="produto-card">
                        <div class="icone">
                            <i class="bi bi-cart-check"></i>
                        </div>

                        <strong>{{ $formatarValor($custoProdutos) }}</strong>
                        <span>Custo dos produtos</span>
                    </div>

                    <div class="produto-card">
                        <div class="icone">
                            <i class="bi bi-piggy-bank"></i>
                        </div>

                        <strong class="lucro">{{ $formatarValor($lucroProdutos) }}</strong>
                        <span>Lucro com produtos</span>
                    </div>

                </div>
            </section>

            <section class="secao">
                <div class="secao-cabecalho">
                    <h2>Últimos lançamentos</h2>

                    <a href="{{ route('contas.create') }}">
                        Novo
                    </a>
                </div>

                <div class="lancamentos">

                    @forelse($ultimosLancamentos as $lancamento)

                        @php
                            $tipoEntrada = $lancamento->tipo === 'receber';
                            $valorLancamento = (float) ($lancamento->valor ?? 0);

                            $descricao = $lancamento->descricao ?: 'Sem descrição';

                            $dataLancamento = $lancamento->data_pagamento
                                ?? $lancamento->data_vencimento;

                            $produtoLancamento = $lancamento->produto ?? null;

                            if ($produtoLancamento) {
                                $descricao = $produtoLancamento->nome;
                            }
                        @endphp

                        <div class="lancamento">

                            <div class="lancamento-icone {{ $tipoEntrada ? 'entrada' : 'saida' }}">
                                <i class="bi {{ $tipoEntrada ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }}"></i>
                            </div>

                            <div class="lancamento-info">
                                <strong>{{ $descricao }}</strong>

                                <span>
                                    @if($produtoLancamento)
                                        Produto
                                        @if(!empty($lancamento->quantidade))
                                            • {{ $lancamento->quantidade }} un.
                                        @endif
                                    @else
                                        {{ $tipoEntrada ? 'Entrada' : 'Saída' }}
                                    @endif

                                    @if($dataLancamento)
                                        • {{ \Carbon\Carbon::parse($dataLancamento)->format('d/m/Y') }}
                                    @endif
                                </span>
                            </div>

                            <div class="lancamento-valor {{ $tipoEntrada ? 'entrada' : 'saida' }}">
                                <strong>
                                    {{ $tipoEntrada ? '+' : '-' }} {{ $formatarValor($valorLancamento) }}
                                </strong>

                                <span>
                                    {{ $lancamento->status ?? '' }}
                                </span>
                            </div>

                        </div>

                    @empty

                        <div class="vazio">
                            <i class="bi bi-receipt"></i>
                            Nenhum lançamento encontrado.
                        </div>

                    @endforelse

                </div>
            </section>

        </div>

        <aside class="coluna-lateral">

            <section class="secao">
                <div class="secao-cabecalho">
                    <h2>Estoque baixo</h2>

                    <a href="{{ route('produtos.listar') }}">
                        Ver estoque
                    </a>
                </div>

                @if($produtosEstoqueBaixo->count())

                    <div class="estoque-lista">

                        @foreach($produtosEstoqueBaixo as $produto)

                            <a href="{{ route('produtos.visualizar', $produto) }}" class="estoque-item">

                                <div class="produto-mini-icone">

                                    @if(!empty($produto->imagem))
                                        <img src="{{ asset('storage/' . $produto->imagem) }}" alt="{{ $produto->nome }}">
                                    @else
                                        <i class="bi bi-box"></i>
                                    @endif

                                </div>

                                <div class="estoque-info">
                                    <strong>{{ $produto->nome }}</strong>

                                    <span>
                                        Mínimo:
                                        {{ number_format($produto->estoque_minimo ?? 0, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div class="estoque-badge">
                                    {{ number_format($produto->quantidade_estoque ?? 0, 0, ',', '.') }}
                                    un.
                                </div>

                            </a>

                        @endforeach

                    </div>

                @else

                    <div class="sem-estoque">
                        <i class="bi bi-check-circle"></i>
                        Nenhum produto com estoque baixo.
                    </div>

                @endif

            </section>

            <section class="secao">

                <div class="secao-cabecalho">
                    <h2>Hoje</h2>
                </div>

                <div class="cards-financeiros">

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone verde">
                                <i class="bi bi-arrow-down"></i>
                            </div>

                            <div class="metrica-label">Entradas</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($entradasHoje) }}
                        </div>
                    </div>

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone vermelho">
                                <i class="bi bi-arrow-up"></i>
                            </div>

                            <div class="metrica-label">Saídas</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($saidasHoje) }}
                        </div>
                    </div>

                </div>

            </section>

            <section class="secao">

                <div class="secao-cabecalho">
                    <h2>Produtos hoje</h2>
                </div>

                <div class="cards-financeiros">

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone azul">
                                <i class="bi bi-cart"></i>
                            </div>

                            <div class="metrica-label">Faturamento</div>
                        </div>

                        <div class="metrica-valor">
                            {{ $formatarValor($faturamentoProdutosHoje) }}
                        </div>
                    </div>

                    <div class="card-metrica">
                        <div class="metrica-topo">
                            <div class="metrica-icone verde">
                                <i class="bi bi-graph-up"></i>
                            </div>

                            <div class="metrica-label">Lucro</div>
                        </div>

                        <div class="metrica-valor lucro">
                            {{ $formatarValor($lucroProdutosHoje) }}
                        </div>
                    </div>

                </div>

            </section>

        </aside>

    </div>

</main>

<nav class="rodape-menu">
    <div class="rodape-menu-conteudo">

        <a href="{{ route('dashboard') }}" class="menu-item ativo">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('contas.create') }}" class="menu-item novo">
            <i class="bi bi-plus-lg"></i>
        </a>

        <a href="{{ route('produtos.listar') }}" class="menu-item">
            <i class="bi bi-box-seam"></i>
            <span>Produtos</span>
        </a>

    </div>
</nav>

<script>
    const labelsGrafico = @json($labelsGrafico ?? []);
    const entradasGrafico = @json($entradasGrafico ?? []);
    const saidasGrafico = @json($saidasGrafico ?? []);

    const elementoGrafico = document.getElementById('graficoFinanceiro');

    if (elementoGrafico && typeof Chart !== 'undefined') {
        new Chart(elementoGrafico, {
            type: 'line',
            data: {
                labels: labelsGrafico,
                datasets: [
                    {
                        label: 'Entradas',
                        data: entradasGrafico,
                        borderWidth: 2,
                        tension: 0.4,
                        fill: false,
                        pointRadius: 2,
                        pointHoverRadius: 5
                    },
                    {
                        label: 'Saídas',
                        data: saidasGrafico,
                        borderWidth: 2,
                        tension: 0.4,
                        fill: false,
                        pointRadius: 2,
                        pointHoverRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,

                interaction: {
                    mode: 'index',
                    intersect: false
                },

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 7,
                            font: {
                                size: 9,
                                family: 'Inter'
                            }
                        }
                    },

                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const valor = Number(context.raw || 0);

                                return context.dataset.label + ': R$ ' +
                                    valor.toLocaleString('pt-BR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                            }
                        }
                    }
                },

                scales: {
                    x: {
                        grid: {
                            display: false
                        },

                        ticks: {
                            font: {
                                size: 8,
                                family: 'Inter'
                            },
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 8
                        }
                    },

                    y: {
                        beginAtZero: true,

                        grid: {
                            color: '#eef0f4'
                        },

                        ticks: {
                            font: {
                                size: 8,
                                family: 'Inter'
                            },

                            callback: function(value) {
                                return 'R$ ' + Number(value).toLocaleString('pt-BR', {
                                    notation: 'compact',
                                    maximumFractionDigits: 1
                                });
                            }
                        }
                    }
                }
            }
        });
    }

    function alterarPeriodo(periodo) {
        const url = new URL(window.location.href);

        url.searchParams.set('periodo', periodo);

        window.location.href = url.toString();
    }
</script>

</body>
</html>
