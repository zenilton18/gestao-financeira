<?php

namespace App\Mcp;

use Illuminate\Support\Carbon;

/** Formatação dos textos devolvidos ao Claude (reais, datas em pt-BR). */
class Formato
{
    public static function reais(float $valor): string
    {
        return ($valor < 0 ? '-' : '') . 'R$ ' . number_format(abs($valor), 2, ',', '.');
    }

    public static function data(string $data): string
    {
        return Carbon::parse($data)->format('d/m/Y');
    }

    public static function dataSemana(string $data): string
    {
        return Carbon::parse($data)->locale('pt_BR')->translatedFormat('l, d/m/Y');
    }

    public static function variacao(float $agora, float $antes): string
    {
        if (abs($antes) < 0.005) {
            return $agora > 0 ? 'antes era zero' : 'igual';
        }

        $pct = ($agora - $antes) / abs($antes) * 100;

        return ($pct >= 0 ? '+' : '') . number_format($pct, 0, ',', '.') . '%';
    }

    /** Bloco de texto de um resumo de vendas (o mesmo para um dia ou um período). */
    public static function resumoVendas(array $resumo, ?array $comparacao = null): string
    {
        $linhas = [];
        foreach ($resumo['por_marketplace'] as $chave => $m) {
            $linhas[] = self::linhaTotais($m, $comparacao['por_marketplace'][$chave] ?? null);
            if (count($m['por_loja'] ?? []) > 1) {
                foreach ($m['por_loja'] as $l) {
                    $linhas[] = '   · loja ' . $l['nome'] . ': ' . $l['pedidos'] . ' pedido(s), faturamento ' . self::reais($l['faturamento'])
                        . ', lucro das vendas ' . self::reais($l['lucro']) . ', anúncios ' . self::reais($l['anuncios'])
                        . ', lucro real ' . self::reais($l['lucro_depois_anuncios']) . '.';
                }
            } elseif (count($m['por_loja'] ?? []) === 1) {
                $linhas[] = '   · tudo da loja ' . $m['por_loja'][0]['nome'] . '.';
            }
        }
        if ($resumo['ads_sem_marketplace'] > 0) {
            $linhas[] = 'Anúncios gerais (sem marketplace definido): ' . self::reais($resumo['ads_sem_marketplace'])
                . '. Não estão em nenhuma linha acima, só no TOTAL.';
        }
        $linhas[] = '';
        $linhas[] = self::linhaTotais($resumo['total'], $comparacao['total'] ?? null, true);
        $t = $resumo['total'];
        $linhas[] = 'Conta do lucro real (TOTAL): lucro das vendas ' . self::reais($t['lucro'])
            . ' − anúncios ' . self::reais($t['anuncios']) . ' = ' . self::reais($t['lucro_depois_anuncios']) . '.';

        $semCusto = $resumo['total']['pedidos_sem_custo'];
        if ($semCusto > 0) {
            $linhas[] = "Obs.: {$semCusto} pedido(s) sem custo cadastrado não entram no lucro.";
        }

        $ultimaTiktok = $resumo['ultima_venda_tiktok'];
        if ($ultimaTiktok && Carbon::parse($ultimaTiktok)->lt(Carbon::parse($resumo['fim']))) {
            $linhas[] = 'Obs.: o TikTok Shop entra por planilha; a última venda importada é de ' . self::data($ultimaTiktok) . '.';
        }

        return implode("\n", $linhas);
    }

    private static function linhaTotais(array $m, ?array $antes, bool $total = false): string
    {
        $titulo = $total ? 'TOTAL' : $m['nome'];

        if ($m['pedidos'] === 0 && $m['anuncios'] <= 0) {
            $texto = "{$titulo}: sem vendas.";
        } else {
            $texto = "{$titulo}: {$m['pedidos']} pedido(s), faturamento " . self::reais($m['faturamento'])
                . ', lucro das vendas (já sem taxas, frete e custo do produto, antes dos anúncios) ' . self::reais($m['lucro'])
                . ', ticket médio ' . self::reais($m['ticket_medio'])
                . ', anúncios ' . self::reais($m['anuncios'])
                . ', lucro real (depois dos anúncios) ' . self::reais($m['lucro_depois_anuncios']) . '.';
        }

        if ($antes !== null && ($antes['pedidos'] > 0 || $m['pedidos'] > 0)) {
            $texto .= ' Comparado: pedidos ' . self::variacao($m['pedidos'], $antes['pedidos'])
                . ', faturamento ' . self::variacao($m['faturamento'], $antes['faturamento'])
                . ', lucro real ' . self::variacao($m['lucro_depois_anuncios'], $antes['lucro_depois_anuncios'])
                . ' (antes: ' . $antes['pedidos'] . ' pedido(s), ' . self::reais($antes['faturamento']) . ').';
        }

        return $texto;
    }
}
