<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trava de segurança do servidor MCP: coloca a conexão do MySQL em modo somente leitura
 * durante a requisição. Mesmo que alguma ferramenta tentasse gravar, o banco recusaria.
 * (Cada requisição do PHP abre a própria conexão, então isso não afeta o resto do sistema.)
 */
class SomenteLeituraNoBanco
{
    public function handle(Request $request, Closure $next): Response
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('SET SESSION TRANSACTION READ ONLY');
        }

        return $next($request);
    }
}
