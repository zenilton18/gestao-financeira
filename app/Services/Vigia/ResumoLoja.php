<?php

namespace App\Services\Vigia;

use App\Models\CustoAds;
use App\Models\Loja;
use App\Models\PedidoMarketplace;
use Illuminate\Support\Carbon;

/**
 * "Como está a loja?": últimos 7 dias completos contra os 7 anteriores, por conta e marketplace.
 * Só usa o nosso banco (rápido, roda ao abrir a tela).
 */
class ResumoLoja
{
    public function calcular(): array
    {
        $ontem = Carbon::yesterday();
        $periodos = [
            'atual' => [$ontem->copy()->subDays(6), $ontem],
            'anterior' => [$ontem->copy()->subDays(13), $ontem->copy()->subDays(7)],
        ];

        $dados = [];
        foreach ($periodos as $nome => [$de, $ate]) {
            $pedidos = PedidoMarketplace::whereBetween('data_pedido', [$de->toDateString(), $ate->toDateString()])
                ->selectRaw('loja_id, marketplace, count(*) pedidos, sum(valor_venda) venda, sum(lucro) lucro, sum(lucro is null) sem_custo')
                ->groupBy('loja_id', 'marketplace')->get();
            foreach ($pedidos as $linha) {
                $dados["{$linha->marketplace}|{$linha->loja_id}"][$nome] = [
                    'pedidos' => (int) $linha->pedidos,
                    'venda' => (float) $linha->venda,
                    'lucro' => (float) $linha->lucro,
                    'sem_custo' => (int) $linha->sem_custo,
                ];
            }

            $ads = CustoAds::whereBetween('data', [$de->toDateString(), $ate->toDateString()])->whereNotNull('marketplace')
                ->selectRaw('loja_id, marketplace, sum(valor) total')->groupBy('loja_id', 'marketplace')->get();
            foreach ($ads as $linha) {
                $dados["{$linha->marketplace}|{$linha->loja_id}"][$nome]['ads'] = (float) $linha->total;
            }
        }

        $lojas = Loja::pluck('nome', 'id');
        $cartoes = [];

        foreach ($dados as $chave => $periodo) {
            [$marketplace, $lojaId] = explode('|', $chave);
            $atual = $this->completar($periodo['atual'] ?? []);
            $anterior = $this->completar($periodo['anterior'] ?? []);
            if ($atual['pedidos'] === 0 && $anterior['pedidos'] === 0) {
                continue;
            }

            $atual['liquido'] = $atual['lucro'] - $atual['ads'];
            $anterior['liquido'] = $anterior['lucro'] - $anterior['ads'];

            $cartoes[] = [
                'marketplace' => $marketplace,
                'loja' => $lojas[$lojaId] ?? '—',
                'atual' => $atual,
                'anterior' => $anterior,
                'variacao' => [
                    'pedidos' => $this->variacao($atual['pedidos'], $anterior['pedidos']),
                    'venda' => $this->variacao($atual['venda'], $anterior['venda']),
                    // sobre prejuízo a porcentagem engana: aí mostra só o valor
                    'liquido' => $anterior['liquido'] > 0 ? $this->variacao($atual['liquido'], $anterior['liquido']) : null,
                    'ads' => $this->variacao($atual['ads'], $anterior['ads']),
                ],
            ] + $this->veredito($atual, $anterior);
        }

        usort($cartoes, fn ($a, $b) => [$a['loja'], $a['marketplace']] <=> [$b['loja'], $b['marketplace']]);

        return [
            'cartoes' => $cartoes,
            'periodo' => $periodos['atual'][0]->format('d/m') . ' a ' . $periodos['atual'][1]->format('d/m'),
            'comparado' => $periodos['anterior'][0]->format('d/m') . ' a ' . $periodos['anterior'][1]->format('d/m'),
        ];
    }

    private function completar(array $p): array
    {
        return $p + ['pedidos' => 0, 'venda' => 0.0, 'lucro' => 0.0, 'sem_custo' => 0, 'ads' => 0.0];
    }

    private function variacao(float $atual, float $anterior): ?float
    {
        return abs($anterior) < 0.01 ? null : ($atual - $anterior) / abs($anterior) * 100;
    }

    /** Frase simples: indo bem, estável ou atenção, com o motivo principal. */
    private function veredito(array $atual, array $anterior): array
    {
        $lucro = $anterior['liquido'] > 0 ? $this->variacao($atual['liquido'], $anterior['liquido']) : null;
        $venda = $this->variacao($atual['venda'], $anterior['venda']);
        $ads = $this->variacao($atual['ads'], $anterior['ads']);
        $pct = fn (?float $v) => $v === null ? '' : ($v >= 0 ? '+' : '') . number_format($v, 0, ',', '.') . '%';

        if ($atual['liquido'] < 0) {
            return ['nivel' => 'ruim', 'frase' => 'Atenção: está dando prejuízo nesta semana (ads e custos maiores que o lucro).'];
        }

        if ($lucro !== null && $lucro <= -15) {
            $motivo = match (true) {
                $venda !== null && $venda <= -10 => "as vendas caíram {$pct($venda)}",
                $ads !== null && $ads >= 20 => "o gasto com ads subiu {$pct($ads)}",
                default => 'a margem por pedido diminuiu',
            };

            return ['nivel' => 'ruim', 'frase' => "Atenção: lucro {$pct($lucro)} contra a semana anterior; {$motivo}."];
        }

        if ($lucro !== null && $lucro >= 10) {
            return ['nivel' => 'bom', 'frase' => "Indo bem: lucro {$pct($lucro)}" . ($venda !== null ? ", vendas {$pct($venda)}" : '') . '.'];
        }

        if ($anterior['liquido'] < 0 && $anterior['pedidos'] > 0 && $atual['liquido'] > 0) {
            return ['nivel' => 'bom', 'frase' => 'Voltou a dar lucro: na semana anterior ficou no prejuízo (R$ ' . number_format($anterior['liquido'], 2, ',', '.') . ').'];
        }

        if ($anterior['pedidos'] === 0 && $atual['pedidos'] > 0) {
            return ['nivel' => $atual['liquido'] > 0 ? 'bom' : 'ruim', 'frase' => 'Voltou a vender: na semana anterior não teve nenhum pedido (só cancelados).'];
        }

        if ($lucro === null && $atual['liquido'] > 0) {
            return ['nivel' => 'bom', 'frase' => $anterior['pedidos'] === 0
                ? 'Voltou a vender: na semana anterior não teve nenhum pedido.'
                : 'Indo bem: na semana anterior o lucro ficou zerado.'];
        }

        return ['nivel' => 'estavel', 'frase' => 'Estável: lucro ' . ($lucro === null ? 'parecido' : $pct($lucro)) . ' contra a semana anterior.'];
    }
}
