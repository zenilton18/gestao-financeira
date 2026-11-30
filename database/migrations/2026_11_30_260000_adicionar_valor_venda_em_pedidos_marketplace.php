<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            // venda líquida dos produtos (preço já sem os descontos do vendedor) = base da margem
            $tabela->decimal('valor_venda', 12, 2)->default(0)->after('valor_bruto');
        });

        // preenche os pedidos já importados a partir da planilha guardada
        DB::table('pedidos_marketplace')->orderBy('id')->each(function ($pedido) {
            $itens = json_decode($pedido->pedido_completo ?? '[]', true) ?: [];
            $venda = array_sum(array_map(fn ($item) => (float) ($item['venda_liquida'] ?? 0), $itens));

            DB::table('pedidos_marketplace')->where('id', $pedido->id)->update(['valor_venda' => round($venda, 2)]);
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            $tabela->dropColumn('valor_venda');
        });
    }
};
