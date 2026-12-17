@php
    $rs = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $num = fn ($v, $casas = 1) => $v === null ? '—' : number_format((float) $v, $casas, ',', '.');
    $iconePorque = ['bom' => 'bi-arrow-up-circle-fill', 'ruim' => 'bi-arrow-down-circle-fill', 'info' => 'bi-info-circle-fill'];
    $nomeNota = ['bom' => 'Boa', 'ok' => 'Dando lucro', 'atencao' => 'Quase empatando', 'ruim' => 'Ruim', 'parada' => 'Parada'];
@endphp

@if (!empty($campanhas))
    <p class="sub mb-2">
        ROAS real = vendas pelo anúncio ÷ gasto. <strong>Mínimo para não perder dinheiro</strong> = 1 ÷ margem do produto antes do ads.
        Lucro estimado = vendas pelo anúncio × margem − gasto. Dias completos (hoje ainda não fechou).
    </p>

    <div class="d-flex flex-column gap-3 mb-4">
        @foreach ($campanhas as $i => $c)
            @php $p = $c['ultimos7']; $a = $c['anteriores7']; @endphp
            <div class="bloco campanha-{{ $c['nivel'] }} p-3" id="campanha-{{ $c['marketplace'] }}-{{ $c['id'] }}">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <strong>{{ $c['nome'] }}</strong>
                            <span class="selo selo-{{ $c['marketplace'] }}">{{ $marketplaces[$c['marketplace']] ?? $c['marketplace'] }}</span>
                            <span class="sub">{{ $c['loja'] }}</span>
                        </div>
                        <div class="sub">
                            ROAS objetivo <strong>{{ $c['meta'] > 0 ? $num($c['meta']) : 'sem meta' }}</strong> · orçamento R$ {{ $num($c['orcamento'], 0) }}/dia
                            · margem antes do ads {{ $num($c['margem'] * 100, 0) }}%{{ $c['margem_estimada'] ? ' (estimada: sem custo cadastrado)' : '' }}
                        </div>
                    </div>
                    <span class="nota-campanha nota-{{ $c['nivel'] }}">{{ $nomeNota[$c['nivel']] ?? $c['nivel'] }}</span>
                </div>

                <div class="fw-semibold mb-3">{{ $c['frase'] }}</div>

                <div class="row g-3 mb-3 tabular">
                    <div class="col-6 col-lg-2">
                        <div class="rotulo">ROAS real 7 dias</div>
                        <div class="numero">{{ $num($p['roas']) }}</div>
                        <div class="sub">semana anterior {{ $num($a['roas']) }}</div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="rotulo">Mínimo p/ não perder</div>
                        <div class="numero">{{ $num($c['equilibrio']) }}</div>
                        <div class="sub">meta {{ $c['meta'] > 0 ? $num($c['meta']) : 'sem meta' }}</div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="rotulo">Gasto 7 dias</div>
                        <div class="numero">{{ $rs($p['gasto']) }}</div>
                        <div class="sub">antes {{ $rs($a['gasto']) }}</div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="rotulo">Vendas pelo anúncio</div>
                        <div class="numero">{{ $rs($p['vendas']) }}</div>
                        <div class="sub">{{ $p['unidades'] }} un. · antes {{ $rs($a['vendas']) }}</div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="rotulo">Lucro estimado 7 dias</div>
                        <div class="numero {{ $p['lucro'] >= 0 ? 'positivo' : 'negativo' }}">{{ $rs($p['lucro']) }}</div>
                        <div class="sub">antes {{ $rs($a['lucro']) }}</div>
                    </div>
                    <div class="col-6 col-lg-2">
                        <div class="rotulo">Clique</div>
                        <div class="numero">{{ $p['cpc'] === null ? '—' : $rs($p['cpc']) }}</div>
                        <div class="sub">{{ $num(($p['conversao'] ?? 0) * 100) }}% viram venda</div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-xl-7">
                        <div class="grafico-campanha"><canvas id="grafico-campanha-{{ $i }}"></canvas></div>
                    </div>
                    <div class="col-12 col-xl-5">
                        <div class="rotulo mb-1">Por quê</div>
                        <ul class="list-unstyled small mb-0">
                            @foreach ($c['porques'] as $porque)
                                <li class="porque porque-{{ $porque['tipo'] }} d-flex gap-2">
                                    <i class="bi {{ $iconePorque[$porque['tipo']] ?? 'bi-dot' }}"></i><span>{{ $porque['texto'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if (count($c['historico']) > 1)
                            <div class="rotulo mt-3 mb-1">Mudanças na campanha</div>
                            <ul class="list-unstyled sub mb-0">
                                @foreach (array_reverse($c['historico']) as $h)
                                    <li>Desde {{ \Illuminate\Support\Carbon::parse($h['desde'])->format('d/m H:i') }}: ROAS {{ $num($h['roas']) }}, orçamento R$ {{ $num($h['orcamento'], 0) }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                @if (count($c['anuncios']) > 1 || $c['marketplace'] !== 'shopee')
                    <details class="mt-3" {{ collect($c['anuncios'])->contains('prejuizo', true) ? 'open' : '' }}>
                        <summary class="small fw-semibold">Anúncios da campanha ({{ count($c['anuncios']) }})</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm anuncios tabular mb-0">
                                <thead><tr>
                                    <th>Anúncio</th><th class="text-end">Margem</th><th class="text-end">Mínimo</th>
                                    <th class="text-end">Gasto 7d</th><th class="text-end">Vendas 7d</th><th class="text-end">ROAS 7d</th>
                                    <th class="text-end">ROAS 30d</th><th class="text-end">Lucro est. 30d</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($c['anuncios'] as $an)
                                        <tr class="{{ $an['prejuizo'] ? 'prejuizo' : '' }}">
                                            <td>
                                                {{ $an['titulo'] }}
                                                <span class="sub">{{ $an['item'] }}{{ $an['status'] !== 'active' ? ' · pausado' : '' }}{{ $an['margem'] === null ? ' · sem custo' : '' }}</span>
                                            </td>
                                            <td class="text-end">{{ $num($an['margem_usada'] * 100, 0) }}%</td>
                                            <td class="text-end">{{ $num($an['equilibrio']) }}</td>
                                            <td class="text-end">{{ $rs($an['gasto7']) }}</td>
                                            <td class="text-end">{{ $rs($an['vendas7']) }}</td>
                                            <td class="text-end {{ $an['prejuizo'] ? 'negativo fw-semibold' : '' }}">{{ $num($an['roas7']) }}</td>
                                            <td class="text-end">{{ $num($an['roas30']) }}</td>
                                            <td class="text-end {{ $an['lucro30'] >= 0 ? 'positivo' : 'negativo' }}">{{ $rs($an['lucro30']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="sub mt-1">Em vermelho: gastou R$ 5 ou mais em 7 dias com ROAS abaixo do mínimo. Pause no painel do {{ $marketplaces[$c['marketplace']] ?? 'marketplace' }}.</div>
                    </details>
                @endif

                @if ($c['atualizado'])
                    <div class="sub mt-2">Dados do {{ $marketplaces[$c['marketplace']] ?? 'marketplace' }} lidos {{ $c['atualizado']->locale('pt_BR')->diffForHumans() }}.</div>
                @endif
            </div>
        @endforeach
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const campanhas = @json(array_map(fn ($c) => $c['grafico'], $campanhas));
            const moeda = v => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            // linha vertical tracejada no dia em que a campanha mudou
            const marcaMudancas = {
                id: 'marcaMudancas',
                afterDatasetsDraw(chart, args, opts) {
                    const { ctx, chartArea, scales } = chart;
                    (opts.mudancas || []).forEach(m => {
                        const indice = chart.data.labels.indexOf(m.data);
                        if (indice < 0) return;
                        const x = scales.x.getPixelForValue(indice);
                        ctx.save();
                        ctx.strokeStyle = '#6b6a66';
                        ctx.setLineDash([4, 4]);
                        ctx.beginPath(); ctx.moveTo(x, chartArea.top); ctx.lineTo(x, chartArea.bottom); ctx.stroke();
                        ctx.setLineDash([]);
                        ctx.fillStyle = '#0b0b0b';
                        ctx.font = '600 11px system-ui, sans-serif';
                        ctx.textAlign = 'right';
                        ctx.fillText('ROAS → ' + String(m.roas).replace('.', ','), x - 4, chartArea.top + 12);
                        ctx.restore();
                    });
                }
            };

            campanhas.forEach((g, i) => {
                const canvas = document.getElementById('grafico-campanha-' + i);
                if (!canvas || !window.Chart) return;
                const constante = v => g.rotulos.map(() => v);

                new Chart(canvas, {
                    data: {
                        labels: g.rotulos,
                        datasets: [
                            { type: 'bar', label: 'Gasto', data: g.gasto, backgroundColor: 'rgba(208,59,59,.55)', yAxisID: 'y', order: 3 },
                            { type: 'bar', label: 'Vendas pelo anúncio', data: g.vendas, backgroundColor: 'rgba(31,157,76,.45)', yAxisID: 'y', order: 3 },
                            { type: 'line', label: 'ROAS real (7 dias)', data: g.roas7, borderColor: '#1d4ed8', backgroundColor: '#1d4ed8', borderWidth: 2.5, pointRadius: 0, tension: .3, yAxisID: 'roas', order: 1, spanGaps: true },
                            { type: 'line', label: 'Meta', data: constante(g.meta > 0 ? g.meta : null), hidden: !(g.meta > 0), borderColor: '#006300', borderDash: [6, 4], borderWidth: 1.5, pointRadius: 0, yAxisID: 'roas', order: 2 },
                            { type: 'line', label: 'Mínimo p/ não perder', data: constante(g.equilibrio), borderColor: '#d03b3b', borderDash: [2, 3], borderWidth: 1.5, pointRadius: 0, yAxisID: 'roas', order: 2 },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                            tooltip: { callbacks: { label: c => c.dataset.yAxisID === 'roas'
                                ? `${c.dataset.label}: ${c.parsed.y === null ? '—' : c.parsed.y.toLocaleString('pt-BR', { maximumFractionDigits: 1 })}`
                                : `${c.dataset.label}: ${moeda(c.parsed.y)}` } },
                            marcaMudancas: { mudancas: g.mudancas },
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                            y: { position: 'left', beginAtZero: true, title: { display: true, text: 'R$ por dia', font: { size: 10 } }, ticks: { font: { size: 10 } } },
                            roas: { position: 'right', beginAtZero: true, grid: { display: false }, title: { display: true, text: 'ROAS', font: { size: 10 } }, ticks: { font: { size: 10 } } },
                        },
                    },
                    plugins: [marcaMudancas],
                });
            });
        })();
    </script>
@endif
