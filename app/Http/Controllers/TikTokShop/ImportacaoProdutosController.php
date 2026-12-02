<?php

namespace App\Http\Controllers\TikTokShop;

use App\Http\Controllers\Controller;
use App\Models\Loja;
use App\Services\Catalogo\CalculadoraLucro;
use App\Services\Catalogo\ImportadorCatalogo;
use App\Services\TikTokShop\LeitorCatalogoTikTok;
use Illuminate\Http\Request;

class ImportacaoProdutosController extends Controller
{
    public function formulario()
    {
        return view('tiktok-shop.importacao-produtos', [
            'lojas' => Loja::where('marketplace', 'tiktok')->orderBy('nome')->get(),
        ]);
    }

    public function importar(
        Request $requisicao,
        LeitorCatalogoTikTok $leitor,
        ImportadorCatalogo $importador,
        CalculadoraLucro $calculadora
    ) {
        $requisicao->validate([
            'loja_id' => ['required', 'exists:lojas,id'],
            'arquivos' => ['required', 'array', 'max:20'],
            'arquivos.*' => ['file', 'mimes:zip,xlsx', 'max:20480'],
        ], [
            'loja_id.required' => 'Escolha a conta do TikTok.',
            'arquivos.required' => 'Escolha o .zip (ou os .xlsx) baixado do Editar produtos em massa.',
            'arquivos.*.mimes' => 'Envie o arquivo .zip ou as planilhas .xlsx.',
        ]);

        $loja = Loja::findOrFail($requisicao->loja_id);

        try {
            $linhas = $leitor->ler(array_map(
                fn ($arquivo) => $this->comExtensao($arquivo),
                $requisicao->file('arquivos')
            ));
            $resultado = $importador->importar($linhas, $loja, 'tiktok');
        } catch (\Throwable $erro) {
            return back()->withInput()->withErrors(['arquivos' => 'Não consegui importar: ' . $erro->getMessage()]);
        }

        [$recalculados] = $calculadora->recalcularSemCusto();
        $resultado['pedidos_recalculados'] = $recalculados;

        return redirect()->route('tiktok-shop.importar-produtos')
            ->with('resultado', $resultado)
            ->with('lojaResultado', $loja->nome);
    }

    /** O arquivo temporário do upload não tem extensão; o leitor precisa dela para saber se é zip. */
    private function comExtensao($arquivo): string
    {
        $destino = $arquivo->getRealPath() . '.' . strtolower($arquivo->getClientOriginalExtension());
        copy($arquivo->getRealPath(), $destino);

        return $destino;
    }
}
