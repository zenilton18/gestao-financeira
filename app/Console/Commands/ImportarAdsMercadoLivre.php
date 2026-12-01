<?php

namespace App\Console\Commands;

use App\Models\MercadoLivreConnection;
use App\Services\MercadoLivre\ImportadorAdsMercadoLivre as Importador;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 *   php artisan mercadolivre:importar-ads --dias=30
 */
class ImportarAdsMercadoLivre extends Command
{
    protected $signature = 'mercadolivre:importar-ads {--dias=30 : Quantos dias para trás buscar}';

    protected $description = 'Grava o gasto diário com Mercado Livre Ads de cada conta em custos_ads';

    public function handle(Importador $importador): int
    {
        $inicio = Carbon::today()->subDays(max(1, (int) $this->option('dias')) - 1);
        $fim = Carbon::today();

        foreach (MercadoLivreConnection::where('active', true)->get() as $conexao) {
            $r = $importador->importar($conexao, $inicio, $fim);
            $this->line("{$conexao->nickname}: {$r['dias']} dia(s) com gasto | total R$ " . number_format($r['total'], 2, ',', '.'));
        }

        return self::SUCCESS;
    }
}
