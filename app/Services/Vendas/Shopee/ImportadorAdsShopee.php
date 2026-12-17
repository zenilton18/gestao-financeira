<?php

namespace App\Services\Vendas\Shopee;

use App\Models\CustoAds;
use App\Services\Shopee\ShopeeApiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Busca o gasto diário com Shopee Ads (somente leitura na Shopee) e grava em custos_ads,
 * um lançamento por dia, com a conta da loja Shopee e marketplace = shopee, origem = api.
 * Só roda quando chamado (botão no painel, comando ou agendamento) — nunca ao abrir a tela.
 */
class ImportadorAdsShopee
{
    private const DIAS_POR_CONSULTA = 30;

    public function __construct(
        private ShopeeApiService $api,
        private ImportadorPedidosShopee $pedidos,
    ) {
    }

    public function paraConexao(\App\Models\ShopeeConnection $conexao): static
    {
        $copia = clone $this;
        $copia->api = $this->api->paraConexao($conexao);
        $copia->pedidos = $this->pedidos->paraConexao($conexao);

        return $copia;
    }

    public function nomeLoja(): string
    {
        return $this->pedidos->loja()->nome;
    }

    /** @return array{dias: int, total: float} */
    public function importar(Carbon $inicio, Carbon $fim): array
    {
        // a Shopee só guarda métricas de ads dos últimos 6 meses
        $inicio = $inicio->copy()->startOfDay()->max(Carbon::today()->subMonths(6)->addDay());
        $fim = $fim->copy()->min(Carbon::today())->startOfDay();

        if ($inicio->gt($fim)) {
            return ['dias' => 0, 'total' => 0.0];
        }

        $loja = $this->pedidos->loja();
        $porDia = [];
        $janela = $inicio->copy();

        while ($janela->lte($fim)) {
            $ate = $janela->copy()->addDays(self::DIAS_POR_CONSULTA - 1)->min($fim);

            $resposta = $this->api->get('/api/v2/ads/get_all_cpc_ads_daily_performance', [
                'start_date' => $janela->format('d-m-Y'),
                'end_date' => $ate->format('d-m-Y'),
            ]);

            if (!empty($resposta['error'])) {
                throw new \RuntimeException($resposta['message'] ?? $resposta['error']);
            }

            foreach ($resposta['response'] ?? [] as $linha) {
                if (!empty($linha['date'])) {
                    $data = Carbon::createFromFormat('d-m-Y', $linha['date'])->toDateString();
                    $porDia[$data] = ($porDia[$data] ?? 0) + (float) ($linha['expense'] ?? 0);
                }
            }

            $janela = $ate->copy()->addDay();
        }

        // substitui os lançamentos automáticos do período (os manuais não são tocados)
        DB::transaction(function () use ($loja, $inicio, $fim, $porDia) {
            CustoAds::where('loja_id', $loja->id)
                ->where('marketplace', 'shopee')
                ->where('origem', 'api')
                ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
                ->delete();

            foreach ($porDia as $data => $valor) {
                if ($valor > 0) {
                    CustoAds::create([
                        'loja_id' => $loja->id,
                        'marketplace' => 'shopee',
                        'data' => $data,
                        'valor' => round($valor, 2),
                        'descricao' => 'Shopee Ads',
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
}
