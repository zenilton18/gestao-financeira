@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Importar produtos</h1>
        <p class="text-muted mb-0">
            Liga os produtos de cada conta ao catálogo pelo <strong>SKU do vendedor</strong>.
            Use o mesmo SKU do vendedor em todas as contas para o produto virar um só.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    @if ($r = session('resultado'))
        <div class="alert alert-success">
            <strong><i class="bi bi-check2-circle"></i> Conta {{ session('lojaResultado') }}: {{ $r['variacoes'] }} variações lidas.</strong>
            <ul class="mb-0 mt-2 small">
                <li>{{ $r['vinculos_novos'] }} vínculo(s) novo(s) com o catálogo</li>
                <li>{{ $r['variacoes_novas'] }} variação(ões) e {{ $r['produtos_novos'] }} produto(s) novo(s)</li>
                <li>{{ $r['juntadas'] }} variação(ões) repetida(s) juntada(s)</li>
                <li>{{ $r['fotos'] }} foto(s) baixada(s)</li>
                <li>{{ $r['pedidos_recalculados'] }} pedido(s) sem custo recalculado(s)</li>
            </ul>
            @if ($r['sem_sku_vendedor'] > 0)
                <div class="mt-2 text-warning-emphasis">
                    <i class="bi bi-exclamation-triangle"></i>
                    {{ $r['sem_sku_vendedor'] }} variação(ões) sem SKU do vendedor no TikTok: não dá para juntar com as outras contas.
                </div>
            @endif
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('tiktok-shop.importar-produtos.enviar') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4 col-lg-3">
                    <label for="loja_id" class="form-label fw-semibold">Conta do TikTok</label>
                    <select id="loja_id" name="loja_id" class="form-select" required>
                        <option value="">— escolha —</option>
                        @foreach ($lojas as $loja)
                            <option value="{{ $loja->id }}" @selected(old('loja_id') == $loja->id)>{{ $loja->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8 col-lg-5">
                    <label for="arquivos" class="form-label fw-semibold">Arquivo .zip (ou planilhas .xlsx)</label>
                    <input type="file" id="arquivos" name="arquivos[]" accept=".zip,.xlsx" multiple class="form-control" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> Importar produtos</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body small text-muted">
            <strong class="text-body">Como baixar a planilha no Seller Center</strong>
            <ol class="mb-0 mt-2">
                <li>Produtos → Gerenciar produtos → <strong>Ações em massa</strong> → <strong>Editar produtos</strong></li>
                <li><strong>Selecionar os produtos</strong> → marque todos → Confirmar seleção</li>
                <li>Modelo <strong>"Todas as informações"</strong> → <strong>Gerar modelo</strong></li>
                <li>Em "Histórico de downloads", clique em <strong>Baixar</strong> e envie o .zip aqui</li>
            </ol>
        </div>
    </div>
</div>
@endsection
