<?php

use App\Http\Middleware\SomenteLeituraNoBanco;
use App\Mcp\Servers\GestaoFinanceiraServer;
use Laravel\Mcp\Facades\Mcp;

// Descoberta OAuth (.well-known) e registro automático de cliente, usados pelo conector do Claude.
Mcp::oauthRoutes();

// Servidor MCP somente leitura: precisa de token OAuth (Passport) e roda com o banco em modo leitura.
Mcp::web('/mcp', GestaoFinanceiraServer::class)
    ->middleware(['auth:api', 'throttle:60,1', SomenteLeituraNoBanco::class]);
