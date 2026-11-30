@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">Importação TikTok</h2>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ route('tiktok.importar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row align-items-end">
                    <div class="col-md-8">
                        <label class="form-label">Arquivo</label>
                        <input type="file" name="arquivo" class="form-control" accept=".xlsx,.xls,.csv,.txt" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-dark">Ler arquivo</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @isset($nomeArquivo)
        <div class="alert alert-success">
            Arquivo processado: <strong>{{ $nomeArquivo }}</strong><br>
            Arquivo lido com sucesso.<br>
            Total de vendas encontradas:
            <strong>{{ count($linhas) > 1 ? count($linhas) - 1 : 0 }}</strong>
        </div>
    @endisset

    @isset($linhas)
        @php
            $cabecalhos = $linhas[0] ?? [];
            $indiceProdutoTikTok = array_search('Nome do produto', $cabecalhos);
            $indiceSkuTikTok = array_search('Nome do SKU', $cabecalhos);
            $indicePedido = array_search('ID do pedido/ajuste', $cabecalhos);
            $indiceQuantidade = array_search('Quantidade', $cabecalhos);
            $indiceProduto = array_search('Produto encontrado', $cabecalhos);
            $indiceSkuMarketplace = array_search('SKU marketplace', $cabecalhos);
            $indiceSkuVariacao = array_search('SKU variação', $cabecalhos);
            $indiceCusto = array_search('Custo do produto', $cabecalhos);
            $indiceRecebido = array_search('Valor recebido', $cabecalhos);
            $indiceLucro = array_search('Lucro', $cabecalhos);

            $totalVendas = count($linhas) > 1 ? count($linhas) - 1 : 0;
            $totalRecebido = 0;
            $totalCusto = 0;
            $totalLucro = 0;
            $naoEncontrados = 0;

            foreach (array_slice($linhas, 1) as $linha) {
                if ($indiceRecebido !== false && isset($linha[$indiceRecebido]) && is_numeric($linha[$indiceRecebido])) {
                    $totalRecebido += (float) $linha[$indiceRecebido];
                }

                if ($indiceCusto !== false && isset($linha[$indiceCusto]) && is_numeric($linha[$indiceCusto])) {
                    $totalCusto += (float) $linha[$indiceCusto];
                }

                if ($indiceLucro !== false && isset($linha[$indiceLucro]) && is_numeric($linha[$indiceLucro])) {
                    $totalLucro += (float) $linha[$indiceLucro];
                }

                if ($indiceProduto !== false && ($linha[$indiceProduto] ?? '') === 'Não encontrado') {
                    $naoEncontrados++;
                }
            }
        @endphp

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <small class="text-muted">Vendas</small>
                        <h3>{{ $totalVendas }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <small class="text-muted">Total recebido</small>
                        <h3>R$ {{ number_format($totalRecebido, 2, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <small class="text-muted">Total de custos</small>
                        <h3>R$ {{ number_format($totalCusto, 2, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <small class="text-muted">Lucro</small>
                        <h3>R$ {{ number_format($totalLucro, 2, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
        </div>

        @if($naoEncontrados > 0)
            <div class="alert alert-warning">
                <strong>{{ $naoEncontrados }}</strong>
                produto(s) não foram encontrados no cadastro.
            </div>
        @endif

        <div class="card">
            <div class="card-header">Resultado da importação</div>
            <div class="card-body p-0">
                <div style="overflow:auto;">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID pedido/ajuste</th>
                                <th>Qtd.</th>
                                <th>Produto TikTok</th>
                                <th>Variação TikTok</th>
                                <th>Produto ERP</th>
                                <th>SKU marketplace</th>
                                <th>SKU variação</th>
                                <th>Custo</th>
                                <th>Valor recebido</th>
                                <th>Lucro</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(array_slice($linhas, 1) as $linha)
                                @php
                                    $pedido = $indicePedido !== false ? ($linha[$indicePedido] ?? '') : '';
                                    $quantidade = $indiceQuantidade !== false ? ($linha[$indiceQuantidade] ?? '') : '';
                                    $produtoTikTok = $indiceProdutoTikTok !== false ? ($linha[$indiceProdutoTikTok] ?? '') : '';
                                    $skuTikTok = $indiceSkuTikTok !== false ? ($linha[$indiceSkuTikTok] ?? '') : '';
                                    $produto = $indiceProduto !== false ? ($linha[$indiceProduto] ?? '') : '';
                                    $skuMarketplace = $indiceSkuMarketplace !== false ? ($linha[$indiceSkuMarketplace] ?? '') : '';
                                    $skuVariacao = $indiceSkuVariacao !== false ? ($linha[$indiceSkuVariacao] ?? '') : '';
                                    $custo = $indiceCusto !== false ? ($linha[$indiceCusto] ?? null) : null;
                                    $recebido = $indiceRecebido !== false ? ($linha[$indiceRecebido] ?? null) : null;
                                    $lucro = $indiceLucro !== false ? ($linha[$indiceLucro] ?? null) : null;
                                @endphp

                                <tr>
                                    <td>{{ $pedido ?: '-' }}</td>
                                    <td>{{ $quantidade ?: '-' }}</td>
                                    <td>{{ $produtoTikTok }}</td>
                                    <td>{{ $skuTikTok ?: '-' }}</td>
                                    <td class="{{ $produto === 'Não encontrado' ? 'text-danger fw-bold' : '' }}">
                                        {{ $produto }}
                                    </td>
                                    <td>{{ $skuMarketplace ?: '-' }}</td>
                                    <td>{{ $skuVariacao ?: '-' }}</td>
                                    <td>
                                        @if(is_numeric($custo))
                                            R$ {{ number_format($custo, 2, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="{{ is_numeric($recebido) && (float) $recebido == 0 ? 'text-danger fw-bold' : '' }}">
                                        @if(is_numeric($recebido))
                                            R$ {{ number_format($recebido, 2, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="fw-bold">
                                        @if(is_numeric($lucro))
                                            R$ {{ number_format($lucro, 2, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endisset
</div>
@endsection
