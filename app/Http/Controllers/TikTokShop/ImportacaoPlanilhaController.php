<?php

namespace App\Http\Controllers\TikTokShop;

use App\Http\Controllers\Controller;
use App\Models\Loja;
use App\Services\TikTokShop\ImportadorPedidosTikTok;
use App\Services\TikTokShop\LeitorPlanilhaTikTok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportacaoPlanilhaController extends Controller
{
    private const PASTA_TEMPORARIA = 'importacoes';

    public function formulario()
    {
        return view('tiktok-shop.importacao', ['lojas' => $this->lojas()]);
    }

    /** Passo 1: lê a planilha e mostra a prévia (ainda não grava nada). */
    public function ler(Request $requisicao, LeitorPlanilhaTikTok $leitor)
    {
        set_time_limit(300);
        $requisicao->validate([
            // pela extensão: o .xlsx do TikTok às vezes é identificado como "zip" pelo conteúdo
            'planilha' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:10240'],
            'loja_id' => ['required', 'exists:lojas,id'],
        ], [
            'planilha.required' => 'Escolha a planilha exportada do TikTok Shop.',
            'planilha.extensions' => 'O arquivo precisa ser .xlsx, .xls ou .csv.',
            'loja_id.required' => 'Escolha a conta do TikTok.',
        ]);

        $loja = Loja::findOrFail($requisicao->loja_id);

        $arquivo = $requisicao->file('planilha');
        $nomeTemporario = Str::uuid() . '.' . $arquivo->getClientOriginalExtension();
        $arquivo->storeAs(self::PASTA_TEMPORARIA, $nomeTemporario);

        try {
            $resultado = $leitor->ler(Storage::path(self::PASTA_TEMPORARIA . '/' . $nomeTemporario));
        } catch (\Throwable $erro) {
            Storage::delete(self::PASTA_TEMPORARIA . '/' . $nomeTemporario);

            return back()->withInput()->withErrors(['planilha' => 'Não consegui ler a planilha: ' . $erro->getMessage()]);
        }

        return view('tiktok-shop.importacao', [
            'lojas' => $this->lojas(),
            'lojaEscolhida' => $loja,
            'arquivoTemporario' => $nomeTemporario,
            'nomeArquivo' => $arquivo->getClientOriginalName(),
            'pedidos' => $resultado['pedidos'],
            'totais' => $resultado['totais'],
        ]);
    }

    /** Passo 2: grava pedidos, produtos e variações. */
    public function confirmar(Request $requisicao, LeitorPlanilhaTikTok $leitor, ImportadorPedidosTikTok $importador)
    {
        set_time_limit(300); // planilha de um mês inteiro
        $dados = $requisicao->validate([
            'arquivo_temporario' => ['required', 'string', 'regex:/^[a-f0-9\-]{36}\.(xlsx|xls|csv)$/'],
            'loja_id' => ['required', 'exists:lojas,id'],
        ]);

        $caminhoRelativo = self::PASTA_TEMPORARIA . '/' . $dados['arquivo_temporario'];

        if (!Storage::exists($caminhoRelativo)) {
            return redirect()->route('tiktok-shop.importar')
                ->withErrors(['planilha' => 'A prévia expirou. Envie a planilha de novo.']);
        }

        $loja = Loja::findOrFail($dados['loja_id']);
        $linhas = $leitor->ler(Storage::path($caminhoRelativo))['pedidos'];
        $resultado = $importador->importar($linhas, $loja);

        Storage::delete($caminhoRelativo);

        $mensagem = sprintf(
            'Conta %s: %d pedidos novos, %d atualizados (%d passaram para liquidado).',
            $loja->nome,
            $resultado['pedidos_novos'],
            $resultado['pedidos_atualizados'],
            $resultado['viraram_liquidados'],
        );

        if ($resultado['ja_liquidados'] > 0) {
            $mensagem .= " {$resultado['ja_liquidados']} já estavam liquidados e não foram alterados.";
        }

        return redirect()->route('tiktok-shop.importar')
            ->with('sucesso', $mensagem)
            ->with('naoVinculados', $resultado['produtos_nao_vinculados'])
            ->with('lojaNaoVinculados', $loja->nome);
    }

    private function lojas()
    {
        return Loja::where('marketplace', 'tiktok')->orderBy('nome')->get();
    }
}
