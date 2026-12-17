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
#[Description('Resumo de vendas de um intervalo de datas (inclusivo): pedidos, faturamento, lucro das vendas, anúncios, lucro real e ticket médio por marketplace, por loja dentro de cada marketplace e no total, sem cancelados, mais os 10 produtos mais vendidos. Parâmetro opcional loja para ver uma loja só. O lucro das vendas é valor a receber do marketplace menos custo do produto e NÃO inclui anúncios; o lucro real é ele menos o gasto com anúncios (descontado uma vez só). Máximo de 366 dias. Valores em reais. Somente leitura.')]
#[IsReadOnly]
class VendasPeriodo extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $dados = $request->validate([
            'data_inicio' => ['required', 'date_format:Y-m-d'],
            'data_fim' => ['required', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            'loja' => ['nullable', 'string', 'max:60'],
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

        $loja = null;
        if (!empty($dados['loja'])) {
            $loja = $consultas->acharLoja($dados['loja']);
            if (!$loja) {
                return Response::error('Loja não encontrada: "' . $dados['loja'] . '". Lojas cadastradas: ' . implode(', ', array_column($consultas->lojas(), 'nome')) . '.');
            }
        }
        $resumo = $consultas->resumoVendas($inicio, $fim, $loja);
        $produtos = $consultas->maisVendidos($inicio, $fim, 10, $loja);

        $texto = 'Vendas' . ($loja ? " da loja {$loja->nome}" : ' de todas as lojas') . ' de ' . Formato::data($inicio->toDateString()) . ' a ' . Formato::data($fim->toDateString()) . ":\n\n"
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
            'loja' => $schema->string()->description('Opcional: nome da loja (ex.: Zenilton, Bianca; maiúsculas e acentos não importam). Sem isso, soma todas as lojas e mostra a quebra por loja. Veja listar_lojas.'),
        ];
    }
}
