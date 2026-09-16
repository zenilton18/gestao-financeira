<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Dívidas | Gestão Financeira</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--fundo:#f5f7fb;--branco:#fff;--texto:#172033;--sec:#6b7280;--borda:#e8ebf1;--prim:#4f46e5;--verde:#16a34a;--vermelho:#dc2626;--laranja:#ea580c}
body{background:var(--fundo);color:var(--texto);font-family:Inter,sans-serif}
a{text-decoration:none;color:inherit}
.topo{background:#fff;border-bottom:1px solid var(--borda)}
.topo-conteudo{max-width:1100px;margin:auto;padding:14px 18px;display:flex;align-items:center;justify-content:space-between}
.marca{display:flex;align-items:center;gap:10px}
.icone{width:40px;height:40px;border-radius:12px;background:var(--prim);color:#fff;display:flex;align-items:center;justify-content:center}
.marca strong{display:block;font-size:14px;font-weight:800}
.marca span{display:block;color:var(--sec);font-size:10px;margin-top:2px}
.nova{background:var(--prim);color:#fff;padding:10px 13px;border-radius:10px;font-size:10px;font-weight:700}
.conteudo{max-width:1100px;margin:auto;padding:25px 16px 40px}
.cabecalho{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
.cabecalho h1{font-size:22px;font-weight:800}
.cabecalho p{color:var(--sec);font-size:11px;margin-top:4px}
.mensagem{background:#ecfdf3;color:var(--verde);border:1px solid #bbf7d0;padding:11px 13px;border-radius:10px;font-size:10px;font-weight:600;margin-bottom:16px}
.lista{display:grid;gap:12px}
.card{background:#fff;border:1px solid var(--borda);border-radius:16px;padding:17px}
.card-topo{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:15px}
.card-topo h2{font-size:14px;font-weight:800}
.card-topo span{display:block;color:var(--sec);font-size:9px;margin-top:4px}
.status{padding:5px 8px;border-radius:8px;background:#eef2ff;color:var(--prim);font-size:9px;font-weight:700}
.status.quitada{background:#ecfdf3;color:var(--verde)}
.valores{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:15px}
.valor{padding:11px;background:#f8f9fc;border-radius:10px}
.valor span{display:block;color:var(--sec);font-size:9px;margin-bottom:5px}
.valor strong{font-size:13px;font-weight:800}
.original strong{color:var(--prim)}
.pago strong{color:var(--verde)}
.juros strong{color:var(--laranja)}
.saldo strong{color:var(--vermelho)}
.progresso-topo{display:flex;justify-content:space-between;margin-bottom:7px}
.progresso-topo span{font-size:9px;color:var(--sec)}
.progresso-topo strong{font-size:9px}
.barra{height:7px;background:#edf0f5;border-radius:20px;overflow:hidden}
.barra div{height:100%;background:var(--verde);border-radius:20px}
.acoes{display:flex;justify-content:flex-end;margin-top:14px}
.botao{background:var(--prim);color:#fff;border-radius:9px;padding:9px 12px;font-size:9px;font-weight:700}
.vazio{background:#fff;border:1px solid var(--borda);border-radius:16px;padding:35px;text-align:center;color:var(--sec);font-size:11px}
@media(max-width:650px){
.valores{grid-template-columns:1fr 1fr}
.cabecalho{align-items:flex-start;gap:10px}
.nova{white-space:nowrap}
}
@media(max-width:400px){
.valores{grid-template-columns:1fr}
.cabecalho{display:block}
.nova{display:inline-block;margin-top:12px}
}
</style>
</head>
<body>

<header class="topo">
<div class="topo-conteudo">
<a href="{{ route('dashboard') }}" class="marca">
<div class="icone"><i class="bi bi-wallet2"></i></div>
<div>
<strong>Gestão Financeira</strong>
<span>Dívidas</span>
</div>
</a>
<a href="{{ route('dividas.create') }}" class="nova">
<i class="bi bi-plus-lg"></i> Nova dívida
</a>
</div>
</header>

<main class="conteudo">

<div class="cabecalho">
<div>
<h1>Dívidas</h1>
<p>Acompanhe pagamentos, juros e evolução das suas dívidas.</p>
</div>
</div>

@if(session('sucesso'))
<div class="mensagem">
<i class="bi bi-check-circle"></i> {{ session('sucesso') }}
</div>
@endif

@if($dividas->isEmpty())
<div class="vazio">
<i class="bi bi-receipt" style="font-size:25px"></i>
<p style="margin-top:8px">Nenhuma dívida cadastrada.</p>
</div>
@else

<div class="lista">

@foreach($dividas as $divida)

@php
$valor = (float) $divida->valor_original;
$pago = $divida->pago();
$juros = $divida->juros();
$saldo = $divida->saldo();
$percentual = $divida->percentualPago();
@endphp

<div class="card">

<div class="card-topo">
<div>
<h2>{{ $divida->nome }}</h2>
@if($divida->data_vencimento)
<span>Vencimento: {{ $divida->data_vencimento->format('d/m/Y') }}</span>
@endif
</div>

<div class="status {{ $divida->status === 'quitada' ? 'quitada' : '' }}">
{{ $divida->status === 'quitada' ? 'Quitada' : 'Em aberto' }}
</div>
</div>

<div class="valores">

<div class="valor original">
<span>Valor da dívida</span>
<strong>R$ {{ number_format($valor,2,',','.') }}</strong>
</div>

<div class="valor pago">
<span>Pago</span>
<strong>R$ {{ number_format($pago,2,',','.') }}</strong>
</div>

<div class="valor juros">
<span>Juros</span>
<strong>R$ {{ number_format($juros,2,',','.') }}</strong>
</div>

<div class="valor saldo">
<span>Saldo</span>
<strong>R$ {{ number_format($saldo,2,',','.') }}</strong>
</div>

</div>

<div class="progresso-topo">
<span>Evolução da dívida</span>
<strong>{{ $percentual }}%</strong>
</div>

<div class="barra">
<div style="width:{{ $percentual }}%"></div>
</div>

<div class="acoes">
<a href="{{ route('dividas.show',$divida) }}" class="botao">
<i class="bi bi-plus-lg"></i> Lançamento
</a>
</div>

</div>

@endforeach

</div>

@endif

</main>
</body>
</html>