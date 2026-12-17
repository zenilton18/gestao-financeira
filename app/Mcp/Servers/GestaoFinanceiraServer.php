<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ContasAPagar;
use App\Mcp\Tools\DividasResumo;
use App\Mcp\Tools\PedidosPendentes;
use App\Mcp\Tools\ResumoDoDia;
use App\Mcp\Tools\VendasPeriodo;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Meu Lucro Pro')]
#[Version('1.0.0')]
#[Instructions('Dados do sistema de gestão financeira da loja (vendas na Shopee, Mercado Livre e TikTok Shop, anúncios, contas a pagar, dívidas e pedidos pendentes). Tudo é somente leitura: não é possível criar, alterar ou apagar nada. Valores em reais e datas no horário de Brasília (America/Sao_Paulo); para datas use o formato AAAA-MM-DD. Responda em português do Brasil, de forma curta.')]
class GestaoFinanceiraServer extends Server
{
    protected array $tools = [
        ResumoDoDia::class,
        VendasPeriodo::class,
        ContasAPagar::class,
        DividasResumo::class,
        PedidosPendentes::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
