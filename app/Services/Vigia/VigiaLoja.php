<?php

namespace App\Services\Vigia;

use App\Models\CatalogoVinculo;
use App\Models\Loja;
use App\Models\MercadoLivreConnection;
use App\Models\PedidoMarketplace;
use App\Models\ShopeeConnection;
use App\Models\VigiaAlerta;
use App\Models\VigiaEstado;
use App\Services\MercadoLivre\ImportadorPedidosMercadoLivre;
use App\Services\MercadoLivre\MercadoLivreApiService;
use App\Services\Shopee\ShopeeApiService;
use App\Services\Vendas\Shopee\ImportadorPedidosShopee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * "Vigia da loja": olha o Mercado Livre e a Shopee (SOMENTE LEITURA nas APIs) e o nosso banco,
 * e grava alertas em vigia_alertas. Cada verificador roda separado: se um falhar, os outros seguem,
 * e os alertas dele não são dados como resolvidos.
 */
class VigiaLoja
{
    private const DIAS_AVISO_FIM = 3;          // promoção que acaba em até 3 dias
    private const DIAS_MOSTRA_ACABOU = 3;      // "acabou" fica na tela por 3 dias
    private const LIMITE_ACOS = 0.30;          // ads levando mais de 30% das vendas
    private const MINIMO_ADS_SEM_VENDA = 15.0; // R$ gastos em 7 dias sem nenhuma venda

    /** Tipos que cada verificador produz (para saber o que resolver quando ele roda bem). */
    private const TIPOS = [
        'promocoesMercadoLivre' => ['promo_acabou', 'promo_acabando', 'rebate', 'campanha_aberta'],
        'promocoesShopee' => ['promo_acabou', 'promo_acabando'],
        'reputacaoMercadoLivre' => ['reputacao'],
        'saudeShopee' => ['reputacao'],
        'adsMercadoLivre' => ['ads'],
        'campanhasMercadoLivre' => [],
        'adsShopee' => ['ads'],
        'campanhasShopee' => [],
        'parouDeVender' => ['parou_vender'],
        'semCusto' => ['sem_custo'],
    ];

    private array $alertas = [];

    public function __construct(
        private MercadoLivreApiService $ml,
        private ImportadorPedidosMercadoLivre $pedidosMl,
        private ShopeeApiService $shopee,
        private ImportadorPedidosShopee $pedidosShopee,
    ) {
    }

    /** Só lê as campanhas de ads (botão da tela de avaliação de ads). */
    public function atualizarCampanhas(): array
    {
        $erros = [];
        foreach (['campanhasMercadoLivre', 'campanhasShopee'] as $verificador) {
            try {
                $this->$verificador();
            } catch (\Throwable $erro) {
                $erros[$verificador] = $erro->getMessage();
                Log::warning("[Vigia] {$verificador} falhou", ['erro' => $erro->getMessage()]);
            }
        }

        return $erros;
    }

    /** @return array{alertas: int, novos: int, erros: array<string, string>} */
    public function verificar(): array
    {
        $erros = [];
        $rodaram = []; // "verificador|marketplace|loja" que terminou sem erro

        foreach (array_keys(self::TIPOS) as $verificador) {
            try {
                foreach ($this->$verificador() as $escopo) {
                    $rodaram[] = $escopo;
                }
            } catch (\Throwable $erro) {
                $erros[$verificador] = $erro->getMessage();
                Log::warning("[Vigia] {$verificador} falhou", ['erro' => $erro->getMessage()]);
            }
        }

        $novos = $this->sincronizar($rodaram);

        VigiaEstado::gravar('ultima_verificacao', [
            'quando' => now()->toIso8601String(),
            'erros' => $erros,
        ]);

        return ['alertas' => count($this->alertas), 'novos' => $novos, 'erros' => $erros];
    }

    // ------------------------------------------------------------------ Mercado Livre

    private function conexoesMl()
    {
        return MercadoLivreConnection::where('active', true)->orderBy('id')->get();
    }

    private function promocoesMercadoLivre(): array
    {
        $escopos = [];

        foreach ($this->conexoesMl() as $conexao) {
            $loja = $this->pedidosMl->lojaDaConexao($conexao);
            $promos = $this->ml->get($conexao, "/seller-promotions/users/{$conexao->mercadolivre_user_id}", ['app_version' => 'v2'])['results'] ?? [];
            $chaveEstado = "ml.promocoes.{$conexao->id}";
            $anterior = VigiaEstado::ler($chaveEstado, []);
            $atual = [];
            $titulos = [];
            $rebates = [];

            foreach ($promos as $promo) {
                $id = (string) $promo['id'];
                $tipo = (string) $promo['type'];
                $nome = trim((string) ($promo['name'] ?? '')) ?: $this->nomeTipoPromocao($tipo);
                $fim = $this->dataMl($promo['finish_date'] ?? null);
                $prazo = $this->dataMl($promo['deadline_date'] ?? null);

                $participando = $this->itensPromocao($conexao, $id, $tipo, 'started');
                $candidatos = $this->itensPromocao($conexao, $id, $tipo, 'candidate');

                if ($participando) {
                    $atual[$id] = ['nome' => $nome, 'fim' => $fim?->toIso8601String(), 'itens' => array_column($participando, 'id')];

                    if ($fim && $fim->isFuture() && $fim->lte(now()->addDays(self::DIAS_AVISO_FIM))) {
                        $this->alerta("promo_acabando.ml.{$id}.{$loja->id}", 'promo_acabando', 'atencao', 'mercadolivre', $loja,
                            "Promoção \"{$nome}\" acaba {$this->quando($fim)}",
                            count($participando) . ' anúncio(s) seus estão nela. Depois disso voltam ao preço cheio, se não entrarem em outra promoção.',
                            null, ['fim' => $fim->toIso8601String(), 'itens' => array_column($participando, 'id')]);
                    }
                }

                // oferta com rebate: o Mercado Livre paga parte do desconto
                foreach ($candidatos as $item) {
                    if ((float) ($item['meli_percentage'] ?? 0) > 0) {
                        $rebates[] = $item + ['_promo' => $nome, '_fim' => $fim];
                    }
                }

                // campanha aberta: dá para colocar anúncios até o prazo
                if ($candidatos && !$this->temRebate($candidatos) && (!$prazo || $prazo->isFuture())) {
                    $limite = $prazo ?? $fim;
                    $this->alerta("campanha_aberta.ml.{$id}.{$loja->id}", 'campanha_aberta', 'info', 'mercadolivre', $loja,
                        "Campanha \"{$nome}\": " . count($candidatos) . ' anúncio(s) podem entrar' . ($limite ? ' até ' . $limite->format('d/m') : ''),
                        'O desconto é todo seu (o Mercado Livre não paga parte). Vale para dar visibilidade, se a margem aguentar.',
                        null, ['itens' => array_column($candidatos, 'id')]);
                }
            }

            // promoções que estavam valendo e acabaram
            $acabadas = VigiaEstado::ler("ml.promocoes_acabadas.{$conexao->id}", []);
            foreach ($anterior as $id => $promo) {
                $fim = isset($promo['fim']) ? Carbon::parse($promo['fim']) : null;
                $sumiu = !isset($atual[$id]);
                if ($sumiu && !isset($acabadas[$id])) {
                    $acabadas[$id] = $promo + ['acabou_em' => ($fim && $fim->isPast() ? $fim : now())->toIso8601String()];
                }
            }
            foreach ($acabadas as $id => $promo) {
                $acabouEm = Carbon::parse($promo['acabou_em']);
                if ($acabouEm->lt(now()->subDays(self::DIAS_MOSTRA_ACABOU))) {
                    unset($acabadas[$id]);
                    continue;
                }
                $this->alerta("promo_acabou.ml.{$id}.{$loja->id}", 'promo_acabou', 'critico', 'mercadolivre', $loja,
                    "Promoção \"{$promo['nome']}\" acabou {$this->quando($acabouEm)}",
                    count($promo['itens'] ?? []) . ' anúncio(s) saíram do desconto. Confira se quer criar outra promoção para eles.',
                    null, ['itens' => $promo['itens'] ?? []]);
            }
            VigiaEstado::gravar("ml.promocoes_acabadas.{$conexao->id}", $acabadas);
            VigiaEstado::gravar($chaveEstado, $atual);

            // nomes e custos dos anúncios com rebate
            $titulos = $this->titulosMl($conexao, array_column($rebates, 'id'));
            foreach ($rebates as $item) {
                $meli = (float) $item['meli_percentage'];
                $vendedor = (float) ($item['seller_percentage'] ?? 0);
                $preco = (float) ($item['price'] ?? $item['suggestion_final_price'] ?? 0);
                $custo = $this->custoDoAnuncio($loja->id, (string) $item['id']);
                $boa = $meli >= $vendedor;
                $this->alerta("rebate.ml.{$item['id']}.{$this->slug($item['_promo'])}", 'rebate', $boa ? 'oportunidade' : 'info', 'mercadolivre', $loja,
                    ($boa ? 'Oferta boa com rebate: ' : 'Rebate pequeno: ') . ($titulos[$item['id']]['titulo'] ?? $item['id']),
                    sprintf('"%s": sai de R$ %s por R$ %s. O Mercado Livre paga %s%% do desconto e você %s%%.%s%s',
                        $item['_promo'],
                        $this->moeda((float) ($item['original_price'] ?? 0)),
                        $this->moeda($preco),
                        $this->numero($meli),
                        $this->numero($vendedor),
                        $custo !== null ? ' Seu custo: R$ ' . $this->moeda($custo) . '.' : '',
                        $item['_fim'] ? ' Vale até ' . $item['_fim']->format('d/m') . '.' : ''),
                    $titulos[$item['id']]['link'] ?? null,
                    ['meli' => $meli, 'vendedor' => $vendedor, 'preco' => $preco]);
            }

            $escopos[] = "promocoesMercadoLivre|mercadolivre|{$loja->id}";
        }

        return $escopos;
    }

    private function itensPromocao(MercadoLivreConnection $conexao, string $id, string $tipo, string $status): array
    {
        $resposta = $this->ml->get($conexao, "/seller-promotions/promotions/{$id}/items", [
            'promotion_type' => $tipo,
            'status' => $status,
            'app_version' => 'v2',
            'limit' => 50,
        ]);

        return $resposta['results'] ?? [];
    }

    private function temRebate(array $itens): bool
    {
        foreach ($itens as $item) {
            if ((float) ($item['meli_percentage'] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    private function titulosMl(MercadoLivreConnection $conexao, array $ids): array
    {
        $titulos = [];

        foreach (array_chunk(array_values(array_unique($ids)), 20) as $lote) {
            $resposta = $this->ml->get($conexao, '/items', ['ids' => implode(',', $lote), 'attributes' => 'id,title,permalink']);
            foreach ($resposta as $linha) {
                $corpo = $linha['body'] ?? [];
                if (!empty($corpo['id'])) {
                    $titulos[$corpo['id']] = ['titulo' => $corpo['title'] ?? $corpo['id'], 'link' => $corpo['permalink'] ?? null];
                }
            }
        }

        return $titulos;
    }

    private function reputacaoMercadoLivre(): array
    {
        $escopos = [];

        foreach ($this->conexoesMl() as $conexao) {
            $loja = $this->pedidosMl->lojaDaConexao($conexao);
            $reputacao = $this->ml->get($conexao, "/users/{$conexao->mercadolivre_user_id}")['seller_reputation'] ?? [];
            $nivel = (string) ($reputacao['level_id'] ?? '');
            $metricas = $reputacao['metrics'] ?? [];
            $taxas = [
                'atrasos' => ['nome' => 'envios com atraso', 'taxa' => (float) ($metricas['delayed_handling_time']['rate'] ?? 0), 'qtd' => (int) ($metricas['delayed_handling_time']['value'] ?? 0), 'atencao' => 0.05],
                'reclamacoes' => ['nome' => 'reclamações', 'taxa' => (float) ($metricas['claims']['rate'] ?? 0), 'qtd' => (int) ($metricas['claims']['value'] ?? 0), 'atencao' => 0.01],
                'cancelamentos' => ['nome' => 'cancelamentos', 'taxa' => (float) ($metricas['cancellations']['rate'] ?? 0), 'qtd' => (int) ($metricas['cancellations']['value'] ?? 0), 'atencao' => 0.01],
            ];

            VigiaEstado::gravar("saude.mercadolivre.{$loja->id}", [
                'loja' => $loja->nome,
                'marketplace' => 'mercadolivre',
                'cor' => $this->corReputacao($nivel),
                'texto' => $this->textoReputacao($nivel),
                'metricas' => collect($taxas)->map(fn ($t) => ['nome' => $t['nome'], 'valor' => $this->numero($t['taxa'] * 100) . '%', 'ruim' => $t['taxa'] >= $t['atencao']])->values()->all(),
                'vendas_60d' => (int) ($metricas['sales']['completed'] ?? 0),
            ]);

            if ($nivel !== '' && $nivel !== '5_green') {
                $this->alerta("reputacao.ml.nivel.{$loja->id}", 'reputacao', str_starts_with($nivel, '4') ? 'atencao' : 'critico', 'mercadolivre', $loja,
                    "Reputação no Mercado Livre caiu para {$this->textoReputacao($nivel)}",
                    'Com reputação abaixo do verde, os anúncios aparecem menos e o frete grátis pode ficar mais caro.');
            }

            foreach ($taxas as $chave => $taxa) {
                if ($taxa['taxa'] >= $taxa['atencao']) {
                    $this->alerta("reputacao.ml.{$chave}.{$loja->id}", 'reputacao', 'atencao', 'mercadolivre', $loja,
                        'Muitos ' . $taxa['nome'] . ': ' . $this->numero($taxa['taxa'] * 100) . '% nos últimos 60 dias',
                        "{$taxa['qtd']} caso(s). Se continuar subindo, a reputação pode sair do verde.");
                }
            }

            $escopos[] = "reputacaoMercadoLivre|mercadolivre|{$loja->id}";
        }

        return $escopos;
    }

    private function adsMercadoLivre(): array
    {
        $escopos = [];

        foreach ($this->conexoesMl() as $conexao) {
            $loja = $this->pedidosMl->lojaDaConexao($conexao);
            $anunciante = collect($this->ml->get($conexao, '/advertising/advertisers', ['product_id' => 'PADS'], ['Api-Version' => '1'])['advertisers'] ?? [])
                ->firstWhere('site_id', 'MLB')['advertiser_id'] ?? null;

            if ($anunciante) {
                $campanhas = $this->ml->get($conexao, "/advertising/MLB/advertisers/{$anunciante}/product_ads/campaigns/search", [
                    'limit' => 50,
                    'offset' => 0,
                    'date_from' => now()->subDays(6)->toDateString(),
                    'date_to' => now()->toDateString(),
                    'metrics' => 'cost,clicks,total_amount,units_quantity',
                ], ['api-version' => '2'])['results'] ?? [];

                foreach ($campanhas as $campanha) {
                    $this->avaliarAds("ml.{$campanha['id']}", 'mercadolivre', $loja,
                        'Campanha "' . ($campanha['name'] ?? $campanha['id']) . '"',
                        (float) ($campanha['metrics']['cost'] ?? 0),
                        (float) ($campanha['metrics']['total_amount'] ?? 0));
                }
            }

            $escopos[] = "adsMercadoLivre|mercadolivre|{$loja->id}";
        }

        return $escopos;
    }

    /**
     * Histórico das campanhas de ads do Mercado Livre para o quadro "Campanhas":
     * série diária (30 dias), configuração (ROAS objetivo, orçamento) com as mudanças,
     * e os anúncios da campanha com a margem de cada um (do nosso banco).
     */
    private function campanhasMercadoLivre(): array
    {
        $escopos = [];
        $ate = Carbon::today();
        $de = $ate->copy()->subDays(29);

        foreach ($this->conexoesMl() as $conexao) {
            $loja = $this->pedidosMl->lojaDaConexao($conexao);
            $anunciante = collect($this->ml->get($conexao, '/advertising/advertisers', ['product_id' => 'PADS'], ['Api-Version' => '1'])['advertisers'] ?? [])
                ->firstWhere('site_id', 'MLB')['advertiser_id'] ?? null;
            if (!$anunciante) {
                continue;
            }

            $campanhas = $this->ml->get($conexao, "/advertising/MLB/advertisers/{$anunciante}/product_ads/campaigns/search", [
                'limit' => 50, 'offset' => 0, 'date_from' => $de->toDateString(), 'date_to' => $ate->toDateString(), 'metrics' => 'cost',
            ], ['api-version' => '2'])['results'] ?? [];

            $margens = $this->margensPorAnuncio($loja->id, $de, 'mercadolivre');
            $metricasAnuncio = 'cost,clicks,total_amount,direct_amount,units_quantity';
            $anuncios7 = $this->anunciosMl($conexao, $anunciante, $ate->copy()->subDays(6), $ate, $metricasAnuncio);
            $anuncios30 = $this->anunciosMl($conexao, $anunciante, $de, $ate, $metricasAnuncio);

            foreach ($campanhas as $campanha) {
                $ativa = ($campanha['status'] ?? '') === 'active';
                if (!$ativa && (float) ($campanha['metrics']['cost'] ?? 0) <= 0) {
                    continue;
                }

                $id = (string) $campanha['id'];
                $serie = $this->ml->get($conexao, "/advertising/MLB/product_ads/campaigns/{$id}", [
                    'date_from' => $de->toDateString(), 'date_to' => $ate->toDateString(),
                    'metrics' => 'cost,clicks,prints,total_amount,direct_amount,units_quantity,lost_impression_share_by_budget,lost_impression_share_by_ad_rank',
                    'aggregation_type' => 'DAILY',
                ], ['api-version' => '2'])['results'] ?? [];

                // histórico de configuração: grava quando o ROAS, o orçamento ou a situação mudam
                $historico = VigiaEstado::ler("ads.ml.config.{$id}", []);
                $config = ['roas' => (float) ($campanha['roas_target'] ?? 0), 'orcamento' => (float) ($campanha['budget'] ?? 0), 'status' => $campanha['status'] ?? ''];
                $ultima = end($historico) ?: null;
                if (!$ultima || $ultima['roas'] != $config['roas'] || $ultima['orcamento'] != $config['orcamento'] || $ultima['status'] !== $config['status']) {
                    $desde = $ultima ? now() : Carbon::parse($campanha['last_updated'] ?? now())->setTimezone(config('app.timezone'));
                    $historico[] = $config + ['desde' => $desde->toIso8601String()];
                    VigiaEstado::gravar("ads.ml.config.{$id}", $historico);
                }

                $anuncios = [];
                foreach ($anuncios30 as $anuncio) {
                    if ((string) ($anuncio['campaign_id'] ?? '') !== $id) {
                        continue;
                    }
                    $item = (string) $anuncio['item_id'];
                    $m7 = collect($anuncios7)->firstWhere('item_id', $item)['metrics'] ?? [];
                    $m30 = $anuncio['metrics'] ?? [];
                    if ((float) ($m30['cost'] ?? 0) <= 0 && ($anuncio['status'] ?? '') !== 'active') {
                        continue;
                    }
                    $anuncios[] = [
                        'item' => $item,
                        'titulo' => $anuncio['title'] ?? $item,
                        'status' => $anuncio['status'] ?? '',
                        'margem' => $margens[$item] ?? null,
                        'gasto7' => (float) ($m7['cost'] ?? 0),
                        'vendas7' => (float) ($m7['total_amount'] ?? 0),
                        'gasto30' => (float) ($m30['cost'] ?? 0),
                        'vendas30' => (float) ($m30['total_amount'] ?? 0),
                        'unidades30' => (int) ($m30['units_quantity'] ?? 0),
                    ];
                }

                VigiaEstado::gravar("ads.ml.campanha.{$id}", [
                    'id' => $id,
                    'nome' => $campanha['name'] ?? $id,
                    'loja' => $loja->nome,
                    'loja_id' => $loja->id,
                    'marketplace' => 'mercadolivre',
                    'status' => $campanha['status'] ?? '',
                    'roas_meta' => $config['roas'],
                    'orcamento' => $config['orcamento'],
                    'historico' => $historico,
                    'anuncios' => $anuncios,
                    'serie' => array_map(fn ($dia) => [
                        'data' => $dia['date'],
                        'gasto' => (float) ($dia['cost'] ?? 0),
                        'vendas' => (float) ($dia['total_amount'] ?? 0),
                        'cliques' => (int) ($dia['clicks'] ?? 0),
                        'impressoes' => (int) ($dia['prints'] ?? 0),
                        'unidades' => (int) ($dia['units_quantity'] ?? 0),
                        'perda_orcamento' => (float) ($dia['lost_impression_share_by_budget'] ?? 0),
                        'perda_lance' => (float) ($dia['lost_impression_share_by_ad_rank'] ?? 0),
                    ], $serie),
                    'atualizado' => now()->toIso8601String(),
                ]);
            }

            $escopos[] = "campanhasMercadoLivre|mercadolivre|{$loja->id}";
        }

        return $escopos;
    }

    private function anunciosMl(MercadoLivreConnection $conexao, string $anunciante, Carbon $de, Carbon $ate, string $metricas): array
    {
        return $this->ml->get($conexao, "/advertising/MLB/advertisers/{$anunciante}/product_ads/ads/search", [
            'limit' => 100, 'offset' => 0, 'date_from' => $de->toDateString(), 'date_to' => $ate->toDateString(), 'metrics' => $metricas,
        ], ['api-version' => '2'])['results'] ?? [];
    }

    /** Margem antes do ads de cada anúncio (o que sobra depois de taxas e custo, sobre o preço de venda). */
    private function margensPorAnuncio(int $lojaId, Carbon $de, string $marketplace): array
    {
        $custos = [];
        foreach (CatalogoVinculo::with('variacao')->where('loja_id', $lojaId)->get() as $vinculo) {
            $custos[(string) $vinculo->sku_marketplace] = $vinculo->variacao?->custoEfetivo();
        }

        $soma = [];
        foreach (PedidoMarketplace::where('marketplace', $marketplace)->where('loja_id', $lojaId)->where('data_pedido', '>=', $de->toDateString())->get(['pedido_completo']) as $pedido) {
            foreach ($pedido->pedido_completo ?? [] as $item) {
                $custo = $custos[(string) ($item['sku_id'] ?? '')] ?? null;
                $venda = (float) ($item['venda_liquida'] ?? $item['subtotal'] ?? 0);
                if (!$custo || $venda <= 0) {
                    continue;
                }
                $anuncio = (string) ($item['anuncio'] ?? $item['sku_id']);
                $quantidade = max(1, (int) ($item['quantidade'] ?? 1));
                $soma[$anuncio]['venda'] = ($soma[$anuncio]['venda'] ?? 0) + $venda;
                $soma[$anuncio]['sobra'] = ($soma[$anuncio]['sobra'] ?? 0) + (float) ($item['valor_receber'] ?? 0) - $custo * $quantidade;
            }
        }

        return array_map(fn ($s) => round($s['sobra'] / $s['venda'], 4), $soma);
    }

    // ------------------------------------------------------------------ Shopee

    private function lojasShopee(): array
    {
        $lojas = [];

        foreach (ShopeeConnection::orderBy('id')->get() as $conexao) {
            $lojas[] = [$this->shopee->paraConexao($conexao), $this->pedidosShopee->paraConexao($conexao)->loja()];
        }

        return $lojas;
    }

    private function promocoesShopee(): array
    {
        $escopos = [];

        foreach ($this->lojasShopee() as [$api, $loja]) {
            $ativas = $this->descontosShopee($api, 'ongoing');
            $futuras = $this->descontosShopee($api, 'upcoming');
            $expiradas = $this->descontosShopee($api, 'expired');

            $itensCobertos = [];
            foreach (array_merge($ativas, $futuras) as $desconto) {
                foreach ($this->itensDescontoShopee($api, (int) $desconto['discount_id']) as $item) {
                    $itensCobertos[(string) $item['item_id']] = true;
                }
            }

            foreach ($ativas as $desconto) {
                $fim = Carbon::createFromTimestamp((int) $desconto['end_time'], config('app.timezone'));
                if ($fim->lte(now()->addDays(self::DIAS_AVISO_FIM))) {
                    $this->alerta("promo_acabando.shopee.{$desconto['discount_id']}", 'promo_acabando', 'atencao', 'shopee', $loja,
                        "Promoção \"{$this->limpo($desconto['discount_name'])}\" acaba {$this->quando($fim)}",
                        'Depois disso os produtos voltam ao preço cheio, se não estiverem em outra promoção.');
                }
            }

            foreach ($expiradas as $desconto) {
                $fim = Carbon::createFromTimestamp((int) $desconto['end_time'], config('app.timezone'));
                if ($fim->lt(now()->subDays(self::DIAS_MOSTRA_ACABOU))) {
                    continue;
                }

                $semDesconto = array_filter(
                    $this->itensDescontoShopee($api, (int) $desconto['discount_id']),
                    fn ($item) => !isset($itensCobertos[(string) $item['item_id']])
                );

                if ($semDesconto) {
                    $nomes = array_slice(array_map(fn ($i) => $this->limpo($i['item_name'] ?? (string) $i['item_id']), $semDesconto), 0, 3);
                    $this->alerta("promo_acabou.shopee.{$desconto['discount_id']}", 'promo_acabou', 'critico', 'shopee', $loja,
                        "Promoção \"{$this->limpo($desconto['discount_name'])}\" acabou {$this->quando($fim)}",
                        count($semDesconto) . ' produto(s) ficaram sem nenhum desconto: ' . implode('; ', $nomes) . (count($semDesconto) > 3 ? '…' : '.'),
                        null, ['itens' => array_column($semDesconto, 'item_id')]);
                }
            }

            $escopos[] = "promocoesShopee|shopee|{$loja->id}";
        }

        return $escopos;
    }

    private function descontosShopee(ShopeeApiService $api, string $status): array
    {
        $resposta = $api->get('/api/v2/discount/get_discount_list', ['discount_status' => $status, 'page_no' => 1, 'page_size' => 100]);

        if (!empty($resposta['error'])) {
            throw new \RuntimeException($resposta['message'] ?: $resposta['error']);
        }

        return $resposta['response']['discount_list'] ?? [];
    }

    private array $cacheItensDesconto = [];

    private function itensDescontoShopee(ShopeeApiService $api, int $descontoId): array
    {
        return $this->cacheItensDesconto[$descontoId] ??= $api->get('/api/v2/discount/get_discount', [
            'discount_id' => $descontoId,
            'page_no' => 1,
            'page_size' => 100,
        ])['response']['item_list'] ?? [];
    }

    private function saudeShopee(): array
    {
        $escopos = [];
        $nomes = [
            'late_shipment_rate' => 'Envios com atraso',
            'non_fulfillment_rate' => 'Pedidos não atendidos',
            'cancellation_rate' => 'Cancelamentos',
            'return_refund_rate' => 'Devoluções e reembolsos',
            'response_rate' => 'Resposta no chat',
            'average_response_time' => 'Tempo de resposta no chat',
            'preparation_time' => 'Tempo de preparo',
            'fast_handover_rate' => 'Postagem rápida',
            'shop_rating' => 'Nota da loja',
            'penalty_points' => 'Pontos de penalidade',
        ];

        foreach ($this->lojasShopee() as [$api, $loja]) {
            $resposta = $api->get('/api/v2/account_health/get_shop_performance', []);
            if (!empty($resposta['error'])) {
                throw new \RuntimeException($resposta['message'] ?: $resposta['error']);
            }

            $saude = $resposta['response'] ?? [];
            $ruins = [];
            $metricas = [];

            foreach ($saude['metric_list'] ?? [] as $metrica) {
                $valor = $metrica['current_period'] ?? null;
                $alvo = $metrica['target']['value'] ?? null;
                if ($valor === null || $alvo === null || !isset($nomes[$metrica['metric_name']])) {
                    continue;
                }
                $comparador = $metrica['target']['comparator'] ?? '<';
                $ok = match ($comparador) {
                    '<' => $valor < $alvo, '<=' => $valor <= $alvo, '>' => $valor > $alvo, '>=' => $valor >= $alvo, default => true,
                };
                $sufixo = ((int) ($metrica['unit'] ?? 0)) === 2 ? '%' : '';
                $metricas[] = ['nome' => $nomes[$metrica['metric_name']], 'valor' => $this->numero((float) $valor) . $sufixo, 'ruim' => !$ok];
                if (!$ok) {
                    $ruins[] = "{$nomes[$metrica['metric_name']]}: {$this->numero((float) $valor)}{$sufixo} (meta {$comparador} {$this->numero((float) $alvo)}{$sufixo})";
                }
            }

            $nota = (int) ($saude['overall_performance']['rating'] ?? 0);
            VigiaEstado::gravar("saude.shopee.{$loja->id}", [
                'loja' => $loja->nome,
                'marketplace' => 'shopee',
                'cor' => $nota >= 3 ? 'verde' : ($nota === 2 ? 'amarelo' : 'vermelho'),
                'texto' => [1 => 'Ruim', 2 => 'Precisa melhorar', 3 => 'Boa', 4 => 'Excelente'][$nota] ?? 'Sem nota',
                'metricas' => $metricas,
            ]);

            if ($ruins) {
                $this->alerta("reputacao.shopee.{$loja->id}", 'reputacao', 'atencao', 'shopee', $loja,
                    'Saúde da loja Shopee: ' . count($ruins) . ' ponto(s) fora da meta',
                    implode('. ', $ruins) . '.');
            }

            $escopos[] = "saudeShopee|shopee|{$loja->id}";
        }

        return $escopos;
    }

    private function adsShopee(): array
    {
        $escopos = [];

        foreach ($this->lojasShopee() as [$api, $loja]) {
            $resposta = $api->get('/api/v2/ads/get_all_cpc_ads_daily_performance', [
                'start_date' => now()->subDays(6)->format('d-m-Y'),
                'end_date' => now()->format('d-m-Y'),
            ]);
            if (!empty($resposta['error'])) {
                throw new \RuntimeException($resposta['message'] ?: $resposta['error']);
            }

            $linhas = collect($resposta['response'] ?? []);
            $this->avaliarAds("shopee.{$loja->id}", 'shopee', $loja, 'Shopee Ads',
                (float) $linhas->sum('expense'), (float) $linhas->sum('broad_gmv'));

            $escopos[] = "adsShopee|shopee|{$loja->id}";
        }

        return $escopos;
    }

    /** Campanhas de ads da Shopee: configuração, histórico e série diária (só leitura). */
    private function campanhasShopee(): array
    {
        $escopos = [];
        $ate = Carbon::yesterday();
        $de = $ate->copy()->subDays(29);

        foreach ($this->lojasShopee() as [$api, $loja]) {
            $lista = $this->shopeeOk($api->get('/api/v2/ads/get_product_level_campaign_id_list', ['ad_type' => 'all', 'offset' => 0, 'limit' => 100]));
            $ids = array_column($lista['campaign_list'] ?? [], 'campaign_id');
            if (!$ids) {
                $escopos[] = "campanhasShopee|shopee|{$loja->id}";
                continue;
            }

            $config = [];
            $desempenho = [];
            foreach (array_chunk($ids, 100) as $lote) {
                $texto = implode(',', $lote);
                foreach ($this->shopeeOk($api->get('/api/v2/ads/get_product_level_campaign_setting_info', ['campaign_id_list' => $texto, 'info_type_list' => '1,2,3,4']))['campaign_list'] ?? [] as $c) {
                    $config[$c['campaign_id']] = $c;
                }
                foreach ($this->shopeeOk($api->get('/api/v2/ads/get_product_campaign_daily_performance', [
                    'start_date' => $de->format('d-m-Y'), 'end_date' => $ate->format('d-m-Y'), 'campaign_id_list' => $texto,
                ]))['campaign_list'] ?? [] as $c) {
                    $desempenho[$c['campaign_id']] = $c['metrics_list'] ?? [];
                }
            }

            $margens = $this->margensPorAnuncio($loja->id, $de, 'shopee');
            $limite7 = $ate->copy()->subDays(6)->toDateString();

            foreach ($config as $id => $c) {
                $info = $c['common_info'] ?? [];
                $status = ($info['campaign_status'] ?? '') === 'ongoing' ? 'active' : ($info['campaign_status'] ?? '');
                $serie = collect($desempenho[$id] ?? [])->map(fn ($dia) => [
                    'data' => Carbon::createFromFormat('d-m-Y', $dia['date'])->toDateString(),
                    'gasto' => (float) ($dia['expense'] ?? 0),
                    'vendas' => (float) ($dia['broad_gmv'] ?? 0),
                    'cliques' => (int) ($dia['clicks'] ?? 0),
                    'impressoes' => (int) ($dia['impression'] ?? 0),
                    'unidades' => (int) ($dia['broad_order_amount'] ?? $dia['broad_order'] ?? 0),
                    'perda_orcamento' => 0.0,
                    'perda_lance' => 0.0,
                ])->sortBy('data')->values();

                if ($status !== 'active' && $serie->sum('gasto') <= 0) {
                    continue;
                }

                $id = (string) $id;
                $roas = (float) ($c['auto_bidding_info']['roas_target'] ?? 0);
                $historico = $this->historicoConfig("ads.shopee.config.{$id}", [
                    'roas' => $roas, 'orcamento' => (float) ($info['campaign_budget'] ?? 0), 'status' => $status,
                ], Carbon::createFromTimestamp($info['campaign_duration']['start_time'] ?? now()->timestamp));

                // a Shopee não separa métricas por produto dentro da campanha: uma linha com os itens dela
                $itens = array_map('strval', $info['item_id_list'] ?? []);
                $comMargem = array_values(array_filter(array_map(fn ($i) => $margens[$i] ?? null, $itens), fn ($m) => $m !== null));
                $ultimos7 = $serie->filter(fn ($d) => $d['data'] >= $limite7);

                VigiaEstado::gravar("ads.shopee.campanha.{$id}", [
                    'id' => $id,
                    'nome' => $info['ad_name'] ?? $id,
                    'loja' => $loja->nome,
                    'loja_id' => $loja->id,
                    'marketplace' => 'shopee',
                    'status' => $status,
                    'roas_meta' => $roas,
                    'orcamento' => (float) ($info['campaign_budget'] ?? 0),
                    'historico' => $historico,
                    'anuncios' => [[
                        'item' => implode(', ', $itens),
                        'titulo' => $info['ad_name'] ?? $id,
                        'status' => $status,
                        'margem' => $comMargem ? array_sum($comMargem) / count($comMargem) : null,
                        'gasto7' => (float) $ultimos7->sum('gasto'),
                        'vendas7' => (float) $ultimos7->sum('vendas'),
                        'gasto30' => (float) $serie->sum('gasto'),
                        'vendas30' => (float) $serie->sum('vendas'),
                        'unidades30' => (int) $serie->sum('unidades'),
                    ]],
                    'serie' => $serie->all(),
                    'atualizado' => now()->toIso8601String(),
                ]);
            }

            $escopos[] = "campanhasShopee|shopee|{$loja->id}";
        }

        return $escopos;
    }

    private function shopeeOk(array $resposta): array
    {
        if (!empty($resposta['error'])) {
            throw new \RuntimeException($resposta['message'] ?: $resposta['error']);
        }

        return $resposta['response'] ?? [];
    }

    /** Guarda uma linha nova quando ROAS, orçamento ou situação mudam; devolve o histórico. */
    private function historicoConfig(string $chave, array $config, Carbon $inicio): array
    {
        $historico = VigiaEstado::ler($chave, []);
        $ultima = end($historico) ?: null;
        if (!$ultima || $ultima['roas'] != $config['roas'] || $ultima['orcamento'] != $config['orcamento'] || $ultima['status'] !== $config['status']) {
            $historico[] = $config + ['desde' => ($ultima ? now() : $inicio->setTimezone(config('app.timezone')))->toIso8601String()];
            VigiaEstado::gravar($chave, $historico);
        }

        return $historico;
    }

    // ------------------------------------------------------------------ Nosso banco

    private function avaliarAds(string $id, string $marketplace, Loja $loja, string $nome, float $gasto, float $vendas): void
    {
        if ($gasto >= self::MINIMO_ADS_SEM_VENDA && $vendas <= 0) {
            $this->alerta("ads.sem_venda.{$id}", 'ads', 'critico', $marketplace, $loja,
                "{$nome} gastou R$ {$this->moeda($gasto)} em 7 dias sem vender nada",
                'Vale pausar ou trocar os produtos dessa campanha.');
        } elseif ($vendas > 0 && $gasto / $vendas > self::LIMITE_ACOS && $gasto >= self::MINIMO_ADS_SEM_VENDA) {
            $this->alerta("ads.caro.{$id}", 'ads', 'atencao', $marketplace, $loja,
                "{$nome} está caro: " . $this->numero($gasto / $vendas * 100) . '% das vendas vão para anúncio',
                "Nos últimos 7 dias: gasto R$ {$this->moeda($gasto)} para vender R$ {$this->moeda($vendas)} pelos anúncios.");
        }
    }

    /** Produto que vendia bem e parou (por marketplace e conta). */
    private function parouDeVender(): array
    {
        $catalogo = $this->mapaCatalogo();
        $hoje = Carbon::today();
        $recente = [];
        $antes = [];
        $nomes = [];
        $ultimaVenda = [];

        $pedidos = PedidoMarketplace::where('data_pedido', '>=', $hoje->copy()->subDays(37)->toDateString())
            ->whereIn('marketplace', ['mercadolivre', 'shopee', 'tiktok'])
            ->get(['loja_id', 'marketplace', 'data_pedido', 'pedido_completo']);

        foreach ($pedidos as $pedido) {
            $ultimos7 = $pedido->data_pedido->gte($hoje->copy()->subDays(7));
            foreach ($pedido->pedido_completo ?? [] as $item) {
                $produto = $catalogo[$pedido->loja_id . '|' . ($item['sku_id'] ?? '')] ?? null;
                if (!$produto) {
                    continue;
                }
                $chave = "{$pedido->marketplace}|{$pedido->loja_id}|{$produto->id}";
                $nomes[$chave] = $produto->nome;
                $qtd = (int) ($item['quantidade'] ?? 1);
                $ultimos7 ? ($recente[$chave] = ($recente[$chave] ?? 0) + $qtd) : ($antes[$chave] = ($antes[$chave] ?? 0) + $qtd);
                $ultimaVenda[$chave] = max($ultimaVenda[$chave] ?? $pedido->data_pedido, $pedido->data_pedido);
            }
        }

        foreach ($antes as $chave => $qtd) {
            if ($qtd >= 4 && empty($recente[$chave])) {
                [$marketplace, $lojaId] = explode('|', $chave);
                $dias = (int) $ultimaVenda[$chave]->diffInDays($hoje);
                $this->alerta("parou_vender.{$chave}", 'parou_vender', 'atencao', $marketplace, Loja::find($lojaId),
                    "Parou de vender: {$nomes[$chave]}",
                    "Última venda em {$ultimaVenda[$chave]->format('d/m')} (há {$dias} dias). Antes vendia: {$qtd} unidade(s) no mês. Confira estoque, preço, anúncio pausado ou promoção que acabou.");
            }
        }

        return ['parouDeVender|*|*'];
    }

    private function semCusto(): array
    {
        $total = PedidoMarketplace::where('data_pedido', '>=', now()->subDays(30)->toDateString())->whereNull('lucro')->count();

        if ($total > 0) {
            $this->alerta('sem_custo.geral', 'sem_custo', 'info', null, null,
                "{$total} pedido(s) dos últimos 30 dias sem custo do produto",
                'Sem o custo, o lucro desses pedidos fica de fora das contas. Preencha em Meus produtos → filtro "Sem custo".',
                route('catalogo.produtos', ['filtro' => 'sem_custo']));
        }

        return ['semCusto|*|*'];
    }

    // ------------------------------------------------------------------ Gravação

    private function alerta(string $chave, string $tipo, string $nivel, ?string $marketplace, ?Loja $loja, string $titulo, ?string $detalhe = null, ?string $link = null, ?array $dados = null): void
    {
        $this->alertas[$chave] = compact('chave', 'tipo', 'nivel', 'marketplace', 'titulo', 'detalhe', 'link', 'dados') + ['loja_id' => $loja?->id];
    }

    /** Grava os alertas novos/atualizados e resolve os que sumiram (só dos verificadores que rodaram bem). */
    private function sincronizar(array $rodaram): int
    {
        $novos = 0;

        foreach ($this->alertas as $chave => $dados) {
            $existente = VigiaAlerta::where('chave', $chave)->first();
            $agora = now();

            if (!$existente) {
                VigiaAlerta::create($dados + ['visto_por_ultimo_em' => $agora]);
                $novos++;
                continue;
            }

            $voltou = $existente->resolvido_em !== null;
            $existente->update($dados + [
                'visto_por_ultimo_em' => $agora,
                'resolvido_em' => null,
                'visto_em' => $voltou ? null : $existente->visto_em, // voltou a acontecer: aparece de novo
            ]);
            $novos += $voltou ? 1 : 0;
        }

        // escopos "verificador|marketplace|loja" que terminaram sem erro
        $abertos = VigiaAlerta::whereNull('resolvido_em')->whereNotIn('chave', array_keys($this->alertas))->get();
        foreach ($abertos as $alerta) {
            foreach ($rodaram as $escopo) {
                [$verificador, $marketplace, $loja] = explode('|', $escopo);
                $mesmoTipo = in_array($alerta->tipo, self::TIPOS[$verificador], true);
                $mesmoMarketplace = $marketplace === '*' || $alerta->marketplace === $marketplace;
                $mesmaLoja = $loja === '*' || (string) $alerta->loja_id === $loja;
                if ($mesmoTipo && $mesmoMarketplace && $mesmaLoja) {
                    $alerta->update(['resolvido_em' => now()]);
                    break;
                }
            }
        }

        return $novos;
    }

    // ------------------------------------------------------------------ Ajudantes

    private ?array $mapa = null;

    private function mapaCatalogo(): array
    {
        if ($this->mapa === null) {
            $this->mapa = [];
            foreach (CatalogoVinculo::with('variacao.produto')->get() as $vinculo) {
                if ($produto = $vinculo->variacao?->produto) {
                    $this->mapa[$vinculo->loja_id . '|' . $vinculo->sku_marketplace] = $produto;
                }
            }
        }

        return $this->mapa;
    }

    private function custoDoAnuncio(int $lojaId, string $anuncio): ?float
    {
        $vinculo = CatalogoVinculo::with('variacao')->where('loja_id', $lojaId)->where('sku_marketplace', $anuncio)->first();
        $custo = $vinculo?->variacao?->custoEfetivo();

        return $custo && $custo > 0 ? (float) $custo : null;
    }

    private function dataMl(?string $texto): ?Carbon
    {
        return $texto ? Carbon::parse($texto)->setTimezone(config('app.timezone')) : null;
    }

    private function quando(Carbon $data): string
    {
        $dias = (int) Carbon::today()->diffInDays($data->copy()->startOfDay(), false);

        return match (true) {
            $dias === 0 => 'hoje às ' . $data->format('H:i'),
            $dias === 1 => 'amanhã às ' . $data->format('H:i'),
            $dias === -1 => 'ontem',
            $dias < 0 => 'em ' . $data->format('d/m'),
            default => 'em ' . $data->format('d/m') . " (daqui a {$dias} dias)",
        };
    }

    private function nomeTipoPromocao(string $tipo): string
    {
        return [
            'DEAL' => 'Campanha do Mercado Livre', 'LIGHTNING' => 'Oferta relâmpago', 'SMART_LIGHTNING' => 'Oferta relâmpago',
            'SMART' => 'Campanha com co-participação', 'PRICE_MATCHING' => 'Preço competitivo', 'MARKETPLACE_CAMPAIGN' => 'Campanha do Mercado Livre',
            'SELLER_CAMPAIGN' => 'Sua campanha', 'PRICE_DISCOUNT' => 'Desconto no anúncio', 'DOD' => 'Oferta do dia', 'VOLUME' => 'Desconto por quantidade',
        ][$tipo] ?? $tipo;
    }

    private function corReputacao(string $nivel): string
    {
        return match (true) {
            $nivel === '5_green' => 'verde',
            str_starts_with($nivel, '4') => 'verde-claro',
            str_starts_with($nivel, '3') => 'amarelo',
            str_starts_with($nivel, '2') => 'laranja',
            str_starts_with($nivel, '1') => 'vermelho',
            default => 'cinza',
        };
    }

    private function textoReputacao(string $nivel): string
    {
        return ['verde' => 'Verde', 'verde-claro' => 'Verde-claro', 'amarelo' => 'Amarela', 'laranja' => 'Laranja', 'vermelho' => 'Vermelha'][$this->corReputacao($nivel)] ?? 'Sem reputação';
    }

    private function moeda(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    private function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 1, ',', '.'), '0'), ',');
    }

    private function limpo(?string $texto): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $texto));
    }

    private function slug(string $texto): string
    {
        return substr(md5($texto), 0, 8);
    }
}
