<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lojas', function (Blueprint $tabela) {
            // ID da loja na Shopee (a conta pode ter Mercado Livre e Shopee ao mesmo tempo)
            $tabela->string('shopee_shop_id', 32)->nullable()->after('externo_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('lojas', function (Blueprint $tabela) {
            $tabela->dropIndex(['shopee_shop_id']);
            $tabela->dropColumn('shopee_shop_id');
        });
    }
};
