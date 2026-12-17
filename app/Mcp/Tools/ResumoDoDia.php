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

#[Name('resumo_do_dia')]
#[Description('Resumo de vendas de um dia: número de pedidos, faturamento, lucro e ticket médio por marketplace (Shopee, Mercado Livre, TikTok Shop) e no total, sem pedidos cancelados; gasto com anúncios do dia e lucro depois dos anúncios; comparação com o mesmo dia da semana anterior. Valores em reais, datas no horário de Brasília. Somente leitura.')]
#[IsReadOnly]
class ResumoDoDia extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $dados = $request->validate(['data' => ['nullable', 'date_format:Y-m-d']], [
            'data.date_format' => 'Use a data no formato AAAA-MM-DD, por exemplo 2026-12-17.',
        ]);

        $dia = isset($dados['data']) ? Carbon::parse($dados['data'], config('app.timezone')) : Carbon::today();
        $semanaPassada = $dia->copy()->subWeek();

        $resumo = $consultas->resumoVendas($dia, $dia);
        $anterior = $consultas->resumoVendas($semanaPassada, $semanaPassada);

        $texto = 'Resumo de ' . Formato::dataSemana($dia->toDateString())
            . ' (comparado com ' . Formato::dataSemana($semanaPassada->toDateString()) . "):\n\n"
            . Formato::resumoVendas($resumo, $anterior);

        return Response::text($texto);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->description('Dia no formato AAAA-MM-DD. Se não informar, usa hoje (horário de Brasília).'),
        ];
    }
}
