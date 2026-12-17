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

#[Name('contas_a_pagar')]
#[Description('Contas a pagar pendentes (sem os lançamentos de dívidas, que ficam em dividas_resumo): as que já venceram e as que vencem nos próximos dias (padrão 7), com descrição, valor, vencimento e dias de atraso. Valores em reais. Somente leitura.')]
#[IsReadOnly]
class ContasAPagar extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $dados = $request->validate(['dias' => ['nullable', 'integer', 'min:0', 'max:365']], [
            'dias.*' => 'dias precisa ser um número inteiro entre 0 e 365.',
        ]);

        $contas = $consultas->contasAPagar((int) ($dados['dias'] ?? 7));

        $texto = 'Contas a pagar (hoje ' . Formato::data($contas['hoje']) . ', olhando até ' . Formato::data($contas['ate']) . "):\n";

        $texto .= "\nVENCIDAS: " . count($contas['vencidas']) . ' conta(s), total ' . Formato::reais($contas['total_vencidas']);
        foreach ($contas['vencidas'] as $conta) {
            $texto .= "\n- " . $this->descricao($conta) . ': ' . Formato::reais($conta['valor'])
                . ', venceu em ' . Formato::data($conta['vencimento']) . " ({$conta['dias_de_atraso']} dia(s) de atraso)";
        }

        $texto .= "\n\nVENCEM ATÉ " . Formato::data($contas['ate']) . ': ' . count($contas['proximas']) . ' conta(s), total ' . Formato::reais($contas['total_proximas']);
        foreach ($contas['proximas'] as $conta) {
            $texto .= "\n- " . $this->descricao($conta) . ': ' . Formato::reais($conta['valor']) . ', vence em ' . Formato::data($conta['vencimento']);
        }

        if ($contas['lancamentos_de_dividas'] > 0) {
            $texto .= "\n\nObs.: {$contas['lancamentos_de_dividas']} lançamento(s) de dívidas (pagamentos e juros) não entram aqui; veja dividas_resumo.";
        }

        return Response::text($texto);
    }

    private function descricao(array $conta): string
    {
        return $conta['descricao']
            . ($conta['parcela'] ? " (parcela {$conta['parcela']})" : '')
            . ($conta['divida'] ? " — dívida {$conta['divida']}" : '');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'dias' => $schema->integer()->description('Quantos dias à frente olhar (padrão 7). As vencidas sempre aparecem.'),
        ];
    }
}
