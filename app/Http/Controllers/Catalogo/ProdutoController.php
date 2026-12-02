<?php

namespace App\Http\Controllers\Catalogo;

use App\Http\Controllers\Controller;
use App\Models\CatalogoProduto;
use App\Models\PedidoMarketplace;
use App\Services\Catalogo\CalculadoraLucro;
use App\Services\Catalogo\JuntadorCatalogo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProdutoController extends Controller
{
    public function lista(Request $requisicao)
    {
        $busca = trim((string) $requisicao->query('busca'));
        $filtro = $requisicao->query('filtro') === 'sem_custo' ? 'sem_custo' : 'todos';

        $produtos = CatalogoProduto::query()
            ->with(['variacoes' => fn ($consulta) => $consulta->orderBy('nome'), 'variacoes.vinculos.loja'])
            ->when($busca !== '', fn ($consulta) => $consulta->where('nome', 'like', "%{$busca}%"))
            ->when($filtro === 'sem_custo', fn ($consulta) => $consulta->semCusto())
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();

        $pedidosSemCusto = PedidoMarketplace::whereNull('custo_total')->count();
        $produtosSemCusto = CatalogoProduto::semCusto()
            ->when($busca !== '', fn ($consulta) => $consulta->where('nome', 'like', "%{$busca}%"))
            ->count();

        return view('catalogo.produtos', compact('produtos', 'busca', 'filtro', 'pedidosSemCusto', 'produtosSemCusto'));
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

    /** Tela "Juntar com…": escolhe o produto que fica e o par de cada variação. */
    public function juntarFormulario(Request $requisicao, CatalogoProduto $produto, JuntadorCatalogo $juntador)
    {
        $produto->load('variacoes.vinculos.loja');

        $destino = $requisicao->filled('destino')
            ? CatalogoProduto::with('variacoes.vinculos.loja')->whereKeyNot($produto->id)->find($requisicao->integer('destino'))
            : null;

        // todos os outros produtos, os mais parecidos com este primeiro
        $opcoes = CatalogoProduto::with('variacoes.vinculos.loja')->whereKeyNot($produto->id)->get()
            ->each(fn ($opcao) => $opcao->parecido = $this->semelhanca($produto->nome, $opcao->nome))
            ->sortByDesc('parecido')->values();

        return view('catalogo.juntar', [
            'produto' => $produto,
            'destino' => $destino,
            'pares' => $destino ? $juntador->sugerirPares($produto, $destino) : [],
            'opcoes' => $opcoes,
        ]);
    }

    /** 0 a 100: quantas palavras do nome os dois produtos têm em comum. */
    private function semelhanca(string $a, string $b): int
    {
        $palavras = fn (string $texto) => collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(\Illuminate\Support\Str::ascii($texto))))
            ->filter(fn ($palavra) => mb_strlen($palavra) > 2 && !in_array($palavra, ['kit', 'pesca', 'para', 'com', 'unidades', 'pcs', 'und'], true))
            // plural simples: iscas -> isca, artificiais -> artificial
            ->map(fn ($palavra) => preg_replace(['/ais$/', '/(?<=[a-z]{3})s$/'], ['al', ''], $palavra))
            ->unique();

        [$pa, $pb] = [$palavras($a), $palavras($b)];
        $menor = min($pa->count(), $pb->count());

        return $menor ? (int) round($pa->intersect($pb)->count() / $menor * 100) : 0;
    }

    public function juntar(Request $requisicao, CatalogoProduto $produto, JuntadorCatalogo $juntador)
    {
        $dados = $requisicao->validate([
            'destino' => ['required', 'integer', 'exists:catalogo_produtos,id'],
            'pares' => ['array'],
            'pares.*' => ['nullable', 'integer'],
        ]);

        $destino = CatalogoProduto::findOrFail($dados['destino']);

        try {
            $resultado = $juntador->juntarProduto($produto, $destino, $dados['pares'] ?? []);
        } catch (\InvalidArgumentException $erro) {
            return back()->withErrors(['destino' => $erro->getMessage()]);
        }

        return redirect()->route('catalogo.produtos', ['busca' => $destino->nome])->with('sucesso', sprintf(
            '"%s" foi juntado em "%s": %d variação(ões) juntada(s), %d movida(s) como nova(s). %d pedido(s) sem custo recalculado(s).',
            $produto->nome,
            $destino->nome,
            $resultado['juntadas'],
            $resultado['movidas'],
            $resultado['pedidos_recalculados'],
        ));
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
