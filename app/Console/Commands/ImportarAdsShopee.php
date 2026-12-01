<?php

namespace App\Console\Commands;

use App\Services\Vendas\Shopee\ImportadorAdsShopee as Importador;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 *   php artisan shopee:importar-ads --dias=30
 */
class ImportarAdsShopee extends Command
{
    protected $signature = 'shopee:importar-ads {--dias=30 : Quantos dias para trás buscar}';

    protected $description = 'Grava o gasto diário com Shopee Ads em custos_ads';

    public function handle(Importador $importador): int
    {
        $r = $importador->importar(
            Carbon::today()->subDays(max(1, (int) $this->option('dias')) - 1),
            Carbon::today()
        );

        $this->line("Shopee: {$r['dias']} dia(s) com gasto | total R$ " . number_format($r['total'], 2, ',', '.'));

        return self::SUCCESS;
    }
}
