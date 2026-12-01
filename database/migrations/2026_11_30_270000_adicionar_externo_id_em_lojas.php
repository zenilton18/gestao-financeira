<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lojas', function (Blueprint $tabela) {
            // ID da conta no marketplace (ex.: user_id do Mercado Livre) — liga a conexão da API à loja
            $tabela->string('externo_id', 64)->nullable()->after('nome');
            $tabela->index(['marketplace', 'externo_id']);
        });
    }

    public function down(): void
    {
        Schema::table('lojas', function (Blueprint $tabela) {
            $tabela->dropIndex(['marketplace', 'externo_id']);
            $tabela->dropColumn('externo_id');
        });
    }
};
