<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<title>Dashboard | Gestão Financeira</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
--fundo:#f5f7fb;--branco:#fff;--texto:#172033;--sec:#6b7280;--borda:#e8ebf1;
--prim:#4f46e5;--prim-clara:#eef2ff;--verde:#16a34a;--verde-clara:#ecfdf3;
--vermelho:#dc2626;--vermelho-clara:#fef2f2;--laranja:#ea580c;--laranja-clara:#fff7ed;
--azul:#2563eb;--azul-clara:#eff6ff;--roxo:#7c3aed;--roxo-clara:#f5f3ff;
--sombra:0 4px 15px rgba(15,23,42,.04)
}
html{scroll-behavior:smooth}
body{background:var(--fundo);color:var(--texto);font-family:Inter,sans-serif;min-height:100vh;padding-bottom:85px}
a{color:inherit;text-decoration:none;-webkit-tap-highlight-color:transparent}
button{font-family:inherit}
.topo{background:var(--branco);border-bottom:1px solid var(--borda);position:sticky;top:0;z-index:100}
.topo-conteudo{max-width:1180px;margin:auto;min-height:64px;padding:10px 18px;display:flex;align-items:center;justify-content:space-between}
.marca{display:flex;align-items:center;gap:10px}
.marca-icone{width:38px;height:38px;border-radius:11px;background:var(--prim);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px}
.marca-texto strong{display:block;font-size:13px;font-weight:800}
.marca-texto span{display:block;color:var(--sec);font-size:9px;margin-top:2px}
.data-atual{text-align:right}
.data-atual span{display:block;color:var(--sec);font-size:9px}
.data-atual strong{display:block;font-size:10px;margin-top:2px}
.conteudo{width:100%;max-width:1180px;margin:auto;padding:18px 14px 30px}
.cabecalho-pagina{margin-bottom:13px}
.cabecalho-pagina h1{font-size:20px;font-weight:800;letter-spacing:-.4px}
.cabecalho-pagina p{color:var(--sec);font-size:10px;margin-top:3px}
.alertas{margin-bottom:12px}
.alerta{padding:9px 11px;border-radius:10px;font-size:9px;font-weight:600}
.alerta-sucesso{background:var(--verde-clara);color:var(--verde);border:1px solid #bbf7d0}
.alerta-erro{background:var(--vermelho-clara);color:var(--vermelho);border:1px solid #fecaca}

/* SALDO */
.saldo-card{
background:linear-gradient(135deg,#4338ca,#6366f1);
color:#fff;
border-radius:20px;
padding:20px;
margin-bottom:10px;
box-shadow:0 10px 28px rgba(79,70,229,.18)
}
.saldo-topo{display:flex;align-items:flex-start;justify-content:space-between}
.saldo-label{font-size:10px;opacity:.75}
.saldo-valor{font-size:30px;font-weight:800;margin-top:4px;letter-spacing:-.8px}
.saldo-icone{width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:17px}
.saldo-rodape{display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-top:18px;padding-top:12px;border-top:1px solid rgba(255,255,255,.15)}
.saldo-info span{display:block;font-size:8px;opacity:.7}
.saldo-info strong{display:block;font-size:11px;margin-top:3px}

/* AÇÕES */
.acoes{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin-bottom:20px}
.acao{background:var(--branco);border:1px solid var(--borda);border-radius:12px;padding:10px 7px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:5px;box-shadow:var(--sombra);min-height:72px}
.acao:active{transform:scale(.98)}
.acao-icone{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px}
.acao.entrada .acao-icone{background:var(--verde-clara);color:var(--verde)}
.acao.produto .acao-icone{background:var(--prim-clara);color:var(--prim)}
.acao.divida .acao-icone{background:var(--roxo-clara);color:var(--roxo)}
.acao strong{display:block;font-size:9px}
.acao span{display:none}

/* SEÇÕES */
.secao{margin-bottom:20px}
.secao-cabecalho{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:9px}
.secao-cabecalho h2{font-size:15px;font-weight:800}
.secao-cabecalho>a{font-size:9px;color:var(--prim);font-weight:700}
.secao-cabecalho>span{font-size:9px;color:var(--sec)}

/* RESUMO */
.resumo-financeiro{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
.resumo-card{background:var(--branco);border:1px solid var(--borda);border-radius:12px;padding:10px;box-shadow:var(--sombra)}
.resumo-card span{display:block;color:var(--sec);font-size:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.resumo-card strong{display:block;font-size:12px;font-weight:800;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.resumo-entrada strong{color:var(--verde)}
.resumo-saida strong{color:var(--vermelho)}
.resumo-resultado strong{color:var(--prim)}

/* DÍVIDAS */
.dividas-resumo{
background:var(--branco);
border:1px solid var(--borda);
border-radius:14px;
padding:13px 14px;
margin-bottom:9px;
display:flex;
align-items:center;
justify-content:space-between;
gap:10px;
box-shadow:var(--sombra)
}
.dividas-resumo-esquerda{display:flex;align-items:center;gap:9px;min-width:0}
.dividas-resumo-icone{width:34px;height:34px;border-radius:9px;background:var(--roxo-clara);color:var(--roxo);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.dividas-resumo-texto{min-width:0}
.dividas-resumo-texto strong{display:block;font-size:10px}
.dividas-resumo-texto span{display:block;color:var(--sec);font-size:8px;margin-top:2px}
.dividas-resumo-valor{text-align:right;flex-shrink:0}
.dividas-resumo-valor strong{display:block;color:var(--vermelho);font-size:14px}
.dividas-resumo-valor span{display:block;color:var(--sec);font-size:8px;margin-top:2px}
.dividas-lista{display:flex;flex-direction:column;gap:9px}

.divida-card{
display:block;
background:var(--branco);
border:1px solid var(--borda);
border-radius:16px;
padding:13px;
box-shadow:var(--sombra);
overflow:hidden
}
.divida-card:active{transform:scale(.995)}
.divida-topo{display:flex;align-items:center;gap:9px}
.divida-icone{width:36px;height:36px;border-radius:10px;background:var(--prim-clara);color:var(--prim);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:15px}
.divida-identificacao{min-width:0;flex:1}
.divida-identificacao strong{display:block;font-size:12px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.divida-identificacao span{display:block;color:var(--sec);font-size:8px;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.divida-status{background:var(--verde-clara);color:var(--verde);padding:4px 7px;border-radius:7px;font-size:7px;font-weight:800;white-space:nowrap}

.divida-valores{display:grid;grid-template-columns:repeat(2,1fr);gap:7px;margin-top:11px}
.divida-valor-box{background:#f8fafc;border-radius:9px;padding:9px}
.divida-valor-box span{display:block;color:var(--sec);font-size:7px}
.divida-valor-box strong{display:block;font-size:11px;font-weight:800;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.divida-valor-original strong{color:var(--prim)}
.divida-valor-pago strong{color:var(--verde)}
.divida-valor-juros strong{color:var(--laranja)}
.divida-valor-gasto strong{color:var(--azul)}
.divida-valor-saldo{grid-column:span 2;background:var(--vermelho-clara)}
.divida-valor-saldo strong{color:var(--vermelho);font-size:14px}

.divida-progresso-cabecalho{display:flex;align-items:center;justify-content:space-between;margin-top:12px;margin-bottom:5px}
.divida-progresso-cabecalho span{color:var(--sec);font-size:8px}
.divida-progresso-cabecalho strong{color:var(--verde);font-size:8px}
.barra-progresso{height:6px;background:#edf0f5;border-radius:20px;overflow:hidden}
.barra-progresso-preenchida{height:100%;background:var(--verde);border-radius:20px}

.divida-datas{display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-top:10px}
.divida-data{background:#f8fafc;border-radius:8px;padding:8px}
.divida-data span{display:block;color:var(--sec);font-size:7px}
.divida-data strong{display:block;font-size:9px;margin-top:3px}

.divida-historico{margin-top:11px;padding-top:10px;border-top:1px solid var(--borda)}
.divida-historico-titulo{display:flex;align-items:center;justify-content:space-between;font-size:9px;font-weight:800;margin-bottom:7px}
.divida-historico-titulo span{color:var(--sec);font-weight:500;font-size:7px}
.historico-lista{display:flex;flex-direction:column;gap:5px}
.historico-item{display:flex;align-items:center;gap:7px;padding:7px 8px;background:#f8fafc;border-radius:8px}
.historico-icone{width:24px;height:24px;border-radius:7px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:10px}
.historico-icone.acrescimo{background:var(--laranja-clara);color:var(--laranja)}
.historico-icone.abatimento{background:var(--verde-clara);color:var(--verde)}
.historico-info{min-width:0;flex:1}
.historico-info strong{display:block;font-size:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.historico-info span{display:block;color:var(--sec);font-size:7px;margin-top:2px}
.historico-valor{font-size:8px;font-weight:800;white-space:nowrap}
.historico-valor.acrescimo{color:var(--laranja)}
.historico-valor.abatimento{color:var(--verde)}
.sem-historico{font-size:8px;color:var(--sec)}

.divida-link-detalhes{
display:flex;
align-items:center;
justify-content:center;
gap:5px;
width:100%;
margin-top:10px;
padding-top:10px;
border-top:1px solid var(--borda);
color:var(--prim);
font-size:8px;
font-weight:800
}

/* VAZIO */
.vazio{background:var(--branco);border:1px dashed var(--borda);border-radius:13px;padding:22px;text-align:center;color:var(--sec);font-size:9px}
.vazio i{display:block;color:var(--verde);font-size:22px;margin-bottom:6px}

/* MENU ORIGINAL */
.rodape-menu{position:fixed;bottom:0;left:0;right:0;height:70px;background:rgba(255,255,255,.97);backdrop-filter:blur(14px);border-top:1px solid var(--borda);z-index:200;display:flex;justify-content:center}
.rodape-menu-conteudo{width:100%;max-width:600px;display:grid;grid-template-columns:1fr 1fr 1fr;align-items:center;padding:6px 10px}
.menu-item{height:54px;border-radius:13px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;color:#8a91a0;font-size:8px;font-weight:700}
.menu-item i{font-size:18px}
.menu-item.ativo{color:var(--prim);background:var(--prim-clara)}
.menu-item.novo{color:#fff;background:var(--prim);width:50px;height:50px;border-radius:50%;margin:auto;box-shadow:0 7px 18px rgba(79,70,229,.25);font-size:0}
.menu-item.novo i{font-size:21px}

@media(min-width:700px){
body{padding-bottom:25px}
.conteudo{padding:26px 25px 35px}
.resumo-financeiro{grid-template-columns:repeat(3,1fr)}
.rodape-menu{position:static;height:auto;background:transparent;backdrop-filter:none;border-top:0;margin-top:8px}
.rodape-menu-conteudo{max-width:500px;border:1px solid var(--borda);background:var(--branco);border-radius:16px;padding:7px;box-shadow:var(--sombra)}
.divida-valores{grid-template-columns:repeat(4,1fr)}
.divida-valor-saldo{grid-column:auto}
.acoes{grid-template-columns:repeat(3,1fr)}
}

@media(min-width:1000px){
.conteudo{max-width:1000px}
.dividas-lista{display:grid;grid-template-columns:repeat(2,1fr)}
}
</style>
</head>
<body>

@php
$saldoAtual=$saldoAtual??0;
$totalRecebidoAcumulado=$totalRecebidoAcumulado??0;
$totalPagoAcumulado=$totalPagoAcumulado??0;
$totalRecebidoMensal=$totalRecebidoMensal??0;
$totalPagoMensal=$totalPagoMensal??0;
$resultadoMensal=$resultadoMensal??0;
$entradasHoje=$entradasHoje??0;
$saidasHoje=$saidasHoje??0;
$produtosEstoqueBaixo=$produtosEstoqueBaixo??collect();
$dividasEmAndamento=$dividasEmAndamento??collect();
$totalDividas=$totalDividas??0;
$totalRestanteDividas=$totalRestanteDividas??0;
$quantidadeDividasEmAndamento=$quantidadeDividasEmAndamento??0;
$formatarValor=function($valor){
return 'R$ '.number_format((float)$valor,2,',','.');
};
@endphp

<header class="topo">
<div class="topo-conteudo">
<a href="{{ route('dashboard') }}" class="marca">
<div class="marca-icone"><i class="bi bi-wallet2"></i></div>
<div class="marca-texto">
<strong>Gestão Financeira</strong>
<span>Painel de controle</span>
</div>
</a>

<div class="data-atual">
<span>Hoje</span>
<strong>{{ now()->format('d/m/Y') }}</strong>
</div>
</div>
</header>

<main class="conteudo">

<div class="cabecalho-pagina">
<h1>Olá! 👋</h1>
<p>Seu resumo financeiro.</p>
</div>

@if(session('success'))
<div class="alertas">
<div class="alerta alerta-sucesso">
<i class="bi bi-check-circle"></i> {{ session('success') }}
</div>
</div>
@endif

@if(session('error'))
<div class="alertas">
<div class="alerta alerta-erro">
<i class="bi bi-exclamation-circle"></i> {{ session('error') }}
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
<span>Entrada ou saída</span>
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

<a href="{{ route('dividas.create') }}" class="acao divida">
<div class="acao-icone">
<i class="bi bi-credit-card"></i>
</div>
<div>
<strong>Nova dívida</strong>
<span>Adicionar dívida</span>
</div>
</a>

</section>

<section class="secao">

<div class="secao-cabecalho">
<h2>Resumo do mês</h2>
<span>Este mês</span>
</div>

<div class="resumo-financeiro">

<div class="resumo-card resumo-entrada">
<span>Entradas</span>
<strong>{{ $formatarValor($totalRecebidoMensal) }}</strong>
</div>

<div class="resumo-card resumo-saida">
<span>Saídas</span>
<strong>{{ $formatarValor($totalPagoMensal) }}</strong>
</div>

<div class="resumo-card resumo-resultado">
<span>Resultado</span>
<strong>{{ $formatarValor($resultadoMensal) }}</strong>
</div>

</div>

</section>

<section class="secao">

<div class="secao-cabecalho">
<h2>Minhas dívidas</h2>
<span>{{ $quantidadeDividasEmAndamento }} em andamento</span>
</div>

<div class="dividas-resumo">

<div class="dividas-resumo-esquerda">
<div class="dividas-resumo-icone">
<i class="bi bi-wallet2"></i>
</div>

<div class="dividas-resumo-texto">
<strong>Total em aberto</strong>
<span>Saldo de todas as dívidas</span>
</div>
</div>

<div class="dividas-resumo-valor">
<strong>{{ $formatarValor($totalRestanteDividas) }}</strong>
<span>de {{ $formatarValor($totalDividas) }}</span>
</div>

</div>

<div class="dividas-lista">

@forelse($dividasEmAndamento as $divida)

@php
$saldoDivida=$divida['saldo']??$divida['restante']??0;
$valorDivida=$divida['valorDivida']??$divida['total']??0;
$valorPago=$divida['pago']??0;
$valorJuros=$divida['juros']??0;
$valorGasto=$divida['valorGasto']??($valorPago+$valorJuros);
$percentual=$divida['percentual']??0;
$historico=$divida['historico']??$divida['lancamentos']??[];
$dataInicio=$divida['dataInicio']??null;
$dataVencimento=$divida['dataVencimento']??null;
@endphp

<a href="{{ route('dividas.show',$divida['id']) }}" class="divida-card">

<div class="divida-topo">

<div class="divida-icone">
<i class="bi {{ $divida['icone']??'bi-credit-card' }}"></i>
</div>

<div class="divida-identificacao">
<strong>{{ $divida['nome'] }}</strong>
<span>{{ $divida['descricao']??'Sem descrição' }}</span>
</div>

<div class="divida-status">
{{ $divida['status']??'Em aberto' }}
</div>

</div>

<div class="divida-valores">

<div class="divida-valor-box divida-valor-original">
<span>Valor da dívida</span>
<strong>{{ $formatarValor($valorDivida) }}</strong>
</div>

<div class="divida-valor-box divida-valor-pago">
<span>Valor pago</span>
<strong>{{ $formatarValor($valorPago) }}</strong>
</div>

<div class="divida-valor-box divida-valor-juros">
<span>Gasto com juros</span>
<strong>{{ $formatarValor($valorJuros) }}</strong>
</div>

<div class="divida-valor-box divida-valor-gasto">
<span>Valor já gasto</span>
<strong>{{ $formatarValor($valorGasto) }}</strong>
</div>

<div class="divida-valor-box divida-valor-saldo">
<span>Saldo restante</span>
<strong>{{ $formatarValor($saldoDivida) }}</strong>
</div>

</div>

<div class="divida-progresso-cabecalho">
<span>Pagamento da dívida</span>
<strong>{{ $percentual }}%</strong>
</div>

<div class="barra-progresso">
<div class="barra-progresso-preenchida" style="width:{{ min(100,max(0,(float)$percentual)) }}%"></div>
</div>

@if($dataInicio||$dataVencimento)

<div class="divida-datas">

<div class="divida-data">
<span>Data de início</span>
<strong>{{ $dataInicio??'-' }}</strong>
</div>

<div class="divida-data">
<span>Vencimento</span>
<strong>{{ $dataVencimento??'-' }}</strong>
</div>

</div>

@endif

<div class="divida-historico">

<div class="divida-historico-titulo">
<span style="color:var(--texto);font-weight:800;font-size:9px">Histórico de lançamentos</span>
<span>{{ count($historico) }} lançamento(s)</span>
</div>

@if(count($historico))

<div class="historico-lista">

@foreach($historico as $lancamento)

@php
if(is_array($lancamento)){
$tipoLancamento=$lancamento['tipo']??$lancamento['tipo_lancamento']??'';
$descricaoLancamento=$lancamento['descricao']??'Sem descrição';
$valorLancamento=$lancamento['valor']??0;
$dataLancamento=$lancamento['data']??null;
}else{
$tipoLancamento=$lancamento->tipo_lancamento??'';
$descricaoLancamento=$lancamento->descricao??'Sem descrição';
$valorLancamento=$lancamento->valor??0;
$dataLancamento=$lancamento->data_vencimento?->format('d/m/Y');
}
$ehAcrescimo=$tipoLancamento==='acrescimo';
@endphp

<div class="historico-item">

<div class="historico-icone {{ $ehAcrescimo?'acrescimo':'abatimento' }}">
<i class="bi {{ $ehAcrescimo?'bi-arrow-up':'bi-arrow-down' }}"></i>
</div>

<div class="historico-info">
<strong>{{ $descricaoLancamento }}</strong>
<span>{{ $dataLancamento??'-' }}</span>
</div>

<div class="historico-valor {{ $ehAcrescimo?'acrescimo':'abatimento' }}">
{{ $ehAcrescimo?'+':'-' }} {{ $formatarValor($valorLancamento) }}
</div>

</div>

@endforeach

</div>

@else

<div class="sem-historico">Nenhum lançamento registrado.</div>

@endif

</div>

<div class="divida-link-detalhes">
Ver detalhes da dívida
<i class="bi bi-arrow-right"></i>
</div>

</a>

@empty

<div class="vazio">
<i class="bi bi-check-circle"></i>
Nenhuma dívida em andamento.
</div>

@endforelse

</div>

</section>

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

</body>
</html>