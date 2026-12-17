<?php

namespace App\Http\Controllers\Painel;

use App\Http\Controllers\Controller;
use App\Models\CustoAds;
use App\Models\VigiaAlerta;
use App\Models\VigiaEstado;
use App\Services\Vigia\ResumoLoja;
use App\Services\Vigia\VigiaLoja;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VigiaController extends Controller
{
    public function index(Request $requisicao, ResumoLoja $resumo)
    {
        $mostrarVistos = $requisicao->boolean('vistos');

        $alertas = VigiaAlerta::with('loja')
            ->whereNull('resolvido_em')
            ->when(!$mostrarVistos, fn ($consulta) => $consulta->whereNull('visto_em'))
            ->get()
            ->sortBy(fn ($a) => [$a->nivelInfo()['ordem'], -$a->created_at->timestamp])
            ->values();

        $ultima = VigiaEstado::ler('ultima_verificacao');
        $saude = \App\Models\VigiaEstado::where('chave', 'like', 'saude.%')->orderBy('chave')->get()->pluck('dados');

        return view('painel.vigia', [
            'resumo' => $resumo->calcular(),
            'alertas' => $alertas,
            'porNivel' => $alertas->groupBy('nivel'),
            'vistos' => VigiaAlerta::whereNull('resolvido_em')->whereNotNull('visto_em')->count(),
            'mostrarVistos' => $mostrarVistos,
            'saude' => $saude,
            'ultima' => $ultima ? Carbon::parse($ultima['quando']) : null,
            'errosUltima' => $ultima['erros'] ?? [],
            'marketplaces' => CustoAds::MARKETPLACES,
        ]);
    }

    /** Botão "Verificar agora" (só lê no Mercado Livre e na Shopee). */
    public function verificar(VigiaLoja $vigia)
    {
        set_time_limit(180);
        $r = $vigia->verificar();

        $mensagem = "Verificação feita: {$r['novos']} alerta(s) novo(s).";
        if ($r['erros']) {
            $mensagem .= ' Não consegui olhar: ' . implode(', ', array_keys($r['erros'])) . '.';
        }

        return back()->with('sucesso', $mensagem);
    }

    public function marcarVisto(VigiaAlerta $alerta)
    {
        $alerta->update(['visto_em' => $alerta->visto_em ? null : now()]);

        return back();
    }
}
