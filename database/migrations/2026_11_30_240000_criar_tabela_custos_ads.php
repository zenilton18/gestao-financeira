<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custos_ads', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('loja_id')->nullable()->constrained('lojas')->nullOnDelete();
            $tabela->date('data');
            $tabela->decimal('valor', 12, 2);
            $tabela->string('descricao', 150)->nullable();
            $tabela->timestamps();

            $tabela->index(['data', 'loja_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custos_ads');
    }
};
