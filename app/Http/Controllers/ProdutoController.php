<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProdutoController extends Controller
{
    /**
     * Lista os produtos.
     */
    public function listar()
    {
        $produtos = Produto::latest()->paginate(20);

        return view('produtos.index', compact('produtos'));
    }

    /**
     * Exibe a tela de cadastro.
     */
    public function criar()
    {
        return view('produtos.criar');
    }

    /**
     * Salva um novo produto.
     */
    public function salvar(Request $request)
    {
        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
            ],

            'imagem' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'preco_custo' => [
                'required',
                'numeric',
                'min:0',
            ],

            'preco_venda' => [
                'required',
                'numeric',
                'min:0',
            ],

            'quantidade_estoque' => [
                'required',
                'integer',
                'min:0',
            ],

            'estoque_minimo' => [
                'required',
                'integer',
                'min:0',
            ],
        ]);

        if ($request->hasFile('imagem')) {
            $dados['imagem'] = $request
                ->file('imagem')
                ->store('produtos', 'public');
        }

        Produto::create($dados);

        return redirect()
            ->route('produtos.listar')
            ->with(
                'sucesso',
                'Produto cadastrado com sucesso.'
            );
    }

    /**
     * Exibe os detalhes do produto.
     */
    public function visualizar(Produto $produto)
    {
        return view(
            'produtos.visualizar',
            compact('produto')
        );
    }

    /**
     * Exibe a tela de edição.
     */
    public function editar(Produto $produto)
    {
        return view(
            'produtos.editar',
            compact('produto')
        );
    }

    /**
     * Atualiza o produto.
     */
    public function atualizar(
        Request $request,
        Produto $produto
    ) {
        $dados = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
            ],

            'imagem' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'preco_custo' => [
                'required',
                'numeric',
                'min:0',
            ],

            'preco_venda' => [
                'required',
                'numeric',
                'min:0',
            ],

            'quantidade_estoque' => [
                'required',
                'integer',
                'min:0',
            ],

            'estoque_minimo' => [
                'required',
                'integer',
                'min:0',
            ],
        ]);

        if ($request->hasFile('imagem')) {
            if ($produto->imagem) {
                Storage::disk('public')->delete(
                    $produto->imagem
                );
            }

            $dados['imagem'] = $request
                ->file('imagem')
                ->store('produtos', 'public');
        }

        $produto->update($dados);

        return redirect()
            ->route('produtos.listar')
            ->with(
                'sucesso',
                'Produto atualizado com sucesso.'
            );
    }

    /**
     * Exclui o produto.
     */
    public function excluir(Produto $produto)
    {
        if ($produto->imagem) {
            Storage::disk('public')->delete(
                $produto->imagem
            );
        }

        $produto->delete();

        return redirect()
            ->route('produtos.listar')
            ->with(
                'sucesso',
                'Produto excluído com sucesso.'
            );
    }

    /**
     * Adiciona produtos ao estoque.
     */
    public function adicionarEstoque(
        Request $request,
        Produto $produto
    ) {
        $dados = $request->validate([
            'quantidade' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $produto->increment(
            'quantidade_estoque',
            $dados['quantidade']
        );

        return back()->with(
            'sucesso',
            'Estoque adicionado com sucesso.'
        );
    }

    /**
     * Retira produtos do estoque.
     */
    public function retirarEstoque(
        Request $request,
        Produto $produto
    ) {
        $dados = $request->validate([
            'quantidade' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        if (
            $dados['quantidade'] >
            $produto->quantidade_estoque
        ) {
            return back()->withErrors([
                'quantidade' =>
                    'A quantidade retirada não pode ser maior que o estoque atual.',
            ]);
        }

        $produto->decrement(
            'quantidade_estoque',
            $dados['quantidade']
        );

        return back()->with(
            'sucesso',
            'Estoque retirado com sucesso.'
        );
    }
}