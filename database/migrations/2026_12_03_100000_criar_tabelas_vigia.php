<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vigia da loja: alertas encontrados nas verificações automáticas e o estado
 * guardado entre uma verificação e outra (promoções vistas, reputação anterior...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vigia_alertas', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('chave', 191)->unique();
            $tabela->string('tipo', 40);
            $tabela->string('nivel', 20); // critico, atencao, oportunidade, info
            $tabela->string('marketplace', 20)->nullable();
            $tabela->foreignId('loja_id')->nullable();
            $tabela->string('titulo');
            $tabela->text('detalhe')->nullable();
            $tabela->string('link', 500)->nullable();
            $tabela->json('dados')->nullable();
            $tabela->timestamp('visto_em')->nullable();
            $tabela->timestamp('resolvido_em')->nullable();
            $tabela->timestamp('visto_por_ultimo_em')->nullable();
            $tabela->timestamps();
            $tabela->index(['resolvido_em', 'nivel']);
        });

        Schema::create('vigia_estado', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('chave', 191)->unique();
            $tabela->json('dados')->nullable();
            $tabela->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vigia_alertas');
        Schema::dropIfExists('vigia_estado');
    }
};
