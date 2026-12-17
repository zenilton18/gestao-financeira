<?php

namespace App\Console\Commands;

use App\Models\PedidoMarketplace;
use App\Models\ShopeeConnection;
use App\Services\Catalogo\CalculadoraLucro;
use App\Services\Catalogo\ImportadorCatalogo;
use App\Services\Vendas\Shopee\ImportadorPedidosShopee;
use App\Services\Vendas\Shopee\LeitorCatalogoShopee;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 *   php artisan shopee:importar produtos
 *   php artisan shopee:importar pedidos --dias=240
 *   php artisan shopee:importar pedidos --a-liberar   (atualiza os que ainda não foram concluídos)
 * Roda para todas as lojas Shopee conectadas.
 */
class ImportarShopee extends Command
{
    protected $signature = 'shopee:importar
        {tipo : produtos ou pedidos}
        {--dias=30 : Quantos dias para trás buscar (pedidos)}
        {--a-liberar : Só atualiza os pedidos que ainda estão "a liberar"}';

    protected $description = 'Importa produtos ou pedidos da Shopee para a estrutura nova';

    public function handle(
        ImportadorPedidosShopee $importador,
        LeitorCatalogoShopee $leitorPadrao,
        ImportadorCatalogo $catalogo,
        CalculadoraLucro $calculadora
    ): int {
        foreach (ShopeeConnection::orderBy('id')->get() as $conexao) {
            try {
                $pedidos = $importador->paraConexao($conexao);
                $loja = $pedidos->loja();
                $this->info("Loja Shopee {$conexao->shop_id} → conta {$loja->nome}");
                $this->importarLoja($pedidos, $leitorPadrao->paraConexao($conexao), $catalogo, $loja);
            } catch (\Throwable $erro) {
                $this->error("Loja Shopee {$conexao->shop_id}: erro ({$erro->getMessage()})");
            }
        }

        [$recalculados, $semCusto] = $calculadora->recalcularSemCusto();
        $this->info("Pedidos recalculados: {$recalculados} | ainda sem custo: {$semCusto}");

        return self::SUCCESS;
    }

    private function importarLoja(ImportadorPedidosShopee $pedidos, LeitorCatalogoShopee $leitor, ImportadorCatalogo $catalogo, $loja): void
    {
        if ($this->argument('tipo') === 'produtos') {
            $resultado = $catalogo->importar($leitor->ler(), $loja, 'shopee');
            $this->line('  ' . collect($resultado)->map(fn ($n, $t) => "{$t}: {$n}")->join(' | '));
        } elseif ($this->option('a-liberar')) {
            $contagem = ['salvo' => 0, 'removido' => 0, 'ignorado' => 0, 'erro' => 0];
            $pendentes = PedidoMarketplace::where('marketplace', 'shopee')->where('loja_id', $loja->id)
                ->where('status', 'a_liberar')->pluck('identificador_pedido');
            foreach ($pendentes as $sn) {
                try {
                    $contagem[$pedidos->importar((string) $sn)]++;
                } catch (\Throwable $erro) {
                    $contagem['erro']++;
                }
            }
            $this->line('  ' . collect($contagem)->map(fn ($n, $t) => "{$t}: {$n}")->join(' | '));
        } else {
            $resultado = $pedidos->importarPeriodo(
                Carbon::now()->subDays(max(1, (int) $this->option('dias'))),
                Carbon::now(),
                fn ($de, $ate, $c) => $this->line("  {$de->format('d/m')} a {$ate->format('d/m')}: salvos {$c['salvo']}, removidos {$c['removido']}, erros {$c['erro']}")
            );
            $this->line('  total: ' . collect($resultado)->map(fn ($n, $t) => "{$t}: {$n}")->join(' | '));
        }
    }
}
