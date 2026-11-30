<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Contas/lojas nos marketplaces (ex.: 2 contas no TikTok)
        Schema::create('lojas', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('marketplace', 30)->default('tiktok');
            $tabela->string('nome', 100);
            $tabela->timestamps();

            $tabela->unique(['marketplace', 'nome']);
        });

        // Liga o SKU do marketplace (por loja) à variação do nosso catálogo
        Schema::create('catalogo_vinculos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $tabela->string('sku_marketplace', 64);
            $tabela->foreignId('catalogo_variacao_id')->constrained('catalogo_variacoes')->cascadeOnDelete();
            $tabela->timestamps();

            $tabela->unique(['loja_id', 'sku_marketplace']);
        });

        Schema::table('catalogo_produtos', function (Blueprint $tabela) {
            $tabela->string('foto')->nullable()->after('nome');
        });

        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            $tabela->foreignId('loja_id')->nullable()->after('marketplace')
                ->constrained('lojas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_marketplace', function (Blueprint $tabela) {
            $tabela->dropConstrainedForeignId('loja_id');
        });

        Schema::table('catalogo_produtos', function (Blueprint $tabela) {
            $tabela->dropColumn('foto');
        });

        Schema::dropIfExists('catalogo_vinculos');
        Schema::dropIfExists('lojas');
    }
};
