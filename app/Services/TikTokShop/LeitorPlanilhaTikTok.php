<?php

namespace App\Services\TikTokShop;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Lê a planilha exportada do Seller Center do TikTok Shop
 * (extrato de valores a liberar / liquidados) e devolve os pedidos.
 */
class LeitorPlanilhaTikTok
{
    /** Coluna da planilha => chave usada no sistema */
    private const COLUNAS = [
        'tipo de transacao' => 'tipo',
        'id do pedido/ajuste' => 'pedido',
        'data de criacao do pedido' => 'data_pedido',
        'valor estimado a ser liquidado' => 'valor_receber',
        'valor total a ser liquidado' => 'valor_receber',
        'hora estimada de liquidacao' => 'previsao',
        'motivos de nao liquidacao' => 'situacao',
        'id do sku' => 'sku_id',
        'quantidade' => 'quantidade',
        'nome do produto' => 'produto',
        'nome do sku' => 'variacao',
        'vendas liquidas dos produtos' => 'venda_liquida',
        'subtotal do item antes dos descontos' => 'subtotal',
        'descontos financiados pelo vendedor' => 'desconto_vendedor',
        'reembolsos de produtos' => 'reembolso',
        'custo liquido de frete' => 'frete',
        'taxas e impostos' => 'taxas_total',
        'tarifa de comissao da plataforma' => 'comissao',
        'taxas de servico' => 'taxa_servico',
        'impostos' => 'impostos',
        'comissoes de afiliados' => 'comissao_afiliado',
        'pagamento do cliente' => 'pago_cliente',
        // só no extrato de liquidados (pedidos já pagos)
        'status' => 'status_extrato',
        'data do demonstrativo' => 'data_liquidacao',
    ];

    public const A_LIBERAR = 'a_liberar';
    public const LIQUIDADO = 'liquidado';

    private const NUMERICOS = [
        'valor_receber', 'quantidade', 'venda_liquida', 'subtotal', 'desconto_vendedor',
        'reembolso', 'frete', 'taxas_total', 'comissao', 'taxa_servico', 'impostos',
        'comissao_afiliado', 'pago_cliente',
    ];

    /**
     * @return array{pedidos: array<int, array>, totais: array<string, float>}
     */
    public function ler(string $caminhoArquivo): array
    {
        // O extrato "a liberar" tem uma aba só; o de liquidados tem várias
        // (Detalhes do pedido, Extratos, Pagamentos...). Usa a primeira aba com cabeçalho de pedidos.
        $linhas = [];
        $indiceCabecalho = null;

        foreach (IOFactory::load($caminhoArquivo)->getWorksheetIterator() as $aba) {
            $linhas = $aba->toArray(null, false, false);
            $indiceCabecalho = $this->acharLinhaCabecalho($linhas);

            if ($indiceCabecalho !== null) {
                break;
            }
        }

        if ($indiceCabecalho === null) {
            throw new \RuntimeException('Não encontrei a coluna "Tipo de transação" em nenhuma aba da planilha.');
        }

        $mapa = $this->mapearColunas($linhas[$indiceCabecalho]);
        $pedidos = [];

        foreach (array_slice($linhas, $indiceCabecalho + 1) as $linha) {
            if ($this->linhaVazia($linha)) {
                continue;
            }

            $pedido = [];
            foreach ($mapa as $indice => $chave) {
                $valor = $linha[$indice] ?? null;
                $pedido[$chave] = in_array($chave, self::NUMERICOS, true)
                    ? $this->paraNumero($valor)
                    : $this->paraTexto($valor);
            }

            $pedido['status'] = in_array($this->normalizar($pedido['status_extrato'] ?? ''), ['pagos', 'pago', 'paid'], true)
                ? self::LIQUIDADO
                : self::A_LIBERAR;

            $pedidos[] = $pedido;
        }

        return [
            'pedidos' => $pedidos,
            'totais' => $this->somarTotais($pedidos),
        ];
    }

    private function acharLinhaCabecalho(array $linhas): ?int
    {
        foreach (array_slice($linhas, 0, 15, true) as $indice => $linha) {
            foreach ($linha as $celula) {
                if ($this->normalizar($celula) === 'tipo de transacao') {
                    return $indice;
                }
            }
        }

        return null;
    }

    private function mapearColunas(array $cabecalho): array
    {
        $mapa = [];

        foreach ($cabecalho as $indice => $titulo) {
            $chave = self::COLUNAS[$this->normalizar($titulo)] ?? null;

            // a primeira ocorrência vale (a planilha repete "ID do pedido relacionado")
            if ($chave && !in_array($chave, $mapa, true)) {
                $mapa[$indice] = $chave;
            }
        }

        return $mapa;
    }

    private function somarTotais(array $pedidos): array
    {
        $totais = [];

        foreach (['venda_liquida', 'comissao', 'taxa_servico', 'impostos', 'comissao_afiliado', 'frete', 'valor_receber'] as $campo) {
            $totais[$campo] = round(array_sum(array_column($pedidos, $campo)), 2);
        }

        return $totais;
    }

    private function linhaVazia(array $linha): bool
    {
        return count(array_filter($linha, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0;
    }

    private function paraNumero(mixed $valor): float
    {
        if (is_numeric($valor)) {
            return (float) $valor;
        }

        $texto = str_replace(['R$', ' '], '', (string) $valor);

        if (str_contains($texto, ',')) {
            $texto = str_replace(['.', ','], ['', '.'], $texto);
        }

        return is_numeric($texto) ? (float) $texto : 0.0;
    }

    private function paraTexto(mixed $valor): ?string
    {
        $texto = trim((string) $valor);

        return ($texto === '' || $texto === '/') ? null : $texto;
    }

    private function normalizar(mixed $texto): string
    {
        $texto = mb_strtolower(Str::ascii(trim((string) $texto)));

        return preg_replace('/\s+/', ' ', $texto);
    }
}
