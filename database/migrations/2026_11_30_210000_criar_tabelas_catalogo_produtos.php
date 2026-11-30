<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalogo_produtos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome');
            $tabela->string('sku', 80)->nullable()->unique();
            $tabela->decimal('custo', 12, 2)->default(0);
            $tabela->boolean('ativo')->default(true);
            $tabela->timestamps();
        });

        Schema::create('catalogo_variacoes', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('catalogo_produto_id')
                ->constrained('catalogo_produtos')
                ->cascadeOnDelete();
            $tabela->string('nome');
            $tabela->string('sku', 80)->nullable()->unique();
            $tabela->decimal('custo', 12, 2)->nullable(); // vazio = usa o custo do produto
            $tabela->boolean('ativo')->default(true);
            $tabela->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalogo_variacoes');
        Schema::dropIfExists('catalogo_produtos');
    }
};
