<?php

namespace App\Mcp\Tools;

use App\Mcp\Formato;
use App\Services\Mcp\ConsultasGestao;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('listar_lojas')]
#[Description('Lista as lojas cadastradas (nome) e em quais marketplaces cada uma vende (Shopee, Mercado Livre, TikTok Shop), com pedidos dos últimos 90 dias e se a conta está conectada por API. Use o nome no parâmetro loja das outras ferramentas. Somente leitura.')]
#[IsReadOnly]
class ListarLojas extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $lojas = $consultas->lojas();

        if ($lojas === []) {
            return Response::text('Nenhuma loja cadastrada.');
        }

        $texto = 'Lojas cadastradas: ' . count($lojas) . '.';
        foreach ($lojas as $loja) {
            $texto .= "\n\nLoja {$loja['nome']}:";
            foreach (ConsultasGestao::MARKETPLACES as $chave => $nome) {
                $m = $loja['marketplaces'][$chave] ?? null;
                $conectada = match ($chave) {
                    'mercadolivre' => $loja['conectada_mercado_livre'] ? ' (conectada por API)' : '',
                    'shopee' => $loja['conectada_shopee'] ? ' (conectada por API)' : '',
                    default => ' (por planilha)',
                };
                $texto .= "\n- {$nome}{$conectada}: " . ($m
                    ? "{$m['pedidos_90_dias']} pedido(s) nos últimos 90 dias, última venda em " . Formato::data($m['ultima_venda'])
                    : 'sem vendas nos últimos 90 dias');
            }
        }

        return Response::text($texto);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
