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

#[Name('dividas_resumo')]
#[Description('Resumo das dívidas: valor original, quanto já foi pago, juros/acréscimos, saldo devedor (mesma regra da tela de dívidas), parcelas agendadas (quantidade, valor e próxima) e último pagamento de cada dívida, e o saldo total. Valores em reais. Somente leitura.')]
#[IsReadOnly]
class DividasResumo extends Tool
{
    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $resumo = $consultas->dividas();

        if ($resumo['dividas'] === []) {
            return Response::text('Não há dívidas cadastradas.');
        }

        $texto = "Dívidas: {$resumo['abertas']} com saldo, saldo total " . Formato::reais($resumo['saldo_total']) . ".\n";

        foreach ($resumo['dividas'] as $d) {
            $texto .= "\n- {$d['nome']}" . ($d['descricao'] ? " ({$d['descricao']})" : '') . ': saldo ' . Formato::reais($d['saldo'])
                . ' de ' . Formato::reais($d['valor_original']) . " ({$d['percentual_pago']}% pago"
                . ($d['juros'] > 0 ? ', acréscimos ' . Formato::reais($d['juros']) : '') . ')';

            if ($d['saldo'] <= 0) {
                $texto .= ' — quitada.';
                continue;
            }

            if ($d['parcelas_em_aberto'] > 0) {
                $texto .= "; {$d['parcelas_em_aberto']} parcela(s) agendada(s) somando " . Formato::reais($d['valor_parcelas_em_aberto']);
            } else {
                $texto .= '; nenhuma parcela futura agendada';
            }

            if ($d['ultimo_pagamento']) {
                $texto .= '; último pagamento ' . Formato::reais($d['ultimo_pagamento']['valor']) . ' em ' . Formato::data($d['ultimo_pagamento']['data']);
            }

            if ($d['proxima_parcela']) {
                $texto .= '; próxima: ' . Formato::reais($d['proxima_parcela']['valor']) . ' em ' . Formato::data($d['proxima_parcela']['vencimento']);
            }
            $texto .= '.';
        }

        return Response::text($texto);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
