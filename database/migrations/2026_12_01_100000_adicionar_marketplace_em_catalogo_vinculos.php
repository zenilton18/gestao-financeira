<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalogo_vinculos', function (Blueprint $tabela) {
            // tiktok | mercadolivre | shopee — de qual marketplace é o anúncio ligado
            $tabela->string('marketplace', 20)->nullable()->after('loja_id');
        });
    }

    public function down(): void
    {
        Schema::table('catalogo_vinculos', function (Blueprint $tabela) {
            $tabela->dropColumn('marketplace');
        });
    }
};
