<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custos_ads', function (Blueprint $tabela) {
            $tabela->string('marketplace', 30)->nullable()->after('loja_id'); // null = geral
            $tabela->string('origem', 20)->default('manual')->after('descricao'); // manual | api
            $tabela->index(['marketplace', 'origem']);
        });
    }

    public function down(): void
    {
        Schema::table('custos_ads', function (Blueprint $tabela) {
            $tabela->dropIndex(['marketplace', 'origem']);
            $tabela->dropColumn(['marketplace', 'origem']);
        });
    }
};
