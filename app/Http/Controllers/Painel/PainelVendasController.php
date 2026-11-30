<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Models\CustoAds;
use App\Models\Loja;
use App\Models\PedidoMarketplace;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Carbon\CarbonPeriod;

class PainelVendasController extends Controller
{
    public function index(Request $requisicao)
    {
        [$inicio, $fim] = $this->periodo($requisicao);
        $lojaId = $requisicao->integer('loja_id') ?: null;
        $status = in_array($requisicao->query('status'), ['liquidado', 'a_liberar'], true) ? $requisicao->query('status') : null;

        $pedidos = PedidoMarketplace::query()
            ->whereBetween('data_pedido', [$inicio->toDateString(), $fim->toDateString()])
            ->when($lojaId, fn ($consulta) => $consulta->where('loja_id', $lojaId))
            ->when($status, fn ($consulta) => $consulta->where('status', $status))
            ->get(['id', 'loja_id', 'status', 'data_pedido', 'quantidade', 'valor_bruto', 'valor_venda', 'valor_liquidar', 'custo_total', 'lucro', 'pedido_completo']);

        $ads = CustoAds::query()
            ->with('loja')
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->when($lojaId, fn ($consulta) => $consulta->where('loja_id', $lojaId))
            ->orderByDesc('data')
            ->get();

        $lojas = Loja::orderBy('nome')->get();

        return view('painel.vendas', [
            'inicio' => $inicio,
            'fim' => $fim,
            'lojaId' => $lojaId,
            'status' => $status,
            'lojas' => $lojas,
            'ads' => $ads,
            'indicadores' => $this->indicadores($pedidos, (float) $ads->sum('valor')),
            'graficoDiario' => $this->graficoDiario($pedidos, $ads, $inicio, $fim),
            'graficoLojas' => $this->graficoLojas($pedidos, $ads, $lojas),
            'topProdutos' => $this->topProdutos($pedidos),
        ]);
    }

    public function salvarAds(Request $requisicao)
    {
        $dados = $requisicao->validate([
            'data' => ['required', 'date'],
            'loja_id' => ['nullable', 'exists:lojas,id'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'descricao' => ['nullable', 'string', 'max:150'],
        ], [
            'valor.required' => 'Informe o valor gasto em ads.',
            'valor.min' => 'O valor precisa ser maior que zero.',
        ]);

        CustoAds::create($dados);

        return back()->with('sucesso', 'Custo de ads lançado.');
    }

    public function excluirAds(CustoAds $custoAds)
    {
        $custoAds->delete();

        return back()->with('sucesso', 'Lançamento de ads removido.');
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periodo(Request $requisicao): array
    {
        $hoje = Carbon::today();

        [$inicio, $fim] = match ($requisicao->query('atalho')) {
            'hoje' => [$hoje, $hoje],
            '7dias' => [$hoje->copy()->subDays(6), $hoje],
            '30dias' => [$hoje->copy()->subDays(29), $hoje],
            'mes_passado' => [$hoje->copy()->subMonthNoOverflow()->startOfMonth(), $hoje->copy()->subMonthNoOverflow()->endOfMonth()],
            default => [
                $this->data($requisicao->query('inicio')) ?? $hoje->copy()->startOfMonth(),
                $this->data($requisicao->query('fim')) ?? $hoje,
            ],
        };

        return $inicio->gt($fim) ? [$fim->copy(), $inicio->copy()] : [$inicio->copy(), $fim->copy()];
    }

    private function data(?string $texto): ?Carbon
    {
        try {
            return $texto ? Carbon::parse($texto)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function indicadores($pedidos, float $totalAds): array
    {
        $comCusto = $pedidos->whereNotNull('lucro');
        $lucroBruto = (float) $comCusto->sum('lucro');
        $aLiquidar = (float) $pedidos->sum('valor_liquidar');
        $lucroLiquido = $lucroBruto - $totalAds;

        return [
            'pedidos' => $pedidos->count(),
            'itens' => (int) $pedidos->sum('quantidade'),
            'bruto' => (float) $pedidos->sum('valor_bruto'),
            'liquidar' => $aLiquidar,
            'recebido' => (float) $pedidos->where('status', 'liquidado')->sum('valor_liquidar'),
            'a_receber' => (float) $pedidos->where('status', '!=', 'liquidado')->sum('valor_liquidar'),
            'pedidos_recebidos' => $pedidos->where('status', 'liquidado')->count(),
            'custo' => (float) $comCusto->sum('custo_total'),
            'ads' => $totalAds,
            'lucro_bruto' => $lucroBruto,
            'lucro_liquido' => $lucroLiquido,
            // margem sobre o preço de venda dos pedidos que já têm custo
            'margem' => ($vendaComCusto = (float) $comCusto->sum('valor_venda')) > 0 ? $lucroLiquido / $vendaComCusto * 100 : 0,
            'venda' => (float) $pedidos->sum('valor_venda'),
            'ticket' => $pedidos->count() ? $aLiquidar / $pedidos->count() : 0,
            'sem_custo' => $pedidos->whereNull('lucro')->count(),
        ];
    }

    private function graficoDiario($pedidos, $ads, Carbon $inicio, Carbon $fim): array
    {
        $porDia = $pedidos->groupBy(fn ($p) => $p->data_pedido?->toDateString());
        $adsPorDia = $ads->groupBy(fn ($a) => $a->data->toDateString());
        $rotulos = $liquidar = $lucro = [];

        foreach (CarbonPeriod::create($inicio, $fim) as $dia) {
            $chave = $dia->toDateString();
            $doDia = $porDia->get($chave, collect());
            $rotulos[] = $dia->format('d/m');
            $liquidar[] = round((float) $doDia->sum('valor_liquidar'), 2);
            $lucro[] = round((float) $doDia->sum('lucro') - (float) $adsPorDia->get($chave, collect())->sum('valor'), 2);
        }

        return compact('rotulos', 'liquidar', 'lucro');
    }

    private function graficoLojas($pedidos, $ads, $lojas): array
    {
        $resultado = ['rotulos' => [], 'lucro' => []];

        foreach ($lojas as $loja) {
            $dosPedidos = $pedidos->where('loja_id', $loja->id);
            $dosAds = $ads->where('loja_id', $loja->id);
            if ($dosPedidos->isEmpty() && $dosAds->isEmpty()) {
                continue;
            }
            $resultado['rotulos'][] = $loja->nome;
            $resultado['lucro'][] = round((float) $dosPedidos->sum('lucro') - (float) $dosAds->sum('valor'), 2);
        }

        return $resultado;
    }

    private function topProdutos($pedidos): array
    {
        $produtos = [];

        foreach ($pedidos as $pedido) {
            foreach ($pedido->pedido_completo ?? [] as $item) {
                $nome = trim(($item['produto'] ?? 'Sem nome'));
                $produtos[$nome] ??= ['nome' => $nome, 'quantidade' => 0, 'liquidar' => 0.0];
                $produtos[$nome]['quantidade'] += (int) ($item['quantidade'] ?? 0);
                $produtos[$nome]['liquidar'] += (float) ($item['valor_receber'] ?? 0);
            }
        }

        usort($produtos, fn ($a, $b) => $b['liquidar'] <=> $a['liquidar']);

        return array_slice($produtos, 0, 8);
    }
}
