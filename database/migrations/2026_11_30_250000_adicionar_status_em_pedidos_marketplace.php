<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            // a_liberar = estimativa (extrato "on hold") | liquidado = TikTok já pagou
            $tabela->string('status', 20)->default('a_liberar')->after('loja_id');
            $tabela->date('data_liquidacao')->nullable()->after('data_pedido');
            $tabela->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            $tabela->dropIndex(['status']);
            $tabela->dropColumn(['status', 'data_liquidacao']);
        });
    }
};
