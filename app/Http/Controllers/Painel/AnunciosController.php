<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Models\CustoAds;
use App\Services\Vigia\AvaliadorCampanha;
use App\Services\Vigia\VigiaLoja;
use Illuminate\Http\Request;

/** Tela "Avaliação de ads": cada campanha do Mercado Livre e da Shopee, se está boa ou ruim e por quê. */
class AnunciosController extends Controller
{
    public function index(Request $requisicao, AvaliadorCampanha $avaliador)
    {
        $todas = collect($avaliador->campanhas());
        $filtro = $requisicao->query('marketplace');

        $campanhas = $todas
            ->when($filtro, fn ($lista) => $lista->where('marketplace', $filtro))
            ->when(!$requisicao->boolean('paradas'), fn ($lista) => $lista->where('ativa', true))
            ->values();

        $ativas = $todas->where('ativa', true);
        $atualizado = $todas->pluck('atualizado')->filter()->max();

        return view('painel.anuncios', [
            'campanhas' => $campanhas->all(),
            'filtro' => $filtro,
            'mostrarParadas' => $requisicao->boolean('paradas'),
            'paradas' => $todas->where('ativa', false)->count(),
            'totais' => [
                'gasto' => $ativas->sum(fn ($c) => $c['ultimos7']['gasto']),
                'vendas' => $ativas->sum(fn ($c) => $c['ultimos7']['vendas']),
                'lucro' => $ativas->sum(fn ($c) => $c['ultimos7']['lucro']),
                'ruins' => $ativas->whereIn('nivel', ['ruim', 'atencao'])->count(),
                'boas' => $ativas->whereIn('nivel', ['bom', 'ok'])->count(),
            ],
            'contagem' => $todas->where('ativa', true)->countBy('marketplace'),
            'atualizado' => $atualizado,
            'marketplaces' => CustoAds::MARKETPLACES,
        ]);
    }

    /** Botão "Atualizar agora": só lê as campanhas no Mercado Livre e na Shopee. */
    public function atualizar(VigiaLoja $vigia)
    {
        set_time_limit(180);
        $erros = $vigia->atualizarCampanhas();

        $mensagem = 'Campanhas atualizadas.';
        if ($erros) {
            $mensagem .= ' Não consegui ler: ' . implode(', ', array_map(
                fn ($v) => $v === 'campanhasShopee' ? 'Shopee' : 'Mercado Livre', array_keys($erros)
            )) . '.';
        }

        return back()->with('sucesso', $mensagem);
    }
}
