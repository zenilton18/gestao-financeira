<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Executa a migration.
     */
    public function up(): void
    {
        Schema::create('produtos_ismael', function (Blueprint $table) {
            $table->id();

            $table->string('nome');

            $table->string('imagem')->nullable();

            $table->decimal('preco_custo', 12, 2)->default(0);

            $table->decimal('preco_venda', 12, 2)->default(0);

            $table->integer('quantidade_estoque')->default(0);

            $table->integer('estoque_minimo')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Desfaz a migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};