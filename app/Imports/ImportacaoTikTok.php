<?php

namespace App\Imports;

use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToArray;

class ImportacaoTikTok implements ToArray
{
    public array $linhas = [];

    public function array(array $linhas): void
    {
        if (empty($linhas)) {
            $this->linhas = [];
            return;
        }

        $cabecalhos = array_shift($linhas);
        $produtos = Product::query()->with('variacoes')->get();

        $cabecalhosResultado = array_merge($cabecalhos, [
            'Produto encontrado',
            'SKU marketplace',
            'SKU variação',
            'Custo do produto',
            'Valor recebido',
            'Lucro'
        ]);

        $this->linhas = [$cabecalhosResultado];

        foreach ($linhas as $linha) {
            $dados = [];

            foreach ($cabecalhos as $indice => $cabecalho) {
                $dados[$cabecalho] = $linha[$indice] ?? null;
            }

            $produtoEncontrado = $this->buscarProduto($dados, $produtos);
            $valorRecebido = $this->encontrarValorRecebido($dados);
            $quantidade = $this->obterQuantidade($dados);
            $canceladoSemEntrega = $this->pedidoCanceladoSemEntrega($dados);

            $nomeProduto = 'Não encontrado';
            $skuMarketplace = '';
            $skuVariacao = '';
            $custo = null;

            if ($produtoEncontrado) {
                $nomeProduto = $produtoEncontrado['nome'];
                $skuMarketplace = $produtoEncontrado['sku'];
                $skuVariacao = $produtoEncontrado['sku_variacao'];

                if (!$canceladoSemEntrega && $produtoEncontrado['custo'] !== null) {
                    $custo = $produtoEncontrado['custo'] * $quantidade;
                }
            }

            $lucro = null;

            if ($valorRecebido !== null && $custo !== null) {
                $lucro = $valorRecebido - $custo;
            } elseif ($canceladoSemEntrega) {
                $custo = 0;
                $lucro = 0;
            }

            $this->linhas[] = array_merge($linha, [
                $nomeProduto,
                $skuMarketplace,
                $skuVariacao,
                $custo,
                $valorRecebido,
                $lucro
            ]);
        }
    }

    public function salvarPedidos(): array
    {
        if (count($this->linhas) < 2) {
            return [
                'criados' => 0,
                'atualizados' => 0,
                'itens' => 0,
                'ignorados' => 0,
            ];
        }

        $cabecalhos = $this->linhas[0];
        $linhasOriginais = array_slice($this->linhas, 1);
        $produtos = Product::query()->with('variacoes')->get();
        $pedidos = [];

        foreach ($linhasOriginais as $linha) {
            $dados = [];

            foreach ($cabecalhos as $indice => $cabecalho) {
                $dados[$cabecalho] = $linha[$indice] ?? null;
            }

            if ($this->normalizarTexto($this->obterValorCampo($dados, 'Tipo de transação')) !== 'pedido') {
                continue;
            }

            $pedidoExterno = trim((string) $this->obterValorCampo($dados, 'ID do pedido/ajuste'));

            if ($pedidoExterno === '') {
                continue;
            }

            $pedidos[$pedidoExterno][] = $dados;
        }

        $resultado = [
            'criados' => 0,
            'atualizados' => 0,
            'itens' => 0,
            'ignorados' => 0,
        ];

        foreach ($pedidos as $pedidoExterno => $linhasPedido) {
            try {
                $existente = Pedido::where('pedido_externo', $pedidoExterno)
                    ->where('origem', 'tiktok')
                    ->first();

                DB::transaction(function () use ($pedidoExterno, $linhasPedido, $produtos, &$resultado, $existente) {
                    $pedido = $this->salvarPedido($pedidoExterno, $linhasPedido, $produtos);

                    if ($existente) {
                        $resultado['atualizados']++;
                    } else {
                        $resultado['criados']++;
                    }

                    $resultado['itens'] += $pedido['itens'];
                });
            } catch (\Throwable $e) {
                $resultado['ignorados']++;

                Log::error('[TikTok] Erro ao salvar pedido', [
                    'pedido_externo' => $pedidoExterno,
                    'mensagem' => $e->getMessage(),
                    'arquivo' => $e->getFile(),
                    'linha' => $e->getLine(),
                ]);
            }
        }

        return $resultado;
    }

    private function salvarPedido(string $pedidoExterno, array $linhasPedido, $produtos): array
    {
        $primeiraLinha = $linhasPedido[0];
        $valorProdutos = 0;
        $valorRepasse = 0;
        $valorFrete = 0;
        $valorDesconto = 0;
        $itens = [];

        foreach ($linhasPedido as $linha) {
            $valorProdutos += $this->converterValor(
                $this->obterValorCampo($linha, 'Vendas líquidas dos produtos')
            ) ?? 0;

            $valorRepasse += $this->converterValor(
                $this->obterValorCampo($linha, 'Valor total a ser liquidado')
            ) ?? 0;

            $valorFrete += abs($this->converterValor(
                $this->obterValorCampo($linha, 'Custo líquido de frete')
            ) ?? 0);

            $valorDesconto += abs($this->converterValor(
                $this->obterValorCampo($linha, 'Descontos financiados pelo vendedor')
            ) ?? 0);

            $item = $this->montarItem($linha, $produtos);

            if (!$item) {
                continue;
            }

            $chave = $item['chave'];

            if (!isset($itens[$chave])) {
                $itens[$chave] = $item;
            } else {
                $itens[$chave]['quantidade'] += $item['quantidade'];
                $itens[$chave]['valor_total'] += $item['valor_total'];
                $itens[$chave]['custo'] += $item['custo'];
                $itens[$chave]['lucro'] += $item['lucro'];
            }
        }

        $custoTotal = array_sum(array_column($itens, 'custo'));
        $taxasMarketplace = $valorProdutos - $valorRepasse;
        $lucroBruto = $valorRepasse - $custoTotal;

        $statusMarketplace = $this->converterStatus(
            $this->obterValorCampo($primeiraLinha, 'Status')
        );

        $pedido = Pedido::firstOrNew([
            'pedido_externo' => $pedidoExterno,
        ]);

        $pedido->fill([
            'origem' => 'tiktok',
            'pedido_externo' => $pedidoExterno,
            'status' => $statusMarketplace === 'CANCELED' ? 'cancelado' : 'processado',
            'status_marketplace' => $statusMarketplace,
            'nome_cliente' => null,
            'usuario_cliente' => null,
            'valor_produtos' => round($valorProdutos, 2),
            'valor_frete' => round($valorFrete, 2),
            'valor_desconto' => round($valorDesconto, 2),
            'valor_total' => round($valorProdutos, 2),
            'taxas_marketplace' => round($taxasMarketplace, 2),
            'valor_repasse' => round($valorRepasse, 2),
            'transportadora' => 'TikTok Shop',
            'codigo_rastreio' => null,
            'endereco_entrega' => null,
            'dados_marketplace' => [
                'origem' => 'tiktok',
                'linhas' => $linhasPedido,
            ],
            'data_pedido' => $this->obterDataPedido($primeiraLinha),
            'custo_total' => round($custoTotal, 2),
            'lucro_bruto' => round($lucroBruto, 2),
        ]);

        $pedido->save();
        $pedido->itens()->delete();

        foreach ($itens as $item) {
            unset($item['chave']);
            $item['pedido_id'] = $pedido->id;
            PedidoItem::create($item);
        }

        return [
            'pedido' => $pedido,
            'itens' => count($itens),
        ];
    }

    private function montarItem(array $dados, $produtos): ?array
    {
        $nomeProdutoTikTok = trim((string) $this->obterValorCampo($dados, 'Nome do produto'));

        if ($nomeProdutoTikTok === '') {
            return null;
        }

        $nomeSkuTikTok = trim((string) $this->obterValorCampo($dados, 'Nome do SKU'));
        $idSkuTikTok = trim((string) $this->obterValorCampo($dados, 'ID do SKU'));
        $quantidade = $this->obterQuantidade($dados);
        $valorRecebido = $this->encontrarValorRecebido($dados) ?? 0;

        $subtotal = $this->converterValor(
            $this->obterValorCampo($dados, 'Subtotal do item antes dos descontos')
        ) ?? $valorRecebido;

        $precoUnitario = $quantidade > 0 ? $subtotal / $quantidade : $subtotal;
        $produtoEncontrado = $this->buscarProduto($dados, $produtos);

        $produtoId = null;
        $variacaoId = null;
        $nomeProduto = $nomeProdutoTikTok;
        $skuMarketplace = $nomeSkuTikTok;
        $nomeVariacao = $nomeSkuTikTok;
        $custoUnitario = 0;

        if ($produtoEncontrado) {
            $produtoId = $produtoEncontrado['produto_id'];
            $nomeProduto = $produtoEncontrado['nome'];
            $skuMarketplace = $produtoEncontrado['sku'];
            $nomeVariacao = $produtoEncontrado['sku_variacao'];
            $variacaoId = $produtoEncontrado['variacao_id'];
            $custoUnitario = $produtoEncontrado['custo'] ?? 0;
        }

        $canceladoSemEntrega = $this->pedidoCanceladoSemEntrega($dados);
        $custo = $canceladoSemEntrega ? 0 : $custoUnitario * $quantidade;
        $lucro = $valorRecebido - $custo;

        return [
            'chave' => ($idSkuTikTok ?: $nomeProdutoTikTok) . '|' . $nomeSkuTikTok,
            'marketplace_item_id' => $this->obterValorCampo($dados, 'ID do pedido/ajuste'),
            'marketplace_model_id' => $idSkuTikTok ?: null,
            'product_variation_id' => $variacaoId,
            'nome_produto' => $nomeProduto,
            'sku_marketplace' => $skuMarketplace,
            'variacao' => $nomeVariacao,
            'quantidade' => (int) $quantidade,
            'preco_unitario' => round($precoUnitario, 2),
            'valor_total' => round($valorRecebido, 2),
            'produto_id' => $produtoId,
            'custo' => round($custo, 2),
            'lucro' => round($lucro, 2),
            'dados_marketplace' => [
                'id_pedido' => $this->obterValorCampo($dados, 'ID do pedido/ajuste'),
                'id_sku' => $idSkuTikTok,
                'nome_produto_tiktok' => $nomeProdutoTikTok,
                'nome_sku_tiktok' => $nomeSkuTikTok,
                'quantidade' => $quantidade,
                'valor_total_liquidado' => $valorRecebido,
                'vendas_liquidas' => $this->converterValor(
                    $this->obterValorCampo($dados, 'Vendas líquidas dos produtos')
                ) ?? 0,
                'subtotal' => $subtotal,
                'status' => $this->obterValorCampo($dados, 'Status'),
                'linha_original' => $dados,
            ],
        ];
    }

    private function buscarProduto(array $dados, $produtos): ?array
    {
        $nomeProdutoTikTok = $this->normalizarTexto(
            $this->obterValorCampo($dados, 'Nome do produto')
        );

        $nomeSkuTikTok = $this->obterValorCampo($dados, 'Nome do SKU');

        if (!$nomeProdutoTikTok) {
            return null;
        }

        foreach ($this->nomesAlternativos() as $nomeTikTok => $configuracao) {
            if ($this->normalizarTexto($nomeTikTok) !== $nomeProdutoTikTok) {
                continue;
            }

            foreach ($produtos as $produto) {
                if ($this->normalizarTexto($produto->nome) !== $this->normalizarTexto($configuracao['produto'])) {
                    continue;
                }

                foreach ($produto->variacoes as $variacao) {
                    if ($this->normalizarTexto($variacao->nome) === $this->normalizarTexto($configuracao['variacao'])) {
                        return $this->dadosVariacao($produto, $variacao);
                    }
                }
            }
        }

        foreach ($produtos as $produto) {
            if ($this->normalizarTexto($produto->nome) !== $nomeProdutoTikTok) {
                continue;
            }

            if ($produto->variacoes->isNotEmpty()) {
                $variacao = $this->buscarVariacao($produto, $nomeSkuTikTok);
                return $variacao ? $this->dadosVariacao($produto, $variacao) : null;
            }

            return $this->dadosProduto($produto);
        }

        foreach ($produtos as $produto) {
            $nomeProduto = $this->normalizarTexto($produto->nome);

            if (!$nomeProduto) {
                continue;
            }

            if (str_contains($nomeProdutoTikTok, $nomeProduto) || str_contains($nomeProduto, $nomeProdutoTikTok)) {
                if ($produto->variacoes->isNotEmpty()) {
                    $variacao = $this->buscarVariacao($produto, $nomeSkuTikTok);

                    if ($variacao) {
                        return $this->dadosVariacao($produto, $variacao);
                    }

                    continue;
                }

                return $this->dadosProduto($produto);
            }
        }

        return null;
    }

    private function dadosProduto(Product $produto): array
    {
        return [
            'produto_id' => $produto->id,
            'nome' => $produto->nome,
            'sku' => $produto->sku ?? '',
            'sku_variacao' => '',
            'variacao_id' => null,
            'custo' => $this->obterCustoProduto($produto),
        ];
    }

    private function dadosVariacao(Product $produto, ProductVariation $variacao): array
    {
        $custo = $variacao->custo;

        if ($custo === null || $custo === '' || (float) $custo == 0) {
            $custo = $produto->preco_custo;
        }

        return [
            'produto_id' => $produto->id,
            'nome' => $produto->nome,
            'sku' => $produto->sku ?? '',
            'sku_variacao' => $variacao->sku ?? '',
            'variacao_id' => $variacao->id,
            'custo' => $this->converterValor($custo) ?? 0,
        ];
    }

    private function buscarVariacao(Product $produto, ?string $nomeSkuTikTok): ?ProductVariation
    {
        if (!$nomeSkuTikTok) {
            return null;
        }

        $skuTikTok = $this->normalizarSku($nomeSkuTikTok);

        if (!$skuTikTok) {
            return null;
        }

        foreach ($produto->variacoes as $variacao) {
            if (!$variacao || !$variacao->sku) {
                continue;
            }

            if ($this->normalizarSku($variacao->sku) === $skuTikTok) {
                return $variacao;
            }
        }

        return null;
    }

    private function nomesAlternativos(): array
    {
        return [
            'kit 7 pçs/lote isca camarão isca de pesca macia 9cm/6g isca artificial Soft Fluorescente' => [
                'produto' => 'kit 3/7 pçs/lote isca camarão isca de pesca macia 9cm/6g isca artificial Soft Fluorescente',
                'variacao' => '7 Unidades',
            ],
        ];
    }

    private function pedidoCanceladoSemEntrega(array $dados): bool
    {
        $valorLiquidado = $this->converterValor(
            $this->obterValorCampo($dados, 'Valor total a ser liquidado')
        );

        $vendasLiquidas = $this->converterValor(
            $this->obterValorCampo($dados, 'Vendas líquidas dos produtos')
        );

        $reembolsos = $this->converterValor(
            $this->obterValorCampo($dados, 'Reembolsos de produtos')
        );

        $dataEntrega = $this->obterValorCampo(
            $dados,
            'Data de entrega do pedido'
        );

        return ($valorLiquidado ?? 0) == 0
            && ($vendasLiquidas ?? 0) == 0
            && ($reembolsos ?? 0) < 0
            && (!$dataEntrega || trim($dataEntrega) === '/');
    }

    private function obterCustoProduto(Product $produto): ?float
    {
        if ($produto->preco_custo === null || $produto->preco_custo === '' || (float) $produto->preco_custo == 0) {
            return null;
        }

        return $this->converterValor($produto->preco_custo);
    }

    private function obterQuantidade(array $dados): float
    {
        $quantidade = $this->converterValor(
            $this->obterValorCampo($dados, 'Quantidade')
        );

        return $quantidade !== null && $quantidade > 0 ? $quantidade : 1;
    }

    private function obterDataPedido(array $dados): ?\Carbon\Carbon
    {
        $data = $this->obterValorCampo($dados, 'Data de criação do pedido');

        if (!$data) {
            $data = $this->obterValorCampo($dados, 'Data do demonstrativo');
        }

        if (!$data) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($data);
        } catch (\Throwable) {
            return null;
        }
    }

    private function converterStatus(?string $status): string
    {
        $status = $this->normalizarTexto($status);

        return match ($status) {
            'pago', 'pagos', 'paid' => 'PAID',
            'pendente', 'pending', 'processando', 'processing' => 'PROCESSED',
            'cancelado', 'cancelada', 'cancelled', 'canceled' => 'CANCELED',
            default => 'PROCESSED',
        };
    }

    private function encontrarValorRecebido(array $dados): ?float
    {
        return $this->converterValor(
            $this->obterValorCampo($dados, 'Valor total a ser liquidado')
        );
    }

    private function obterValorCampo(array $dados, string $campo): ?string
    {
        foreach ($dados as $nome => $valor) {
            if (trim((string) $nome) === $campo) {
                return $valor !== null ? trim((string) $valor) : null;
            }
        }

        return null;
    }

    private function converterValor($valor): ?float
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_numeric($valor)) {
            return (float) $valor;
        }

        $valor = trim((string) $valor);
        $valor = str_replace(['R$', 'BRL', ' '], '', $valor);

        if (str_contains($valor, ',') && str_contains($valor, '.')) {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        } elseif (str_contains($valor, ',')) {
            $valor = str_replace(',', '.', $valor);
        }

        return is_numeric($valor) ? (float) $valor : null;
    }

    private function normalizarSku(?string $texto): string
    {
        if (!$texto) {
            return '';
        }

        $texto = mb_strtolower(trim($texto));
        $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = preg_replace('/\s+/', '', $texto);

        return preg_replace('/[^a-z0-9]/', '', $texto);
    }

    private function normalizarTexto($texto): string
    {
        $texto = mb_strtolower(trim((string) $texto));

        if ($texto === '') {
            return '';
        }

        $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return preg_replace('/[^a-z0-9]/', '', $texto);
    }
}
