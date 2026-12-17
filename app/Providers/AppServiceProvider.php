<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }


    public function boot(): void
    {
        // OAuth do servidor MCP (Claude): tela de autorização em português e tokens de vida curta
        Passport::authorizationView(fn (array $parametros) => view('mcp.autorizar', $parametros));
        Passport::tokensExpireIn(now()->addHours(8));
        Passport::refreshTokensExpireIn(now()->addDays(60));

        if (app()->environment('local')) {

            Http::globalOptions([
                'verify' => false,
            ]);

        }
    }
}