<?php

namespace App\Console\Commands;

use App\Services\Vigia\VigiaLoja;
use Illuminate\Console\Command;

/**
 *   php artisan vigia:verificar   (só lê no Mercado Livre e na Shopee; grava alertas no nosso banco)
 */
class VerificarVigia extends Command
{
    protected $signature = 'vigia:verificar';

    protected $description = 'Vigia da loja: procura promoções acabando, rebate, ads caro, reputação e produtos parados';

    public function handle(VigiaLoja $vigia): int
    {
        $r = $vigia->verificar();

        $this->line("Alertas ativos: {$r['alertas']} | novos: {$r['novos']}");
        foreach ($r['erros'] as $verificador => $erro) {
            $this->warn("  {$verificador}: {$erro}");
        }

        return self::SUCCESS;
    }
}
