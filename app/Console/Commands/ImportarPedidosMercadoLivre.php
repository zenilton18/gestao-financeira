<?php

namespace App\Console\Commands;

use App\Models\MercadoLivreConnection;
use App\Models\PedidoMarketplace;
use App\Services\MercadoLivre\ImportadorPedidosMercadoLivre as Importador;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Carga inicial e atualização dos pedidos do Mercado Livre na estrutura nova.
 *
 *   php artisan mercadolivre:importar-pedidos --dias=60   (busca os pedidos dos últimos 60 dias)
 *   php artisan mercadolivre:importar-pedidos --a-liberar (atualiza só os que ainda não foram liberados)
 *
 * O webhook já grava cada pedido novo; o --a-liberar serve para marcar como
 * "liquidado" quando o Mercado Pago libera o dinheiro (isso não gera notificação de pedido).
 */
class ImportarPedidosMercadoLivre extends Command
{
    protected $signature = 'mercadolivre:importar-pedidos
        {--dias=30 : Quantos dias para trás buscar}
        {--a-liberar : Só atualiza os pedidos que ainda estão "a liberar"}';

    protected $description = 'Importa os pedidos do Mercado Livre para pedidos_marketplace';

    public function handle(Importador $importador): int
    {
        $conexoes = MercadoLivreConnection::where('active', true)->get();

        foreach ($conexoes as $conexao) {
            $loja = $importador->lojaDaConexao($conexao);
            $this->info("Conta {$loja->nome}");

            if ($this->option('a-liberar')) {
                $ids = PedidoMarketplace::where('marketplace', 'mercadolivre')->where('loja_id', $loja->id)->where('status', 'a_liberar')->pluck('identificador_pedido');
                $contagem = ['salvo' => 0, 'removido' => 0, 'ignorado' => 0, 'erro' => 0];

                foreach ($ids as $id) {
                    try {
                        $contagem[$importador->importar($conexao, (string) $id)]++;
                    } catch (\Throwable $erro) {
                        $contagem['erro']++;
                        $this->warn("  pedido {$id}: {$erro->getMessage()}");
                    }
                }
            } else {
                $contagem = $importador->importarPeriodo(
                    $conexao,
                    Carbon::now()->subDays(max(1, (int) $this->option('dias')))->startOfDay(),
                    Carbon::now()
                );
            }

            $this->line('  ' . collect($contagem)->map(fn ($n, $tipo) => "{$tipo}: {$n}")->join(' | '));
        }

        return self::SUCCESS;
    }
}
