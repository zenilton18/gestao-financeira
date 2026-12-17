<?php

namespace App\Services\Vigia;

use App\Models\VigiaEstado;
use Illuminate\Support\Carbon;

/**
 * Lê o histórico guardado pelo vigia e diz se cada campanha de ads está boa ou ruim, e por quê.
 *
 *   ROAS real   = vendas pelo anúncio ÷ gasto
 *   equilíbrio  = 1 ÷ margem antes do ads (abaixo disso a venda do anúncio dá prejuízo)
 *   lucro ads   = vendas pelo anúncio × margem − gasto
 */
class AvaliadorCampanha
{
    private const MARGEM_PADRAO = 0.30; // quando não há custo cadastrado para os anúncios

    public function campanhas(): array
    {
        return VigiaEstado::where('chave', 'like', 'ads.ml.campanha.%')->orWhere('chave', 'like', 'ads.shopee.campanha.%')->get()
            ->map(fn ($estado) => $this->avaliar($estado->dados))
            ->sortBy([['ativa', 'desc'], ['gasto7', 'desc']])
            ->values()
            ->all();
    }

    public function avaliar(array $c): array
    {
        $serie = collect($c['serie'] ?? [])->sortBy('data')->values();
        $hoje = Carbon::today()->toDateString();
        $completos = $serie->filter(fn ($d) => $d['data'] < $hoje)->values(); // hoje ainda não fechou
        $ult7 = $completos->slice(-7);
        $ant7 = $completos->slice(-14, 7);

        $margem = $this->margemDaCampanha($c['anuncios'] ?? []);
        $equilibrio = $margem > 0 ? 1 / $margem : null;
        $meta = (float) ($c['roas_meta'] ?? 0);

        $p = $this->resumo($ult7, $margem);
        $a = $this->resumo($ant7, $margem);

        // desde a última mudança de configuração
        $historico = $c['historico'] ?? [];
        $mudanca = count($historico) > 1 ? end($historico) : null;
        $desdeMudanca = null;
        if ($mudanca) {
            $inicio = Carbon::parse($mudanca['desde'])->toDateString();
            $depois = $serie->filter(fn ($d) => $d['data'] >= $inicio);
            $desdeMudanca = $this->resumo($depois, $margem) + [
                'data' => Carbon::parse($mudanca['desde'])->format('d/m H:i'),
                'dias' => $depois->count(),
                'antes' => $historico[count($historico) - 2],
                'agora' => $mudanca,
            ];
        }

        [$nivel, $frase] = $this->veredito($p, $meta, $equilibrio, ($c['status'] ?? '') === 'active');

        return [
            'id' => $c['id'],
            'nome' => $c['nome'],
            'loja' => $c['loja'],
            'marketplace' => $c['marketplace'] ?? 'mercadolivre',
            'ativa' => ($c['status'] ?? '') === 'active',
            'status' => $c['status'] ?? '',
            'meta' => $meta,
            'orcamento' => (float) ($c['orcamento'] ?? 0),
            'margem' => $margem,
            'margem_estimada' => $this->semMargem($c['anuncios'] ?? []),
            'equilibrio' => $equilibrio,
            'ultimos7' => $p,
            'anteriores7' => $a,
            'gasto7' => $p['gasto'],
            'desde_mudanca' => $desdeMudanca,
            'historico' => $historico,
            'nivel' => $nivel,
            'frase' => $frase,
            'anuncios' => $this->anuncios($c['anuncios'] ?? [], $margem),
            'porques' => $this->porques($p, $a, $meta, $equilibrio, $desdeMudanca, $c['anuncios'] ?? [], $margem),
            'grafico' => $this->grafico($serie, $meta, $equilibrio, $historico),
            'atualizado' => isset($c['atualizado']) ? Carbon::parse($c['atualizado']) : null,
        ];
    }

    private function resumo($dias, float $margem): array
    {
        $gasto = (float) $dias->sum('gasto');
        $vendas = (float) $dias->sum('vendas');
        $cliques = (int) $dias->sum('cliques');
        $impressoes = (int) $dias->sum('impressoes');
        $unidades = (int) $dias->sum('unidades');
        $comGasto = $dias->filter(fn ($d) => $d['gasto'] > 0);

        return [
            'gasto' => $gasto,
            'vendas' => $vendas,
            'cliques' => $cliques,
            'impressoes' => $impressoes,
            'unidades' => $unidades,
            'roas' => $gasto > 0 ? $vendas / $gasto : null,
            'cpc' => $cliques > 0 ? $gasto / $cliques : null,
            'conversao' => $cliques > 0 ? $unidades / $cliques : null,
            'lucro' => $vendas * $margem - $gasto,
            'perda_orcamento' => $this->percentual($comGasto->avg('perda_orcamento')),
            'perda_lance' => $this->percentual($comGasto->avg('perda_lance')),
        ];
    }

    private function veredito(array $p, float $meta, ?float $equilibrio, bool $ativa): array
    {
        if (!$ativa) {
            return ['parada', 'Campanha pausada.'];
        }
        if ($p['gasto'] < 1) {
            return ['parada', 'Quase não gastou nos últimos 7 dias.'];
        }
        $roas = $p['roas'] ?? 0;
        $txt = fn ($v) => number_format($v, 1, ',', '.');

        if ($meta > 0 && $roas >= $meta * 0.9) {
            return ['bom', "Boa: ROAS real {$txt($roas)}, dentro da meta de {$txt($meta)}."];
        }
        if ($equilibrio && $roas >= $equilibrio * 1.3) {
            return ['ok', "Dando lucro, mas abaixo da meta: ROAS real {$txt($roas)} (meta {$txt($meta)})."];
        }
        if ($equilibrio && $roas >= $equilibrio) {
            return ['atencao', "Quase empatando: ROAS real {$txt($roas)}, e o mínimo para não perder dinheiro é {$txt($equilibrio)}. Sobra muito pouco depois do ads."];
        }

        return ['ruim', "Ruim: ROAS real {$txt($roas)}, abaixo do equilíbrio ({$txt($equilibrio ?? 0)}). As vendas que vêm do anúncio dão prejuízo."];
    }

    private function porques(array $p, array $a, float $meta, ?float $equilibrio, ?array $mudanca, array $anuncios, float $margem): array
    {
        $porques = [];
        $txt = fn ($v, $casas = 1) => number_format($v, $casas, ',', '.');
        $var = fn ($agora, $antes) => $antes ? ($agora - $antes) / $antes * 100 : null;
        $sinal = fn ($v) => ($v >= 0 ? '+' : '') . $txt($v, 0) . '%';

        if ($mudanca) {
            $antes = $mudanca['antes'];
            $agora = $mudanca['agora'];
            $oQue = [];
            if ($antes['roas'] != $agora['roas']) {
                $oQue[] = "ROAS objetivo de {$txt($antes['roas'])} para {$txt($agora['roas'])}";
            }
            if ($antes['orcamento'] != $agora['orcamento']) {
                $oQue[] = "orçamento de R$ {$txt($antes['orcamento'], 0)} para R$ {$txt($agora['orcamento'], 0)}";
            }
            if ($antes['status'] !== $agora['status']) {
                $oQue[] = "situação para {$agora['status']}";
            }
            $texto = 'Em ' . $mudanca['data'] . ' você mudou ' . (implode(' e ', $oQue) ?: 'a campanha') . '.';
            if ($mudanca['dias'] < 4) {
                $texto .= ' Ainda é cedo: o marketplace leva uns 7 dias para se ajustar. Avalie a partir de ' . Carbon::parse($mudanca['agora']['desde'])->addDays(7)->format('d/m') . '.';
            } elseif ($mudanca['roas'] !== null) {
                $texto .= " Desde então: ROAS real {$txt($mudanca['roas'])}, gasto R$ {$txt($mudanca['gasto'], 2)}, lucro estimado do anúncio R$ {$txt($mudanca['lucro'], 2)}.";
            }
            $porques[] = ['tipo' => 'info', 'texto' => $texto];
        }

        // semana anterior quase sem gasto: comparar dá porcentagens enormes e enganosas
        $comparavel = $a['gasto'] >= max(20, $p['gasto'] * 0.3);
        if (!$comparavel && $p['gasto'] > 0) {
            $porques[] = ['tipo' => 'info', 'texto' => 'A semana anterior quase não teve anúncio rodando (gasto R$ ' . $txt($a['gasto'], 2) . '), então não dá para comparar as semanas. Veja a evolução no gráfico.'];
        }

        if ($meta <= 0 && $p['gasto'] > 0) {
            $porques[] = ['tipo' => 'ruim', 'texto' => 'Campanha sem ROAS objetivo: o marketplace gasta para vender a qualquer custo. Defina uma meta acima de ' . $txt(($equilibrio ?? 3) * 1.3) . '.'];
        }

        if ($comparavel && $p['roas'] !== null && $a['roas'] !== null) {
            $v = $var($p['roas'], $a['roas']);
            if (abs($v) >= 10) {
                $porques[] = ['tipo' => $v > 0 ? 'bom' : 'ruim', 'texto' => "ROAS real {$sinal($v)} contra a semana anterior ({$txt($a['roas'])} → {$txt($p['roas'])})."];
            }
        }

        if ($comparavel && $p['conversao'] !== null && $a['conversao'] !== null && $a['conversao'] > 0) {
            $v = $var($p['conversao'], $a['conversao']);
            if (abs($v) >= 15) {
                $porques[] = ['tipo' => $v > 0 ? 'bom' : 'ruim', 'texto' => ($v > 0 ? 'Mais' : 'Menos') . ' gente comprando depois de clicar: ' . $txt($p['conversao'] * 100) . '% dos cliques viraram venda (antes ' . $txt($a['conversao'] * 100) . '%).' . ($v < 0 ? ' Pode ser preço, frete, fotos ou concorrente mais barato.' : '')];
            }
        }

        if ($comparavel && $p['cpc'] !== null && $a['cpc'] !== null) {
            $v = $var($p['cpc'], $a['cpc']);
            if (abs($v) >= 15) {
                $porques[] = ['tipo' => $v > 0 ? 'ruim' : 'bom', 'texto' => 'Cada clique ficou ' . ($v > 0 ? 'mais caro' : 'mais barato') . ": R$ {$txt($p['cpc'], 2)} (antes R$ {$txt($a['cpc'], 2)})."];
            }
        }

        if ($comparavel && $a['impressoes'] > 0) {
            $v = $var($p['impressoes'], $a['impressoes']);
            if (abs($v) >= 25) {
                $porques[] = ['tipo' => 'info', 'texto' => 'O anúncio apareceu ' . $sinal($v) . ' vezes' . ($v < 0 ? ' (com ROAS mais alto ele aparece menos, mas cada venda deixa mais lucro).' : '.')];
            }
        }

        if ($p['perda_orcamento'] >= 20) {
            $porques[] = ['tipo' => 'info', 'texto' => 'Perdeu ' . $txt($p['perda_orcamento'], 0) . '% das exibições por falta de orçamento. Se a campanha estiver boa, vale subir o orçamento.'];
        }

        foreach ($anuncios as $anuncio) {
            $m = $anuncio['margem'] ?? $margem;
            $eq = $m > 0 ? 1 / $m : null;
            if ($anuncio['gasto7'] >= 5 && $eq) {
                $roas = $anuncio['gasto7'] > 0 ? $anuncio['vendas7'] / $anuncio['gasto7'] : 0;
                if ($roas < $eq) {
                    $porques[] = ['tipo' => 'ruim', 'texto' => "\"{$this->curto($anuncio['titulo'])}\" está dando prejuízo no anúncio: gastou R$ {$txt($anuncio['gasto7'], 2)} em 7 dias e vendeu R$ {$txt($anuncio['vendas7'], 2)} (ROAS {$txt($roas)}, precisa de {$txt($eq)}). Pause ou tire da campanha."];
                }
            }
        }

        if ($p['gasto'] > 0 && $equilibrio) {
            $porques[] = ['tipo' => $p['lucro'] >= 0 ? 'bom' : 'ruim', 'texto' => 'Nos últimos 7 dias: gasto R$ ' . $txt($p['gasto'], 2) . ', vendas pelo anúncio R$ ' . $txt($p['vendas'], 2) . ' e lucro estimado ' . ($p['lucro'] >= 0 ? 'de R$ ' : 'negativo de R$ ') . $txt(abs($p['lucro']), 2) . '.'];
        }

        return $porques;
    }

    private function grafico($serie, float $meta, ?float $equilibrio, array $historico): array
    {
        $rotulos = $gasto = $vendas = $roas7 = [];
        $lista = $serie->values();

        foreach ($lista as $i => $dia) {
            $rotulos[] = Carbon::parse($dia['data'])->format('d/m');
            $gasto[] = round($dia['gasto'], 2);
            $vendas[] = round($dia['vendas'], 2);
            // ROAS dos 7 dias até aquele dia (o diário oscila demais)
            $janela = $lista->slice(max(0, $i - 6), min(7, $i + 1));
            $g = $janela->sum('gasto');
            $roas7[] = $g > 0 ? round($janela->sum('vendas') / $g, 2) : null;
        }

        $mudancas = [];
        foreach (array_slice($historico, 1) as $h) {
            $mudancas[] = ['data' => Carbon::parse($h['desde'])->format('d/m'), 'roas' => $h['roas']];
        }

        return compact('rotulos', 'gasto', 'vendas', 'roas7', 'meta', 'equilibrio', 'mudancas');
    }

    private function margemDaCampanha(array $anuncios): float
    {
        $peso = 0.0;
        $soma = 0.0;
        foreach ($anuncios as $anuncio) {
            if ($anuncio['margem'] !== null && $anuncio['vendas30'] > 0) {
                $peso += $anuncio['vendas30'];
                $soma += $anuncio['margem'] * $anuncio['vendas30'];
            }
        }

        return $peso > 0 ? $soma / $peso : self::MARGEM_PADRAO;
    }

    private function semMargem(array $anuncios): bool
    {
        foreach ($anuncios as $anuncio) {
            if ($anuncio['margem'] !== null && $anuncio['vendas30'] > 0) {
                return false;
            }
        }

        return true;
    }

    /** A API às vezes manda 0,49 e às vezes 49: guarda sempre em %. */
    private function percentual($valor): float
    {
        $valor = (float) $valor;

        return $valor > 0 && $valor <= 1 ? $valor * 100 : $valor;
    }

    private function anuncios(array $anuncios, float $margem): array
    {
        return collect($anuncios)
            ->filter(fn ($a) => $a['gasto30'] > 0 || $a['status'] === 'active')
            ->map(function ($a) use ($margem) {
                $m = $a['margem'] ?? $margem;
                $eq = $m > 0 ? 1 / $m : null;
                $roas7 = $a['gasto7'] > 0 ? $a['vendas7'] / $a['gasto7'] : null;
                $roas30 = $a['gasto30'] > 0 ? $a['vendas30'] / $a['gasto30'] : null;

                return $a + [
                    'margem_usada' => $m,
                    'equilibrio' => $eq,
                    'roas7' => $roas7,
                    'roas30' => $roas30,
                    'lucro30' => $a['vendas30'] * $m - $a['gasto30'],
                    'prejuizo' => $eq && $a['gasto7'] >= 5 && ($roas7 ?? 0) < $eq,
                ];
            })
            ->sortByDesc('gasto30')
            ->values()
            ->all();
    }

    private function curto(string $texto): string
    {
        return mb_strlen($texto) > 70 ? mb_substr($texto, 0, 68) . '…' : $texto;
    }
}
