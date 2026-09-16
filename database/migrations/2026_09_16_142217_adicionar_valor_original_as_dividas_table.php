<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dividas', function (Blueprint $table) {
            $table->decimal('valor_original', 10, 2)
                ->nullable()
                ->after('descricao');
        });

        DB::statement("
            UPDATE dividas
            SET valor_original = (
                SELECT c.valor
                FROM contas c
                WHERE c.divida_id = dividas.id
                AND c.tipo_lancamento = 'acrescimo'
                ORDER BY c.id ASC
                LIMIT 1
            )
            WHERE valor_original IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('dividas', function (Blueprint $table) {
            $table->dropColumn('valor_original');
        });
    }
};