<?php

namespace App\Services\MercadoLivre;

use App\Models\CustoAds;
use App\Models\MercadoLivreConnection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Busca o gasto diário com Mercado Livre Ads (Product Ads) de uma conta e grava em custos_ads,
 * um lançamento por dia, com a conta (loja) e marketplace = mercadolivre, origem = api.
 * Só roda quando chamado (botão no painel ou comando) — nunca ao abrir a tela.
 */
class ImportadorAdsMercadoLivre
{
    private const DIAS_POR_CONSULTA = 30;
    public const DIAS_DISPONIVEIS = 90;

    public function __construct(
        private MercadoLivreApiService $api,
        private ImportadorPedidosMercadoLivre $pedidos,
    ) {
    }

    /** @return array{dias: int, total: float} */
    public function importar(MercadoLivreConnection $conexao, Carbon $inicio, Carbon $fim): array
    {
        // o Mercado Livre só guarda métricas de ads dos últimos 90 dias
        $inicio = $inicio->copy()->max(Carbon::today()->subDays(self::DIAS_DISPONIVEIS - 1));
        $fim = $fim->copy()->min(Carbon::today());

        if ($inicio->gt($fim)) {
            return ['dias' => 0, 'total' => 0.0];
        }

        $loja = $this->pedidos->lojaDaConexao($conexao);
        $anunciante = $this->anunciante($conexao);

        if (!$anunciante) {
            return ['dias' => 0, 'total' => 0.0];
        }

        $porDia = [];
        $janela = $inicio->copy()->startOfDay();

        while ($janela->lte($fim)) {
            $ate = $janela->copy()->addDays(self::DIAS_POR_CONSULTA - 1)->min($fim->copy()->startOfDay());

            $resposta = $this->api->get(
                $conexao,
                "/advertising/MLB/advertisers/{$anunciante}/product_ads/campaigns/search",
                [
                    'limit' => 50,
                    'offset' => 0,
                    'date_from' => $janela->toDateString(),
                    'date_to' => $ate->toDateString(),
                    'metrics' => 'cost,clicks,prints,total_amount',
                    'aggregation_type' => 'DAILY',
                ],
                ['api-version' => '2']
            );

            foreach ($resposta['results'] ?? [] as $linha) {
                if (!empty($linha['date'])) {
                    $porDia[$linha['date']] = ($porDia[$linha['date']] ?? 0) + (float) ($linha['cost'] ?? 0);
                }
            }

            $janela = $ate->copy()->addDay();
        }

        // substitui os lançamentos automáticos do período (os manuais não são tocados)
        DB::transaction(function () use ($loja, $inicio, $fim, $porDia) {
            CustoAds::where('loja_id', $loja->id)
                ->where('marketplace', 'mercadolivre')
                ->where('origem', 'api')
                ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
                ->delete();

            foreach ($porDia as $data => $valor) {
                if ($valor > 0) {
                    CustoAds::create([
                        'loja_id' => $loja->id,
                        'marketplace' => 'mercadolivre',
                        'data' => $data,
                        'valor' => round($valor, 2),
                        'descricao' => 'Mercado Livre Ads',
                        'origem' => 'api',
                    ]);
                }
            }
        });

        return [
            'dias' => count(array_filter($porDia, fn ($valor) => $valor > 0)),
            'total' => round(array_sum($porDia), 2),
        ];
    }

    private function anunciante(MercadoLivreConnection $conexao): ?string
    {
        $resposta = $this->api->get($conexao, '/advertising/advertisers', ['product_id' => 'PADS'], ['Api-Version' => '1']);

        $anunciante = collect($resposta['advertisers'] ?? [])->first(fn ($item) => ($item['site_id'] ?? null) === 'MLB');

        return $anunciante ? (string) $anunciante['advertiser_id'] : null;
    }
}
