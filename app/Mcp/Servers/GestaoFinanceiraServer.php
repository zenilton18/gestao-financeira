<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ContasAPagar;
use App\Mcp\Tools\DividasResumo;
use App\Mcp\Tools\ListarLojas;
use App\Mcp\Tools\PedidosPendentes;
use App\Mcp\Tools\ResumoDoDia;
use App\Mcp\Tools\VendasPeriodo;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Meu Lucro Pro')]
#[Version('1.0.0')]
#[Instructions('Dados do sistema de gestão financeira da loja (vendas na Shopee, Mercado Livre e TikTok Shop, anúncios, contas a pagar, dívidas e pedidos pendentes). Tudo é somente leitura: não é possível criar, alterar ou apagar nada. Valores em reais e datas no horário de Brasília (America/Sao_Paulo); para datas use o formato AAAA-MM-DD. Responda em português do Brasil, de forma curta. Lucro real = lucro das vendas menos todos os anúncios; o lucro das vendas NÃO tem anúncios descontados, então não diga que os anúncios foram descontados duas vezes; use sempre o valor que a ferramenta devolve na linha "Conta do lucro real" e não refaça a soma das linhas por marketplace, porque os anúncios gerais (sem marketplace) só entram no TOTAL. Pedidos sem custo cadastrado ficam fora do lucro. Para falar de uma loja específica (ex.: loja do Zenilton), passe o parâmetro loja; use listar_lojas para saber quais existem.')]
class GestaoFinanceiraServer extends Server
{
    protected array $tools = [
        ResumoDoDia::class,
        VendasPeriodo::class,
        ContasAPagar::class,
        DividasResumo::class,
        PedidosPendentes::class,
        ListarLojas::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
