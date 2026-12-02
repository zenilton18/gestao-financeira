<?php

namespace App\Console\Commands;

use App\Models\MercadoLivreConnection;
use App\Services\Catalogo\CalculadoraLucro;
use App\Services\Catalogo\ImportadorCatalogo;
use App\Services\MercadoLivre\ImportadorPedidosMercadoLivre;
use App\Services\MercadoLivre\LeitorCatalogoMercadoLivre;
use Illuminate\Console\Command;

/**
 * Traz os anúncios das contas do Mercado Livre para o catálogo (somente leitura no ML).
 * Liga cada anúncio/variação à conta e junta pelo SKU do vendedor quando ele já existe.
 *
 *   php artisan mercadolivre:importar-produtos
 */
class ImportarProdutosMercadoLivre extends Command
{
    protected $signature = 'mercadolivre:importar-produtos';

    protected $description = 'Importa os anúncios do Mercado Livre para o catálogo de produtos';

    public function handle(
        LeitorCatalogoMercadoLivre $leitor,
        ImportadorCatalogo $importador,
        ImportadorPedidosMercadoLivre $pedidos,
        CalculadoraLucro $calculadora
    ): int {
        foreach (MercadoLivreConnection::where('active', true)->get() as $conexao) {
            $loja = $pedidos->lojaDaConexao($conexao);
            $linhas = $leitor->ler($conexao);
            $resultado = $importador->importar($linhas, $loja, 'mercadolivre');

            $this->info("Conta {$loja->nome} ({$conexao->nickname})");
            $this->line('  ' . collect($resultado)->map(fn ($n, $tipo) => "{$tipo}: {$n}")->join(' | '));
        }

        [$recalculados, $semCusto] = $calculadora->recalcularSemCusto();
        $this->info("Pedidos recalculados: {$recalculados} | ainda sem custo: {$semCusto}");

        return self::SUCCESS;
    }
}
