<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trava de segurança do servidor MCP: enquanto a ferramenta roda, a conexão do MySQL fica em
 * modo somente leitura. Mesmo que alguma ferramenta tentasse gravar, o banco recusaria.
 * Ao terminar, a conexão volta ao normal (para não afetar o que vier depois no mesmo processo).
 */
class SomenteLeituraNoBanco
{
    public function handle(Request $request, Closure $next): Response
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';

        if ($mysql) {
            DB::statement('SET SESSION TRANSACTION READ ONLY');
        }

        try {
            return $next($request);
        } finally {
            if ($mysql) {
                DB::statement('SET SESSION TRANSACTION READ WRITE');
            }
        }
    }
}
