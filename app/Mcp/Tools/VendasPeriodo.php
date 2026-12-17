<?php

namespace App\Mcp\Tools;

use App\Mcp\Formato;
use App\Services\Mcp\ConsultasGestao;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('vendas_periodo')]
#[Description('Resumo de vendas de um intervalo de datas (inclusivo): pedidos, faturamento, lucro, ticket médio, anúncios e lucro depois dos anúncios por marketplace e no total, sem cancelados, mais os 10 produtos mais vendidos. Máximo de 366 dias. Valores em reais. Somente leitura.')]
#[IsReadOnly]
class VendasPeriodo extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $dados = $request->validate([
            'data_inicio' => ['required', 'date_format:Y-m-d'],
            'data_fim' => ['required', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
        ], [
            'data_inicio.required' => 'Informe data_inicio no formato AAAA-MM-DD.',
            'data_fim.required' => 'Informe data_fim no formato AAAA-MM-DD.',
            '*.date_format' => 'Use datas no formato AAAA-MM-DD, por exemplo 2026-12-01.',
            'data_fim.after_or_equal' => 'data_fim precisa ser igual ou depois de data_inicio.',
        ]);

        $inicio = Carbon::parse($dados['data_inicio'], config('app.timezone'));
        $fim = Carbon::parse($dados['data_fim'], config('app.timezone'));

        if ($inicio->diffInDays($fim) > 366) {
            return Response::error('Período grande demais: use no máximo 366 dias.');
        }

        $resumo = $consultas->resumoVendas($inicio, $fim);
        $produtos = $consultas->maisVendidos($inicio, $fim);

        $texto = 'Vendas de ' . Formato::data($inicio->toDateString()) . ' a ' . Formato::data($fim->toDateString()) . ":\n\n"
            . Formato::resumoVendas($resumo);

        $texto .= "\n\nProdutos mais vendidos:";
        if ($produtos === []) {
            $texto .= "\nNenhum produto vendido no período.";
        }
        foreach ($produtos as $i => $produto) {
            $texto .= "\n" . ($i + 1) . ". {$produto['nome']}: {$produto['quantidade']} unidade(s), "
                . Formato::reais($produto['faturamento']) . ' (' . implode(', ', $produto['marketplaces']) . ')';
        }

        return Response::text($texto);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'data_inicio' => $schema->string()->description('Primeiro dia, formato AAAA-MM-DD.')->required(),
            'data_fim' => $schema->string()->description('Último dia (incluído), formato AAAA-MM-DD.')->required(),
        ];
    }
}
