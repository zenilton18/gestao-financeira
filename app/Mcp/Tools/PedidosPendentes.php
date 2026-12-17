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

#[Name('pedidos_pendentes')]
#[Description('Pedidos dos últimos 30 dias ainda não enviados ou com problema (falta nota fiscal, cancelamento pedido, devolução, não entregue), separados por marketplace (Shopee e Mercado Livre), com a loja de cada pedido e prazo de envio quando houver. Parâmetro opcional loja para ver uma loja só. O status do Mercado Livre é conferido na hora na API do Mercado Livre (só leitura). TikTok Shop não tem status de envio no sistema. Somente leitura.')]
#[IsReadOnly]
class PedidosPendentes extends Tool
{
    private const NOMES = ['shopee' => 'Shopee', 'mercadolivre' => 'Mercado Livre'];

    public function handle(Request $request, ConsultasGestao $consultas): Response
    {
        $dados = $request->validate(['loja' => ['nullable', 'string', 'max:60'],]);

        $loja = null;
        if (!empty($dados['loja'])) {
            $loja = $consultas->acharLoja($dados['loja']);
            if (!$loja) {
                return Response::error('Loja não encontrada: "' . $dados['loja'] . '". Lojas cadastradas: ' . implode(', ', array_column($consultas->lojas(), 'nome')) . '.');
            }
        }

        $pendentes = $consultas->pedidosPendentes(30, $loja);
        $texto = 'Pedidos pendentes' . ($loja ? " da loja {$loja->nome}" : '') . " (últimos {$pendentes['dias']} dias). Mercado Livre conferido agora na API: {$pendentes['ml_ao_vivo']} envio(s)"
            . ($pendentes['ml_sem_conferir'] ? ", {$pendentes['ml_sem_conferir']} sem conferir (status guardado)" : '') . '. Shopee pelo último status recebido.';

        foreach (self::NOMES as $chave => $nome) {
            $aEnviar = $pendentes[$chave]['a_enviar'];
            $problemas = $pendentes[$chave]['problema'];
            $atrasados = count(array_filter($aEnviar, fn ($p) => $p['atrasado'] ?? false));

            $texto .= "\n\n{$nome}: " . count($aEnviar) . ' a enviar' . ($atrasados ? " ({$atrasados} com prazo vencido)" : '')
                . ', ' . count($problemas) . ' com problema.';

            foreach ($problemas as $p) {
                $texto .= "\n- PROBLEMA " . $this->linha($p);
            }
            foreach ($aEnviar as $p) {
                $texto .= "\n- " . $this->linha($p);
            }
        }

        $texto .= "\n\nTikTok Shop: sem status de envio no sistema (os pedidos vêm por planilha).";

        return Response::text($texto);
    }

    private function linha(array $p): string
    {
        return "pedido {$p['pedido']}" . (!empty($p['loja']) ? " ({$p['loja']})" : '')
            . ': ' . $p['situacao']
            . ', ' . Formato::reais($p['valor'])
            . ', feito em ' . Formato::data($p['data'])
            . (!empty($p['prazo_envio']) ? ', enviar até ' . \Illuminate\Support\Carbon::parse($p['prazo_envio'])->format('d/m H:i') . (($p['atrasado'] ?? false) ? ' (ATRASADO)' : '') : '');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'loja' => $schema->string()->description('Opcional: nome da loja (ex.: Zenilton, Bianca; maiúsculas e acentos não importam). Sem isso, soma todas as lojas e mostra a quebra por loja. Veja listar_lojas.'),
        ];
    }
}
