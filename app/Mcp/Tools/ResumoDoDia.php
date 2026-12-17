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
#[Description('Resumo de vendas de um dia: número de pedidos, faturamento, lucro das vendas, gasto com anúncios, lucro real e ticket médio por marketplace (Shopee, Mercado Livre, TikTok Shop), por loja dentro de cada marketplace e no total, sem pedidos cancelados; comparação com o mesmo dia da semana anterior. Parâmetro opcional loja para ver uma loja só. O lucro das vendas é valor a receber do marketplace menos custo do produto e NÃO inclui anúncios; o lucro real é ele menos o gasto com anúncios (descontado uma vez só). Valores em reais, datas no horário de Brasília. Somente leitura.')]
#[IsReadOnly]
class ResumoDoDia extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $dados = $request->validate(['data' => ['nullable', 'date_format:Y-m-d'], 'loja' => ['nullable', 'string', 'max:60'],], [
            'data.date_format' => 'Use a data no formato AAAA-MM-DD, por exemplo 2026-12-17.',
        ]);

        $loja = null;
        if (!empty($dados['loja'])) {
            $loja = $consultas->acharLoja($dados['loja']);
            if (!$loja) {
                return Response::error('Loja não encontrada: "' . $dados['loja'] . '". Lojas cadastradas: ' . implode(', ', array_column($consultas->lojas(), 'nome')) . '.');
            }
        }

        $dia = isset($dados['data']) ? Carbon::parse($dados['data'], config('app.timezone')) : Carbon::today();
        $semanaPassada = $dia->copy()->subWeek();

        $resumo = $consultas->resumoVendas($dia, $dia, $loja);
        $anterior = $consultas->resumoVendas($semanaPassada, $semanaPassada, $loja);

        $texto = 'Resumo' . ($loja ? " da loja {$loja->nome}" : ' de todas as lojas') . ' de ' . Formato::dataSemana($dia->toDateString())
            . ' (comparado com ' . Formato::dataSemana($semanaPassada->toDateString()) . "):\n\n"
            . Formato::resumoVendas($resumo, $anterior);

        return Response::text($texto);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->description('Dia no formato AAAA-MM-DD. Se não informar, usa hoje (horário de Brasília).'),
            'loja' => $schema->string()->description('Opcional: nome da loja (ex.: Zenilton, Bianca; maiúsculas e acentos não importam). Sem isso, soma todas as lojas e mostra a quebra por loja. Veja listar_lojas.'),
        ];
    }
}
