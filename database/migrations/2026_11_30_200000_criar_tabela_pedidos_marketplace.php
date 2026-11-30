<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_marketplace', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('marketplace', 30)->default('tiktok');
            $tabela->string('identificador_pedido', 64);
            $tabela->date('data_pedido')->nullable();
            $tabela->unsignedInteger('quantidade')->default(0);
            $tabela->decimal('valor_bruto', 12, 2)->default(0);
            $tabela->decimal('valor_liquidar', 12, 2)->default(0);
            $tabela->text('produtos')->nullable();
            $tabela->json('pedido_completo')->nullable();
            $tabela->timestamps();

            $tabela->unique(['marketplace', 'identificador_pedido'], 'pedidos_marketplace_unico');
            $tabela->index('data_pedido');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_marketplace');
    }
};
