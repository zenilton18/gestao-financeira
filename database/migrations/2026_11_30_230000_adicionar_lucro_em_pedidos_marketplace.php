<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            // vazio = algum produto do pedido ainda está sem custo cadastrado
            $tabela->decimal('custo_total', 12, 2)->nullable()->after('valor_liquidar');
            $tabela->decimal('lucro', 12, 2)->nullable()->after('custo_total');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            $tabela->dropColumn(['custo_total', 'lucro']);
        });
    }
};
