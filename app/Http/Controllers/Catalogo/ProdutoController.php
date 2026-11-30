<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Models\CatalogoProduto;
use App\Models\PedidoMarketplace;
use App\Services\Catalogo\CalculadoraLucro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProdutoController extends Controller
{
    public function lista(Request $requisicao)
    {
        $busca = trim((string) $requisicao->query('busca'));

        $produtos = CatalogoProduto::query()
            ->with(['variacoes' => fn ($consulta) => $consulta->orderBy('nome'), 'variacoes.vinculos.loja'])
            ->when($busca !== '', fn ($consulta) => $consulta->where('nome', 'like', "%{$busca}%"))
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();

        $pedidosSemCusto = PedidoMarketplace::whereNull('custo_total')->count();

        return view('catalogo.produtos', compact('produtos', 'busca', 'pedidosSemCusto'));
    }

    public function atualizar(Request $requisicao, CatalogoProduto $produto)
    {
        $dados = $requisicao->validate([
            'nome' => ['required', 'string', 'max:255'],
            'custo' => ['nullable', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'max:4096'],
            'variacoes' => ['array'],
            'variacoes.*.custo' => ['nullable', 'numeric', 'min:0'],
        ], [
            'foto.image' => 'A foto precisa ser uma imagem (jpg, png, webp).',
            'foto.max' => 'A foto pode ter no máximo 4 MB.',
        ]);

        if ($requisicao->hasFile('foto')) {
            if ($produto->foto) {
                Storage::disk('public')->delete($produto->foto);
            }
            $produto->foto = $requisicao->file('foto')->store('produtos', 'public');
        }

        $produto->nome = $dados['nome'];
        $produto->custo = $dados['custo'] ?? 0;
        $produto->save();

        foreach ($dados['variacoes'] ?? [] as $idVariacao => $valores) {
            $produto->variacoes()
                ->whereKey($idVariacao)
                ->update(['custo' => ($valores['custo'] ?? '') === '' ? null : $valores['custo']]);
        }

        return back()->with('sucesso', "Produto \"{$produto->nome}\" salvo.");
    }

    /** Calcula o custo só dos pedidos que ficaram sem custo; os demais não mudam. */
    public function recalcularPedidos(CalculadoraLucro $calculadora)
    {
        [$recalculados, $semCusto] = $calculadora->recalcularSemCusto();

        $mensagem = "{$recalculados} pedido(s) recalculado(s).";
        if ($semCusto > 0) {
            $mensagem .= " {$semCusto} ainda sem custo: preencha o custo dos produtos marcados.";
        }

        return back()->with('sucesso', $mensagem);
    }
}
