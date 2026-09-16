<!DOCTYPE html>

<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>{{ $divida->nome }} | Dívida</title>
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
--sombra:0 4px 15px rgba(15,23,42,.04)
}
body{background:var(--fundo);color:var(--texto);font-family:Inter,sans-serif;min-height:100vh;padding-bottom:30px}
a{color:inherit;text-decoration:none}
.topo{background:var(--branco);border-bottom:1px solid var(--borda)}
.topo-conteudo{max-width:900px;margin:auto;padding:12px 16px;display:flex;align-items:center;gap:12px}
.voltar{width:36px;height:36px;border:1px solid var(--borda);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--sec)}
.topo-titulo{min-width:0}
.topo-titulo strong{display:block;font-size:13px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.topo-titulo span{display:block;color:var(--sec);font-size:9px;margin-top:3px}
.conteudo{max-width:900px;margin:auto;padding:18px 16px}
.alertas{margin-bottom:12px}
.alerta{padding:10px 12px;border-radius:10px;font-size:10px;font-weight:600}
.alerta-sucesso{background:var(--verde-clara);color:var(--verde);border:1px solid #bbf7d0}
.alerta-erro{background:var(--vermelho-clara);color:var(--vermelho);border:1px solid #fecaca}
.cabecalho{margin-bottom:14px}
.cabecalho h1{font-size:21px;font-weight:800;letter-spacing:-.4px}
.cabecalho p{color:var(--sec);font-size:10px;margin-top:4px}
.resumo{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:14px}
.card{background:var(--branco);border:1px solid var(--borda);border-radius:14px;padding:13px;box-shadow:var(--sombra)}
.card-label{color:var(--sec);font-size:8px;font-weight:600}
.card-valor{font-size:14px;font-weight:800;margin-top:7px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.card.original .card-valor{color:var(--prim)}
.card.pago .card-valor{color:var(--verde)}
.card.juros .card-valor{color:var(--laranja)}
.card.real .card-valor{color:var(--prim)}
.card.saldo .card-valor{color:var(--vermelho)}
.progresso-card{background:var(--branco);border:1px solid var(--borda);border-radius:14px;padding:14px;margin-bottom:14px;box-shadow:var(--sombra)}
.progresso-topo{display:flex;align-items:center;justify-content:space-between;margin-bottom:7px}
.progresso-topo span{font-size:9px;color:var(--sec)}
.progresso-topo strong{font-size:10px;color:var(--verde)}
.barra{height:7px;background:#edf0f5;border-radius:20px;overflow:hidden}
.barra-preenchida{height:100%;background:var(--verde);border-radius:20px}
.progresso-info{display:flex;justify-content:space-between;margin-top:7px;color:var(--sec);font-size:8px}
.grid{display:grid;grid-template-columns:minmax(0,1fr) 1.2fr;gap:14px;align-items:start}
.secao{background:var(--branco);border:1px solid var(--borda);border-radius:15px;padding:15px;box-shadow:var(--sombra);margin-bottom:14px}
.secao-titulo{font-size:13px;font-weight:800;margin-bottom:12px}
.formulario{display:flex;flex-direction:column;gap:10px}
.campo{display:flex;flex-direction:column;gap:5px}
.campo label{font-size:9px;font-weight:700;color:var(--sec)}
.campo input,.campo select{width:100%;height:39px;border:1px solid var(--borda);border-radius:9px;padding:0 10px;background:#fff;color:var(--texto);font-family:inherit;font-size:10px;outline:none}
.campo input:focus,.campo select:focus{border-color:#a5b4fc;box-shadow:0 0 0 3px var(--prim-clara)}
.botao{width:100%;height:40px;border:0;border-radius:9px;background:var(--prim);color:#fff;font-family:inherit;font-size:10px;font-weight:800;cursor:pointer}
.erro-campo{color:var(--vermelho);font-size:8px}
.lista{display:flex;flex-direction:column;gap:8px}
.lancamento{border:1px solid var(--borda);border-radius:11px;padding:11px;display:flex;align-items:center;gap:10px}
.lancamento-icone{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.lancamento-icone.acrescimo{background:var(--laranja-clara);color:var(--laranja)}
.lancamento-icone.abatimento{background:var(--verde-clara);color:var(--verde)}
.lancamento-info{flex:1;min-width:0}
.lancamento-info strong{display:block;font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lancamento-info span{display:block;color:var(--sec);font-size:8px;margin-top:3px}
.lancamento-valor{text-align:right;white-space:nowrap}
.lancamento-valor strong{display:block;font-size:10px}
.lancamento-valor.acrescimo strong{color:var(--laranja)}
.lancamento-valor.abatimento strong{color:var(--verde)}
.lancamento-valor span{display:block;color:var(--sec);font-size:7px;margin-top:3px}
.vazio{border:1px dashed var(--borda);border-radius:11px;padding:22px;text-align:center;color:var(--sec);font-size:9px}
.vazio i{display:block;font-size:22px;margin-bottom:6px}
.informacao{background:#f8fafc;border-radius:10px;padding:10px;margin-top:10px;color:var(--sec);font-size:8px;line-height:1.5}
.informacao strong{color:var(--texto)}
@media(max-width:750px){
.resumo{grid-template-columns:repeat(2,1fr)}
.card.real{grid-column:span 2}
.grid{grid-template-columns:1fr}
}
@media(max-width:430px){
.resumo{grid-template-columns:repeat(2,1fr)}
.card{padding:11px}
.card-valor{font-size:13px}
}
</style>
</head>
<body>

<header class="topo">
<div class="topo-conteudo">
<a href="{{ route('dividas.index') }}" class="voltar">
<i class="bi bi-arrow-left"></i>
</a>
<div class="topo-titulo">
<strong>{{ $divida->nome }}</strong>
<span>Detalhes da dívida</span>
</div>
</div>
</header>

<main class="conteudo">

@if(session('sucesso'))

<div class="alertas">
<div class="alerta alerta-sucesso">
<i class="bi bi-check-circle"></i> {{ session('sucesso') }}
</div>
</div>
@endif

@if($errors->any())

<div class="alertas">
<div class="alerta alerta-erro">
<i class="bi bi-exclamation-circle"></i> {{ $errors->first() }}
</div>
</div>
@endif

<div class="cabecalho">
<h1>{{ $divida->nome }}</h1>
<p>{{ $divida->descricao ?: 'Sem descrição' }}</p>
</div>

<div class="resumo">

<div class="card original">
<div class="card-label">Valor da dívida</div>
<div class="card-valor">R$ {{ number_format($valorOriginal,2,',','.') }}</div>
</div>

<div class="card pago">
<div class="card-label">Valor pago</div>
<div class="card-valor">R$ {{ number_format($pago,2,',','.') }}</div>
</div>

<div class="card juros">
<div class="card-label">Gasto com juros</div>
<div class="card-valor">R$ {{ number_format($juros,2,',','.') }}</div>
</div>

<div class="card real">
<div class="card-label">Valor já gasto</div>
<div class="card-valor">R$ {{ number_format($valorGasto,2,',','.') }}</div>
</div>

<div class="card saldo">
<div class="card-label">Saldo da dívida</div>
<div class="card-valor">R$ {{ number_format($saldo,2,',','.') }}</div>
</div>

</div>

<div class="progresso-card">
<div class="progresso-topo">
<span>Evolução do pagamento</span>
<strong>{{ $percentualPago }}%</strong>
</div>

<div class="barra">
<div class="barra-preenchida" style="width:{{ $percentualPago }}%"></div>
</div>

<div class="progresso-info">
<span>Pago: R$ {{ number_format($pago,2,',','.') }}</span>
<span>Restante: R$ {{ number_format($saldo,2,',','.') }}</span>
</div>
</div>

<div class="grid">

<section class="secao">

<div class="secao-titulo">Novo lançamento</div>

<form method="POST" action="{{ route('dividas.adicionarLancamento',$divida) }}" class="formulario">
@csrf

<div class="campo">
<label for="tipo_lancamento">Tipo</label>
<select name="tipo_lancamento" id="tipo_lancamento" required>
<option value="abatimento" {{ old('tipo_lancamento')==='abatimento'?'selected':'' }}>Pagamento</option>
<option value="acrescimo" {{ old('tipo_lancamento')==='acrescimo'?'selected':'' }}>Acréscimo / Juros</option>
</select>
</div>

<div class="campo">
<label for="valor">Valor</label>
<input type="number" name="valor" id="valor" step="0.01" min="0.01" value="{{ old('valor') }}" placeholder="0,00" required>
@error('valor')
<div class="erro-campo">{{ $message }}</div>
@enderror
</div>

<div class="campo">
<label for="descricao">Descrição</label>
<input type="text" name="descricao" id="descricao" value="{{ old('descricao') }}" placeholder="Ex.: Juros por atraso" required>
</div>

<div class="campo">
<label for="data_vencimento">Data</label>
<input type="date" name="data_vencimento" id="data_vencimento" value="{{ old('data_vencimento',now()->format('Y-m-d')) }}" required>
</div>

<button type="submit" class="botao">
<i class="bi bi-plus-lg"></i> Registrar lançamento
</button>

</form>

<div class="informacao">
<strong>Juros não reduzem a dívida.</strong><br>
O pagamento reduz o saldo da dívida. Os juros são um gasto adicional e entram apenas no cálculo do valor já gasto.
</div>

</section>

<section class="secao">

<div class="secao-titulo">Histórico de lançamentos</div>

@if($lancamentos->count())

<div class="lista">

@foreach($lancamentos as $lancamento)

@php
$ehAcrescimo=$lancamento->tipo_lancamento==='acrescimo';
@endphp

<div class="lancamento">

<div class="lancamento-icone {{ $ehAcrescimo?'acrescimo':'abatimento' }}">
<i class="bi {{ $ehAcrescimo?'bi-arrow-up':'bi-arrow-down' }}"></i>
</div>

<div class="lancamento-info">
<strong>{{ $lancamento->descricao }}</strong>
<span>{{ $lancamento->data_vencimento?->format('d/m/Y') }}</span>
</div>

<div class="lancamento-valor {{ $ehAcrescimo?'acrescimo':'abatimento' }}">
<strong>{{ $ehAcrescimo?'+':'-' }} R$ {{ number_format((float)$lancamento->valor,2,',','.') }}</strong>
<span>{{ $ehAcrescimo?'Juros / acréscimo':'Pagamento' }}</span>
</div>

</div>

@endforeach

</div>

@else

<div class="vazio">
<i class="bi bi-receipt"></i>
Nenhum lançamento registrado.
</div>

@endif

</section>

</div>

</main>

</body>
</html>
