<?php

namespace App\Services\Mcp;

use App\Models\CatalogoVinculo;
use App\Models\Conta;
use App\Models\CustoAds;
use App\Models\Divida;
use App\Models\Loja;
use App\Models\MercadoLivreConnection;
use App\Models\PedidoMarketplace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Consultas SOMENTE LEITURA usadas pelo servidor MCP (Claude).
 * Nenhum método aqui grava, altera ou apaga dados.
 *
 * Datas no fuso da aplicação (America/Sao_Paulo); valores em reais.
 * Pedidos cancelados não ficam em pedidos_marketplace (os importadores tiram), então não entram nas somas.
 */
class ConsultasGestao
{
    public const MARKETPLACES = ['shopee' => 'Shopee', 'mercadolivre' => 'Mercado Livre', 'tiktok' => 'TikTok Shop'];

    /**
     * Resumo de vendas de um intervalo (datas inclusivas), opcionalmente de uma loja só.
     * "lucro" de cada pedido = valor a receber do marketplace − custo do produto (CalculadoraLucro);
     * o gasto com anúncios NÃO está nele e é descontado aqui, uma vez só.
     */
    public function resumoVendas(Carbon $inicio, Carbon $fim, ?Loja $loja = null): array
    {
        $de = $inicio->toDateString();
        $ate = $fim->toDateString();

        $pedidos = PedidoMarketplace::query()
            ->whereBetween('data_pedido', [$de, $ate])
            ->when($loja, fn ($q) => $q->where('loja_id', $loja->id))
            ->get(['loja_id', 'marketplace', 'valor_venda', 'valor_liquidar', 'lucro', 'custo_total']);

        $ads = CustoAds::query()
            ->whereBetween('data', [$de, $ate])
            ->when($loja, fn ($q) => $q->where('loja_id', $loja->id))
            ->get(['loja_id', 'marketplace', 'valor']);

        $nomesLojas = Loja::pluck('nome', 'id')->all();

        $porMarketplace = [];
        foreach (self::MARKETPLACES as $chave => $nome) {
            $doMarketplace = $pedidos->where('marketplace', $chave);
            $adsDoMarketplace = $ads->where('marketplace', $chave);
            $porMarketplace[$chave] = $this->totais($nome, $doMarketplace, (float) $adsDoMarketplace->sum('valor'));

            // quebra por loja dentro do marketplace (só quando não filtrou uma loja)
            $porMarketplace[$chave]['por_loja'] = [];
            if (!$loja) {
                $ids = $doMarketplace->pluck('loja_id')->merge($adsDoMarketplace->pluck('loja_id'))->unique()->sort();
                foreach ($ids as $id) {
                    $porMarketplace[$chave]['por_loja'][] = $this->totais(
                        $id ? ($nomesLojas[$id] ?? "loja {$id}") : 'sem loja definida',
                        $doMarketplace->where('loja_id', $id),
                        (float) $adsDoMarketplace->where('loja_id', $id)->sum('valor')
                    );
                }
            }
        }

        $semMarketplace = (float) $ads->whereNull('marketplace')->sum('valor');

        return [
            'inicio' => $de,
            'fim' => $ate,
            'loja' => $loja?->nome,
            'por_marketplace' => $porMarketplace,
            'total' => $this->totais('Total', $pedidos, (float) $ads->sum('valor')),
            'ads_sem_marketplace' => round($semMarketplace, 2),
            'ultima_venda_tiktok' => PedidoMarketplace::where('marketplace', 'tiktok')->when($loja, fn ($q) => $q->where('loja_id', $loja->id))->max('data_pedido'),
        ];
    }

    /** Lojas cadastradas e em quais marketplaces cada uma tem vendas ou conexão. */
    public function lojas(): array
    {
        $vendas = PedidoMarketplace::query()
            ->where('data_pedido', '>=', Carbon::today()->subDays(90)->toDateString())
            ->selectRaw('loja_id, marketplace, count(*) as pedidos, max(data_pedido) as ultima')
            ->groupBy('loja_id', 'marketplace')
            ->get()
            ->groupBy('loja_id');

        return Loja::orderBy('nome')->get()->map(function (Loja $loja) use ($vendas) {
            $marketplaces = [];
            foreach ($vendas->get($loja->id, collect()) as $linha) {
                $marketplaces[$linha->marketplace] = [
                    'nome' => self::MARKETPLACES[$linha->marketplace] ?? $linha->marketplace,
                    'pedidos_90_dias' => (int) $linha->pedidos,
                    'ultima_venda' => Carbon::parse($linha->ultima)->toDateString(),
                ];
            }

            return [
                'nome' => $loja->nome,
                'marketplaces' => $marketplaces,
                'conectada_mercado_livre' => !empty($loja->externo_id),
                'conectada_shopee' => !empty($loja->shopee_shop_id),
            ];
        })->all();
    }

    /**
     * Acha a loja pelo nome dito pelo usuário ("Zenilton", "loja do zenilton", "BIANCA"...):
     * sem diferenciar maiúsculas nem acentos. Devolve null se não achar ou se for ambíguo.
     */
    public function acharLoja(string $texto): ?Loja
    {
        $normalizar = fn (string $t) => trim(preg_replace('/\s+/', ' ', mb_strtolower(\Illuminate\Support\Str::ascii($t))));
        $procurado = $normalizar($texto);
        if ($procurado === '') {
            return null;
        }

        $lojas = Loja::all();
        $exata = $lojas->first(fn ($l) => $normalizar($l->nome) === $procurado);
        if ($exata) {
            return $exata;
        }

        $parecidas = $lojas->filter(function ($l) use ($normalizar, $procurado) {
            $nome = $normalizar($l->nome);
            return $nome !== '' && (str_contains($procurado, $nome) || str_contains($nome, $procurado));
        });

        return $parecidas->count() === 1 ? $parecidas->first() : null;
    }

    private function totais(string $nome, $pedidos, float $ads): array
    {
        $quantidade = $pedidos->count();
        $faturamento = (float) $pedidos->sum('valor_venda');
        $comCusto = $pedidos->whereNotNull('lucro');
        $lucro = (float) $comCusto->sum('lucro');

        return [
            'nome' => $nome,
            'pedidos' => $quantidade,
            'faturamento' => round($faturamento, 2),
            'a_receber' => round((float) $pedidos->sum('valor_liquidar'), 2),
            'lucro' => round($lucro, 2),
            'pedidos_sem_custo' => $quantidade - $comCusto->count(),
            'ticket_medio' => $quantidade > 0 ? round($faturamento / $quantidade, 2) : 0.0,
            'anuncios' => round($ads, 2),
            'lucro_depois_anuncios' => round($lucro - $ads, 2),
        ];
    }

    /** Produtos mais vendidos no intervalo (pelo catálogo quando o anúncio está vinculado). */
    public function maisVendidos(Carbon $inicio, Carbon $fim, int $limite = 10, ?Loja $loja = null): array
    {
        $nomes = [];
        foreach (CatalogoVinculo::with('variacao.produto')->get() as $vinculo) {
            $variacao = $vinculo->variacao;
            if ($variacao) {
                $produto = $variacao->produto?->nome;
                $nomes[$vinculo->loja_id . '|' . $vinculo->sku_marketplace] = trim($produto . ($variacao->nome && $variacao->nome !== $produto ? ' — ' . $variacao->nome : ''));
            }
        }

        $produtos = [];
        PedidoMarketplace::query()
            ->whereBetween('data_pedido', [$inicio->toDateString(), $fim->toDateString()])
            ->when($loja, fn ($q) => $q->where('loja_id', $loja->id))
            ->select(['id', 'loja_id', 'marketplace', 'pedido_completo'])
            ->chunkById(500, function ($pedidos) use (&$produtos, $nomes) {
                foreach ($pedidos as $pedido) {
                    foreach ($pedido->pedido_completo ?? [] as $item) {
                        $nome = $nomes[$pedido->loja_id . '|' . ($item['sku_id'] ?? '')]
                            ?? trim(($item['produto'] ?? 'Sem nome') . (empty($item['variacao']) ? '' : ' — ' . $item['variacao']));
                        $quantidade = max(1, (int) ($item['quantidade'] ?? 1));
                        $produtos[$nome]['nome'] = $nome;
                        $produtos[$nome]['quantidade'] = ($produtos[$nome]['quantidade'] ?? 0) + $quantidade;
                        $produtos[$nome]['faturamento'] = ($produtos[$nome]['faturamento'] ?? 0) + (float) ($item['venda_liquida'] ?? $item['subtotal'] ?? 0);
                        $produtos[$nome]['marketplaces'][$pedido->marketplace] = true;
                    }
                }
            });

        return collect($produtos)
            ->sortByDesc('quantidade')
            ->take($limite)
            ->map(fn ($p) => [
                'nome' => $p['nome'],
                'quantidade' => $p['quantidade'],
                'faturamento' => round($p['faturamento'], 2),
                'marketplaces' => array_map(fn ($m) => self::MARKETPLACES[$m] ?? $m, array_keys($p['marketplaces'])),
            ])
            ->values()
            ->all();
    }

    /**
     * Contas a pagar pendentes: vencidas e as que vencem de hoje até hoje + $dias.
     * Lançamentos ligados a dívidas (pagamentos/juros) ficam de fora: a tela de dívidas já os conta
     * no saldo da dívida, mesmo quando estão como "pendente". Eles aparecem em dividas_resumo.
     */
    public function contasAPagar(int $dias): array
    {
        $hoje = Carbon::today();
        $limite = $hoje->copy()->addDays($dias);

        $pendentes = Conta::apenasFinanceiro()
            ->with('divida:id,nome')
            ->where('tipo', 'pagar')
            ->where('status', 'pendente')
            ->whereNull('divida_id')
            ->where('data_vencimento', '<=', $limite->toDateString())
            ->orderBy('data_vencimento')
            ->get();

        $linha = fn (Conta $conta) => [
            'descricao' => $conta->descricao,
            'divida' => $conta->divida?->nome,
            'valor' => round((float) $conta->valor, 2),
            'vencimento' => $conta->data_vencimento->toDateString(),
            'dias_de_atraso' => $conta->data_vencimento->lt($hoje) ? (int) $conta->data_vencimento->diffInDays($hoje) : 0,
            'parcela' => $conta->total_parcelas > 1 ? "{$conta->numero_parcela}/{$conta->total_parcelas}" : null,
        ];

        $vencidas = $pendentes->filter(fn ($c) => $c->data_vencimento->lt($hoje));
        $proximas = $pendentes->filter(fn ($c) => !$c->data_vencimento->lt($hoje));

        return [
            'hoje' => $hoje->toDateString(),
            'ate' => $limite->toDateString(),
            'vencidas' => $vencidas->map($linha)->values()->all(),
            'total_vencidas' => round((float) $vencidas->sum('valor'), 2),
            'proximas' => $proximas->map($linha)->values()->all(),
            'total_proximas' => round((float) $proximas->sum('valor'), 2),
            'lancamentos_de_dividas' => Conta::apenasFinanceiro()->where('tipo', 'pagar')->where('status', 'pendente')->whereNotNull('divida_id')->count(),
        ];
    }

    /** Saldo de cada dívida (mesma regra da tela de dívidas) e parcelas ainda pendentes. */
    public function dividas(): array
    {
        $hoje = Carbon::today();

        $lista = Divida::with(['lancamentos' => fn ($q) => $q->orderBy('data_vencimento')])
            ->orderBy('nome')
            ->get()
            ->map(function (Divida $divida) use ($hoje) {
                // o sistema conta todo "abatimento" como pago (mesmo se ficou "pendente");
                // parcela em aberto = abatimento pendente com vencimento de hoje em diante
                $agendadas = $divida->lancamentos->where('tipo_lancamento', 'abatimento')->where('status', 'pendente')
                    ->filter(fn ($c) => !$c->data_vencimento->lt($hoje));
                $proxima = $agendadas->first();
                $ultimoPagamento = $divida->lancamentos->where('tipo_lancamento', 'abatimento')
                    ->filter(fn ($c) => $c->data_vencimento->lt($hoje))->sortBy('data_vencimento')->last();

                return [
                    'nome' => $divida->nome,
                    'descricao' => $divida->descricao,
                    'status' => $divida->status,
                    'valor_original' => round((float) $divida->valor_original, 2),
                    'pago' => $divida->pago(),
                    'juros' => $divida->juros(),
                    'saldo' => $divida->saldo(),
                    'percentual_pago' => $divida->percentualPago(),
                    'parcelas_em_aberto' => $agendadas->count(),
                    'valor_parcelas_em_aberto' => round((float) $agendadas->sum('valor'), 2),
                    'ultimo_pagamento' => $ultimoPagamento ? ['valor' => round((float) $ultimoPagamento->valor, 2), 'data' => $ultimoPagamento->data_vencimento->toDateString()] : null,
                    'proxima_parcela' => $proxima ? ['valor' => round((float) $proxima->valor, 2), 'vencimento' => $proxima->data_vencimento->toDateString()] : null,
                ];
            });

        return [
            'dividas' => $lista->values()->all(),
            'saldo_total' => round((float) $lista->sum('saldo'), 2),
            'abertas' => $lista->where('saldo', '>', 0)->count(),
        ];
    }

    /**
     * Pedidos ainda não enviados ou com problema (tabela "pedidos", que guarda o status de envio).
     * TikTok vem por planilha e não tem status de envio.
     */
    public function pedidosPendentes(int $dias = 30, ?Loja $loja = null): array
    {
        $desde = Carbon::now()->subDays($dias);
        $lojasMl = Loja::whereNotNull('externo_id')->pluck('nome', 'externo_id')->all();
        $lojasShopee = Loja::whereNotNull('shopee_shop_id')->pluck('nome', 'shopee_shop_id')->all();
        $nomesLojas = Loja::pluck('nome', 'id')->all();
        $agora = Carbon::now();
        $resultado = ['shopee' => ['a_enviar' => [], 'problema' => []], 'mercadolivre' => ['a_enviar' => [], 'problema' => []]];

        $pedidos = DB::table('pedidos')
            ->whereIn('origem', ['shopee', 'mercadolivre'])
            ->where('data_pedido', '>=', $desde)
            ->whereNotIn('status_marketplace', ['CANCELLED', 'COMPLETED', 'cancelled', 'invalid'])
            ->orderBy('data_pedido')
            ->get(['origem', 'pedido_externo', 'mercadolivre_user_id', 'status_marketplace', 'nome_cliente', 'valor_total', 'data_pedido', 'dados_marketplace']);

        // loja de cada pedido da Shopee: pelo pedido já importado; senão pelo shop_id; senão a única loja conectada
        $lojaPedidoShopee = PedidoMarketplace::where('marketplace', 'shopee')
            ->whereIn('identificador_pedido', $pedidos->where('origem', 'shopee')->pluck('pedido_externo')->all())
            ->pluck('loja_id', 'identificador_pedido')->all();
        $nomeLojaShopee = function ($pedido, array $dados) use ($lojaPedidoShopee, $nomesLojas, $lojasShopee) {
            if (isset($lojaPedidoShopee[$pedido->pedido_externo])) {
                return $nomesLojas[$lojaPedidoShopee[$pedido->pedido_externo]] ?? null;
            }
            $shop = (string) ($dados['shop_id'] ?? '');
            if ($shop !== '' && isset($lojasShopee[$shop])) {
                return $lojasShopee[$shop];
            }

            return count($lojasShopee) === 1 ? reset($lojasShopee) : null;
        };
        $nomeLojaMl = fn ($pedido, array $dados) => $lojasMl[$pedido->mercadolivre_user_id ?: (string) data_get($dados, 'order.seller.id')] ?? null;

        if ($loja) {
            $pedidos = $pedidos->filter(function ($pedido) use ($loja, $nomeLojaShopee, $nomeLojaMl) {
                $dados = $this->json($pedido->dados_marketplace);
                $nome = $pedido->origem === 'shopee' ? $nomeLojaShopee($pedido, $dados) : $nomeLojaMl($pedido, $dados);
                return $nome === $loja->nome;
            })->values();
        }

        $envioAoVivo = $this->enviosMlAoVivo($pedidos);

        foreach ($pedidos as $pedido) {
            $dados = $this->json($pedido->dados_marketplace);
            $base = [
                'pedido' => $pedido->pedido_externo,
                'cliente' => $pedido->nome_cliente,
                'valor' => round((float) $pedido->valor_total, 2),
                'data' => Carbon::parse($pedido->data_pedido)->format('Y-m-d H:i'),
            ];

            if ($pedido->origem === 'shopee') {
                $status = $pedido->status_marketplace;
                $prazo = !empty($dados['ship_by_date']) ? Carbon::createFromTimestamp($dados['ship_by_date'])->setTimezone(config('app.timezone')) : null;
                $linha = $base + [
                    'loja' => $nomeLojaShopee($pedido, $dados),
                    'situacao' => self::SITUACAO_SHOPEE[$status] ?? $status,
                    'prazo_envio' => $prazo?->format('Y-m-d H:i'),
                    'atrasado' => $prazo !== null && $prazo->lt($agora),
                ];

                if (in_array($status, ['READY_TO_SHIP', 'PROCESSED', 'RETRY_SHIP'], true)) {
                    $resultado['shopee']['a_enviar'][] = $linha;
                } elseif (in_array($status, ['IN_CANCEL', 'TO_RETURN'], true)
                    || ($status === 'UNPAID' && Carbon::parse($pedido->data_pedido)->gt($agora->copy()->subDays(3)))) {
                    $resultado['shopee']['problema'][] = $linha;
                }

                continue;
            }

            $envio = $dados['shipment'] ?? [];
            $aoVivo = $envioAoVivo['envios'][(string) ($envio['id'] ?? '')] ?? null;
            $status = $aoVivo['status'] ?? $envio['status'] ?? null;
            $subStatus = $aoVivo ? ($aoVivo['substatus'] ?? null) : ($envio['substatus'] ?? null);
            if ($pedido->status_marketplace !== 'paid' || in_array($envio['logistic_type'] ?? '', ['fulfillment'], true)) {
                if ($pedido->status_marketplace === 'partially_refunded') {
                    $resultado['mercadolivre']['problema'][] = $base + ['loja' => $nomeLojaMl($pedido, $dados), 'situacao' => 'reembolso parcial'];
                }
                continue;
            }

            $linha = $base + [
                'loja' => $nomeLojaMl($pedido, $dados),
                'situacao' => (self::SITUACAO_ML[$subStatus] ?? self::SITUACAO_ML[$status] ?? trim("{$status} {$subStatus}"))
                    . ($aoVivo ? '' : ' (status guardado, pode estar desatualizado)'),
            ];

            if ($status === 'not_delivered' || $subStatus === 'invoice_pending') {
                $resultado['mercadolivre']['problema'][] = $linha;
            } elseif (in_array($status, ['ready_to_ship', 'handling', 'pending'], true)
                && !in_array($subStatus, ['in_warehouse', 'picked_up', 'in_hub', 'dropped_off'], true)) {
                $resultado['mercadolivre']['a_enviar'][] = $linha;
            }
        }

        return $resultado + ['dias' => $dias, 'loja' => $loja?->nome, 'ml_ao_vivo' => $envioAoVivo['conferidos'], 'ml_sem_conferir' => $envioAoVivo['sem_conferir']];
    }

    /**
     * Confere no Mercado Livre (só leitura, GET /shipments/{id}) o status atual dos envios que no banco
     * ainda aparecem como não enviados: o status guardado no pedido não é atualizado depois.
     * Usa o token atual da conta sem renovar (renovar gravaria no banco); se venceu, fica o status guardado.
     */
    private function enviosMlAoVivo($pedidos): array
    {
        $tokens = MercadoLivreConnection::where('active', true)->where('expires_at', '>', now()->addMinute())
            ->pluck('access_token', 'mercadolivre_user_id')->all();

        $consultas = [];
        foreach ($pedidos as $pedido) {
            if ($pedido->origem !== 'mercadolivre' || $pedido->status_marketplace !== 'paid') {
                continue;
            }
            $dados = $this->json($pedido->dados_marketplace);
            $envio = $dados['shipment'] ?? [];
            $vendedor = $pedido->mercadolivre_user_id ?: (string) data_get($dados, 'order.seller.id');
            if (!empty($envio['id']) && in_array($envio['status'] ?? '', ['pending', 'ready_to_ship', 'handling', 'not_delivered'], true)) {
                $consultas[(string) $envio['id']] = $tokens[$vendedor] ?? null;
            }
        }

        $comToken = array_filter($consultas);
        $envios = [];
        if ($comToken !== []) {
            try {
                $respostas = Http::pool(fn ($pool) => array_map(
                    fn ($id) => $pool->as($id)->withToken($comToken[$id])->acceptJson()->timeout(10)->get("https://api.mercadolibre.com/shipments/{$id}"),
                    array_map('strval', array_keys($comToken))
                ));
                foreach ($respostas as $id => $resposta) {
                    if ($resposta instanceof \Illuminate\Http\Client\Response && $resposta->successful()) {
                        $envios[(string) $id] = ['status' => $resposta->json('status'), 'substatus' => $resposta->json('substatus')];
                    }
                }
            } catch (\Throwable) {
                // sem internet ou API fora: ficam os status guardados
            }
        }

        return ['envios' => $envios, 'conferidos' => count($envios), 'sem_conferir' => count($consultas) - count($envios)];
    }

    private const SITUACAO_SHOPEE = [
        'READY_TO_SHIP' => 'pronto para enviar',
        'PROCESSED' => 'envio organizado, aguardando coleta/postagem',
        'RETRY_SHIP' => 'nova tentativa de envio',
        'IN_CANCEL' => 'cliente pediu cancelamento',
        'TO_RETURN' => 'devolução em andamento',
        'UNPAID' => 'aguardando pagamento',
    ];

    private const SITUACAO_ML = [
        'invoice_pending' => 'falta emitir a nota fiscal',
        'ready_to_print' => 'etiqueta pronta para imprimir',
        'printed' => 'etiqueta impressa, falta despachar',
        'in_packing_list' => 'na lista de coleta',
        'in_hub' => 'no ponto de coleta',
        'buffered' => 'aguardando liberação do envio pelo Mercado Livre',
        'handling' => 'em preparação',
        'ready_to_ship' => 'pronto para enviar',
        'pending' => 'aguardando liberação',
        'not_delivered' => 'não entregue',
    ];

    private function json(?string $texto): array
    {
        $dados = json_decode($texto ?? 'null', true);
        if (is_string($dados)) {
            $dados = json_decode($dados, true); // alguns registros foram gravados com JSON duas vezes
        }

        return is_array($dados) ? $dados : [];
    }
}
