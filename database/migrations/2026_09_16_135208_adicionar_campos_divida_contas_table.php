<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contas', function (Blueprint $table) {
            $table->foreignId('divida_id')
                ->nullable()
                ->after('grupo_id')
                ->constrained('dividas')
                ->nullOnDelete();

            $table->enum('tipo_lancamento', ['acrescimo', 'abatimento'])
                ->nullable()
                ->after('divida_id');

            $table->index('tipo_lancamento');
        });
    }

    public function down(): void
    {
        Schema::table('contas', function (Blueprint $table) {
            $table->dropForeign(['divida_id']);
            $table->dropIndex(['tipo_lancamento']);
            $table->dropColumn(['divida_id', 'tipo_lancamento']);
        });
    }
};