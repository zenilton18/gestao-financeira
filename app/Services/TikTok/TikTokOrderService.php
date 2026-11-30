<?php

namespace App\Services\TikTok;

use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TikTokOrderService
{
    public function prepararPrevia(array $linhas): array
    {
        if (count($linhas) < 2) {
            return [
                'pedidos' => [],
                'totais' => $this->totaisVazios(),
                'erros' => ['O arquivo não possui dados suficientes.'],
            ];
        }

        $cabecalho = array_map(fn($valor) => trim((string) $valor), $linhas[0]);
        $dados = array_slice($linhas, 1);
        $pedidos = [];
        $erros = [];

        foreach ($dados as $numeroLinha => $linha) {
            if (empty(array_filter($linha, fn($valor) => $valor !== null && $valor !== ''))) {
                continue;
            }

            $registro = $this->transformarLinha($cabecalho, $linha);

            if (empty($registro['pedido_externo'])) {
                continue;
            }

            $pedidos[$registro['pedido_externo']][] = $registro;
        }

        $previa = [];

        foreach ($pedidos as $pedidoExterno => $itens) {
            try {
                $previa[] = $this->calcularPedido($itens);
            } catch (\Throwable $e) {
                $erros[] = "Pedido {$pedidoExterno}: {$e->getMessage()}";

                Log::error('[TikTokOrderService] Erro ao preparar prévia', [
                    'pedido_externo' => $pedidoExterno,
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        return [
            'pedidos' => $previa,
            'totais' => $this->calcularTotaisPrevia($previa),
            'erros' => $erros,
        ];
    }

    public function confirmarImportacao(array $previa): array
    {
        $resultado = [
            'pedidos' => 0,
            'itens' => 0,
            'criados' => 0,
            'atualizados' => 0,
            'erros' => [],
        ];

        foreach ($previa['pedidos'] ?? [] as $dadosPedido) {
            try {
                $novo = !Pedido::where('pedido_externo', $dadosPedido['pedido_externo'])
                    ->where('origem', 'tiktok')
                    ->exists();

                $this->salvarPedido($dadosPedido);

                $resultado['pedidos']++;
                $resultado['itens'] += count($dadosPedido['itens'] ?? []);

                if ($novo) {
                    $resultado['criados']++;
                } else {
                    $resultado['atualizados']++;
                }
            } catch (\Throwable $e) {
                $resultado['erros'][] = [
                    'pedido' => $dadosPedido['pedido_externo'],
                    'erro' => $e->getMessage(),
                ];

                Log::error('[TikTokOrderService] Erro ao confirmar importação', [
                    'pedido_externo' => $dadosPedido['pedido_externo'],
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        return $resultado;
    }

    private function calcularPedido(array $itens): array
    {
        $primeiro = $itens[0];

        $vendasLiquidas = $this->somar($itens, 'vendas_liquidas_produtos');
        $subtotalProdutos = $this->somar($itens, 'subtotal_item_antes_descontos');
        $descontosVendedor = $this->somar($itens, 'descontos_financiados_vendedor');
        $reembolsosProdutos = $this->somar($itens, 'reembolsos_produtos');
        $custoLiquidoFrete = $this->somar($itens, 'custo_liquido_frete');
        $custoFrete = $this->somar($itens, 'custo_frete');
        $freteCliente = $this->somarFreteCliente($itens);
        $freteTikTok = $this->somar($itens, 'custo_frete_coberto_tiktok');
        $taxasImpostos = $this->somar($itens, 'taxas_impostos');
        $valorAjuste = $this->somar($itens, 'valor_ajuste');
        $pagamentoCliente = $this->somar($itens, 'pagamento_cliente');

        $liquidacaoCalculada = round(
            $vendasLiquidas
            + $custoLiquidoFrete
            + $taxasImpostos
            + $valorAjuste,
            2
        );

        $valorLiquidadoTikTok = $this->somar($itens, 'valor_total_liquidado');

        $diferencaLiquidacao = round(
            $valorLiquidadoTikTok - $liquidacaoCalculada,
            2
        );

        $dadosItens = [];

        foreach ($itens as $item) {
            $produto = null;
            $variacao = null;

            if (!empty($item['sku'])) {
                $variacao = ProductVariation::where('sku', $item['sku'])->first();

                if ($variacao) {
                    $produto = $variacao->produto;
                }

                if (!$produto) {
                    $produto = Product::where('sku', $item['sku'])->first();
                }
            }

            $quantidade = max(1, $item['quantidade']);
            $custoUnitario = (float) ($variacao?->custo ?? $produto?->preco_custo ?? 0);
            $custoTotal = round($custoUnitario * $quantidade, 2);

            $dadosItens[] = [
                'sku_id' => $item['sku_id'],
                'sku' => $item['sku'],
                'produto' => $item['produto'],
                'nome_sku' => $item['nome_sku'],
                'quantidade' => $quantidade,
                'vendas_liquidas' => $item['vendas_liquidas_produtos'],
                'valor_total_liquidado' => $item['valor_total_liquidado'],
                'produto_id' => $produto?->id,
                'product_variation_id' => $variacao?->id,
                'custo_unitario' => $custoUnitario,
                'custo_total' => $custoTotal,
                'lucro' => round(
                    ($item['valor_total_liquidado'] / max(1, $quantidade)) * $quantidade - $custoTotal,
                    2
                ),
                'encontrado' => (bool) $produto,
                'dados_marketplace' => $item,
            ];
        }

        $custoTotal = round(array_sum(array_column($dadosItens, 'custo_total')), 2);
        $lucro = round($valorLiquidadoTikTok - $custoTotal, 2);

        $margem = $valorLiquidadoTikTok != 0
            ? round(($lucro / $valorLiquidadoTikTok) * 100, 2)
            : 0;

        return [
            'pedido_externo' => $primeiro['pedido_externo'],
            'status' => $primeiro['status'],
            'data_pedido' => $primeiro['data_criacao'],
            'data_entrega' => $primeiro['data_entrega_pedido'],
            'nome_cliente' => $primeiro['nome_cliente'],
            'usuario_cliente' => $primeiro['usuario_cliente'],
            'pagamento_cliente' => round($pagamentoCliente, 2),
            'subtotal_produtos' => round($subtotalProdutos, 2),
            'vendas_liquidas_produtos' => round($vendasLiquidas, 2),
            'descontos_vendedor' => round($descontosVendedor, 2),
            'reembolsos_produtos' => round($reembolsosProdutos, 2),
            'frete_cliente' => round($freteCliente, 2),
            'custo_liquido_frete' => round($custoLiquidoFrete, 2),
            'custo_frete' => round($custoFrete, 2),
            'frete_coberto_tiktok' => round($freteTikTok, 2),
            'taxas_impostos' => round($taxasImpostos, 2),
            'valor_ajuste' => round($valorAjuste, 2),
            'liquidacao_calculada' => $liquidacaoCalculada,
            'valor_liquidado_tiktok' => round($valorLiquidadoTikTok, 2),
            'diferenca_liquidacao' => $diferencaLiquidacao,
            'conferencia_ok' => abs($diferencaLiquidacao) < 0.01,
            'custo_total' => $custoTotal,
            'lucro' => $lucro,
            'margem' => $margem,
            'itens' => $dadosItens,
            'dados_marketplace' => [
                'tipo_transacao' => $primeiro['tipo_transacao'],
                'id_demonstrativo' => $primeiro['id_demonstrativo'],
                'id_pagamento' => $primeiro['id_pagamento'],
                'moeda' => $primeiro['moeda'],
                'transportadora' => $primeiro['opcao_entrega'],
                'taxas' => [
                    'taxa_comissao_plataforma' => $this->somar($itens, 'taxa_comissao_plataforma'),
                    'taxas_servico' => $this->somar($itens, 'taxas_servico'),
                    'taxa_servico_sfp' => $this->somar($itens, 'taxa_servico_sfp'),
                    'taxa_item_vendido' => $this->somar($itens, 'taxa_item_vendido'),
                    'impostos' => $this->somar($itens, 'impostos'),
                    'icms_difal' => $this->somar($itens, 'icms_difal'),
                    'multa_icms' => $this->somar($itens, 'multa_icms'),
                    'comissoes_afiliados' => $this->somar($itens, 'comissoes_afiliados'),
                    'comissao_criadores' => $this->somar($itens, 'comissao_criadores'),
                    'comissao_agencias' => $this->somar($itens, 'comissao_agencias'),
                    'taxa_gmv_max' => $this->somar($itens, 'taxa_gmv_max'),
                ],
                'frete' => [
                    'taxa_envio_cliente_antes_desconto' => $this->somar($itens, 'taxa_envio_cliente_antes_desconto'),
                    'desconto_envio_vendedor' => $this->somar($itens, 'desconto_envio_vendedor'),
                    'desconto_envio_tiktok' => $this->somar($itens, 'desconto_envio_tiktok'),
                ],
                'dados_linhas' => $itens,
            ],
        ];
    }

    private function salvarPedido(array $dados): Pedido
    {
        return DB::transaction(function () use ($dados) {
            $pedido = Pedido::firstOrNew([
                'pedido_externo' => $dados['pedido_externo'],
            ]);

            $pedido->origem = 'tiktok';
            $pedido->status_marketplace = $dados['status'];
            $pedido->nome_cliente = $dados['nome_cliente'];
            $pedido->usuario_cliente = $dados['usuario_cliente'];
            $pedido->valor_total = $dados['pagamento_cliente'];
            $pedido->valor_produtos = $dados['vendas_liquidas_produtos'];
            $pedido->valor_frete = $dados['frete_cliente'];
            $pedido->valor_desconto = abs($dados['descontos_vendedor']);
            $pedido->taxas_marketplace = abs($dados['taxas_impostos']);
            $pedido->valor_repasse = $dados['valor_liquidado_tiktok'];
            $pedido->custo_total = $dados['custo_total'];
            $pedido->lucro_bruto = $dados['lucro'];
            $pedido->transportadora = $dados['dados_marketplace']['transportadora'] ?? null;
            $pedido->codigo_rastreio = $dados['dados_marketplace']['dados_linhas'][0]['id_pagamento'] ?? null;
            $pedido->data_pedido = $dados['data_pedido'];

            $pedido->dados_marketplace = $dados['dados_marketplace'];

            $pedido->endereco_entrega = [];

            $pedido->save();

            $pedido->itens()->delete();

            foreach ($dados['itens'] as $item) {
                PedidoItem::create([
                    'pedido_id' => $pedido->id,
                    'marketplace_item_id' => $item['sku_id'],
                    'marketplace_model_id' => $item['sku_id'],
                    'product_variation_id' => $item['product_variation_id'],
                    'nome_produto' => $item['produto'],
                    'sku_marketplace' => $item['sku'],
                    'variacao' => $item['nome_sku'],
                    'quantidade' => $item['quantidade'],
                    'preco_unitario' => $item['vendas_liquidas'] / max(1, $item['quantidade']),
                    'valor_total' => $item['vendas_liquidas'],
                    'produto_id' => $item['produto_id'],
                    'custo' => $item['custo_total'],
                    'lucro' => round($item['vendas_liquidas'] - $item['custo_total'], 2),
                    'dados_marketplace' => $item['dados_marketplace'],
                ]);
            }

            return $pedido;
        });
    }

    private function transformarLinha(array $cabecalho, array $linha): array
    {
        $registro = [];

        foreach ($cabecalho as $indice => $nome) {
            if ($nome === '') {
                continue;
            }

            $registro[$nome] = $linha[$indice] ?? null;
        }

        return [
            'pedido_externo' => $this->valor($registro, 'ID do pedido/ajuste'),
            'id_demonstrativo' => $this->valor($registro, 'ID do demonstrativo'),
            'id_pagamento' => $this->valor($registro, 'ID do pagamento'),
            'status' => $this->valor($registro, 'Status'),
            'moeda' => $this->valor($registro, 'Moeda'),
            'tipo_transacao' => $this->valor($registro, 'Tipo de transação'),
            'sku_id' => $this->valor($registro, 'ID do SKU'),
            'sku' => $this->valor($registro, 'Nome do SKU'),
            'nome_sku' => $this->valor($registro, 'Nome do SKU'),
            'produto' => $this->valor($registro, 'Nome do produto'),
            'quantidade' => $this->numeroInteiro($registro['Quantidade'] ?? 0),
            'data_criacao' => $this->data($registro['Data de criação do pedido'] ?? null),
            'data_entrega_pedido' => $this->data($registro['Data de entrega do pedido'] ?? null),
            'valor_total_liquidado' => $this->numero($registro['Valor total a ser liquidado'] ?? 0),
            'vendas_liquidas_produtos' => $this->numero($registro['Vendas líquidas dos produtos'] ?? 0),
            'subtotal_item_antes_descontos' => $this->numero($registro['Subtotal do item antes dos descontos'] ?? 0),
            'descontos_financiados_vendedor' => $this->numero($registro['Descontos financiados pelo vendedor'] ?? 0),
            'reembolsos_produtos' => $this->numero($registro['Reembolsos de produtos'] ?? 0),
            'custo_liquido_frete' => $this->numero($registro['Custo líquido de frete'] ?? 0),
            'custo_frete' => $this->numero($registro['Custo do frete'] ?? 0),
            'taxa_envio_cliente_antes_desconto' => $this->numero($registro['Taxa de frete paga pelo cliente'] ?? 0),
            'custo_frete_coberto_tiktok' => $this->numero($registro['Custo de frete coberto pelo TikTok Shop'] ?? 0),
            'custo_frete_devolucao' => $this->numero($registro['Custo de frete para devoluções'] ?? 0),
            'reembolso_taxa_devolucao' => $this->numero($registro['Reembolso da taxa de devolução'] ?? 0),
            'taxas_impostos' => $this->numero($registro['Taxas e impostos'] ?? 0),
            'taxa_comissao_plataforma' => $this->numero($registro['Tarifa de comissão da plataforma'] ?? 0),
            'taxas_servico' => $this->numero($registro['Taxas de serviço'] ?? 0),
            'taxa_servico_sfp' => $this->numero($registro['Taxa de serviço do SFP'] ?? 0),
            'taxa_item_vendido' => $this->numero($registro['Taxa por item vendido'] ?? 0),
            'impostos' => $this->numero($registro['Impostos'] ?? 0),
            'icms_difal' => $this->numero($registro['ICMS DIFAL'] ?? 0),
            'multa_icms' => $this->numero($registro['Multa de ICMS'] ?? 0),
            'comissoes_afiliados' => $this->numero($registro['Comissões de afiliados'] ?? 0),
            'comissao_criadores' => $this->numero($registro['Comissão paga aos criadores'] ?? 0),
            'comissao_agencias' => $this->numero($registro['Comissão paga às agências parceiras'] ?? 0),
            'taxa_gmv_max' => $this->numero($registro['Taxa de anúncio de GMV Max'] ?? 0),
            'valor_ajuste' => $this->numero($registro['Valor do ajuste'] ?? 0),
            'motivo_ajuste' => $this->valor($registro, 'Motivo do ajuste'),
            'id_pedido_relacionado' => $this->valor($registro, 'ID do pedido relacionado'),
            'deposito_comissao_afiliado' => $this->numero($registro['Depósito de comissão de afiliado'] ?? 0),
            'reembolso_comissao_afiliado' => $this->numero($registro['Reembolso de comissão de afiliado'] ?? 0),
            'pagamento_cliente' => $this->numero($registro['Pagamento do cliente'] ?? 0),
            'reembolso_cliente' => $this->numero($registro['Reembolso do cliente'] ?? 0),
            'desconto_cupom_vendedor' => $this->numero($registro['Desconto de cupom cofinanciado pelo vendedor'] ?? 0),
            'reembolso_desconto_cupom_vendedor' => $this->numero($registro['Reembolso de desconto do cupom cofinanciado pelo vendedor'] ?? 0),
            'desconto_plataforma' => $this->numero($registro['Desconto da plataforma'] ?? 0),
            'reembolso_desconto_plataforma' => $this->numero($registro['Reembolso do desconto da plataforma'] ?? 0),
            'desconto_cupom_plataforma' => $this->numero($registro['Desconto de cupom cofinanciado pela plataforma'] ?? 0),
            'reembolso_desconto_cupom_plataforma' => $this->numero($registro['Reembolso de desconto do cupom cofinanciado pela plataforma'] ?? 0),
            'desconto_envio_vendedor' => $this->numero($registro['Desconto na taxa de envio do vendedor'] ?? 0),
            'desconto_envio_tiktok' => $this->numero($registro['Desconto na taxa de envio do TikTok Shop para o cliente'] ?? 0),
            'peso_estimado' => $this->numero($registro['Peso estimado do pacote cobrável'] ?? 0),
            'peso_cobravel' => $this->numero($registro['Peso da embalagem cobrável'] ?? 0),
            'metodo_coleta' => $this->valor($registro, 'Método de coleta'),
            'opcao_entrega' => $this->valor($registro, 'Opção de entrega'),
        ];
    }

    private function calcularTotaisPrevia(array $pedidos): array
    {
        return [
            'quantidade_pedidos' => count($pedidos),
            'quantidade_itens' => array_sum(array_map(fn($pedido) => count($pedido['itens']), $pedidos)),
            'vendas_liquidas' => round(array_sum(array_column($pedidos, 'vendas_liquidas_produtos')), 2),
            'frete' => round(array_sum(array_column($pedidos, 'frete_cliente')), 2),
            'taxas' => round(array_sum(array_column($pedidos, 'taxas_impostos')), 2),
            'valor_liquidado' => round(array_sum(array_column($pedidos, 'valor_liquidado_tiktok')), 2),
            'custo' => round(array_sum(array_column($pedidos, 'custo_total')), 2),
            'lucro' => round(array_sum(array_column($pedidos, 'lucro')), 2),
        ];
    }

    private function totaisVazios(): array
    {
        return [
            'quantidade_pedidos' => 0,
            'quantidade_itens' => 0,
            'vendas_liquidas' => 0,
            'frete' => 0,
            'taxas' => 0,
            'valor_liquidado' => 0,
            'custo' => 0,
            'lucro' => 0,
        ];
    }

    private function somar(array $itens, string $campo): float
    {
        return round(array_sum(array_map(
            fn($item) => (float) ($item[$campo] ?? 0),
            $itens
        )), 2);
    }

    private function somarFreteCliente(array $itens): float
    {
        return round(array_sum(array_map(
            fn($item) =>
                ($item['taxa_envio_cliente_antes_desconto'] ?? 0)
                + ($item['desconto_envio_vendedor'] ?? 0)
                + ($item['desconto_envio_tiktok'] ?? 0),
            $itens
        )), 2);
    }

    private function valor(array $dados, string $campo): ?string
    {
        $valor = $dados[$campo] ?? null;

        if ($valor === null) {
            return null;
        }

        $valor = trim((string) $valor);

        return $valor !== '' && $valor !== '/' ? $valor : null;
    }

    private function numero($valor): float
    {
        if ($valor === null || $valor === '') {
            return 0;
        }

        $valor = trim((string) $valor);
        $valor = str_replace(['BRL', 'R$', ' '], '', $valor);

        if (str_contains($valor, ',')) {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }

        return (float) $valor;
    }

    private function numeroInteiro($valor): int
    {
        return $valor === null || $valor === '' ? 0 : (int) $valor;
    }

    private function data($valor): ?string
    {
        if (empty($valor) || $valor === '/') {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($valor)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }
}