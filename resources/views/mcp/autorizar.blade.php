<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Autorizar acesso — {{ config('app.name') }}</title>
    <style>
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:#f4f4f2; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color:#111; }
        .caixa { background:#fff; border:1px solid rgba(0,0,0,.1); border-radius:16px; padding:28px; max-width:420px; width:calc(100% - 32px); box-shadow:0 8px 30px rgba(0,0,0,.06); }
        h1 { font-size:1.25rem; margin:0 0 8px; }
        p { color:#555; line-height:1.5; margin:0 0 12px; }
        ul { margin:0 0 20px; padding-left:20px; color:#333; line-height:1.6; }
        .aviso { background:#f7f7f5; border-radius:10px; padding:10px 12px; font-size:.85rem; color:#555; margin-bottom:20px; word-break:break-all; }
        .botoes { display:flex; gap:10px; }
        form { flex:1; }
        button { width:100%; padding:12px; border-radius:10px; font-size:1rem; font-weight:600; cursor:pointer; border:1px solid #111; }
        .permitir { background:#111; color:#fff; }
        .negar { background:#fff; color:#111; }
    </style>
</head>
<body>
<div class="caixa">
    <h1>{{ $client->name }} quer acessar o {{ config('app.name') }}</h1>
    <p>Logado como <strong>{{ $user->name ?? $user->email }}</strong>. Se permitir, esse aplicativo poderá <strong>somente ler</strong>:</p>
    <ul>
        <li>resumo de vendas, lucro e anúncios</li>
        <li>contas a pagar e dívidas</li>
        <li>pedidos pendentes de envio</li>
    </ul>
    <p>Ele não consegue criar, alterar nem apagar nada.</p>
    @php($retorno = request()->query('redirect_uri', $client->redirect_uris[0] ?? null))
    @if ($retorno)
        <div class="aviso">Depois de permitir você volta para: {{ parse_url($retorno, PHP_URL_HOST) }}</div>
    @endif
    <div class="botoes">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button class="negar" type="submit">Negar</button>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button class="permitir" type="submit">Permitir</button>
        </form>
    </div>
</div>
</body>
</html>
