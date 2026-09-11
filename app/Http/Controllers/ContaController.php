<?php

namespace App\Http\Controllers;

use App\Models\Conta;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContaController extends Controller
{
    /**
     * Exibe a tela de novo lançamento.
     */
    public function create()
    {
        return view('financeiro.cadastro');
    }

    /**
     * Busca produtos para seleção no lançamento.
     */
    public function buscarProdutos(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | BUSCA POR ID
        |--------------------------------------------------------------------------
        |
        | Usada principalmente quando a página retorna após uma validação
        | com erro e precisa recuperar o produto selecionado.
        |
        */

        if ($request->filled('id')) {

            $produto = Produto::find($request->integer('id'));

            if (!$produto) {
                return response()->json([]);
            }

            return response()->json([
                $this->formatarProdutoParaBusca($produto),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | BUSCA POR NOME
        |--------------------------------------------------------------------------
        */

        $busca = trim(
            (string) $request->input('busca', '')
        );

        if ($busca === '' || mb_strlen($busca) < 2) {
            return response()->json([]);
        }

        $produtos = Produto::query()
            ->where('nome', 'like', '%' . $busca . '%')
            ->orderBy('nome')
            ->limit(20)
            ->get();

        return response()->json(
            $produtos->map(
                fn (Produto $produto) =>
                    $this->formatarProdutoParaBusca($produto)
            )->values()
        );
    }

    /**
     * Formata o produto para retorno da busca.
     */
    private function formatarProdutoParaBusca(Produto $produto): array
    {
        $imagem = null;

        if (!empty($produto->imagem)) {

            $imagem = asset(
                'storage/' . ltrim($produto->imagem, '/')
            );
        }

        $precoCusto = (float) $produto->preco_custo;
        $precoVenda = (float) $produto->preco_venda;

        return [
            'id' => $produto->id,
            'nome' => $produto->nome,
            'imagem' => $imagem,
            'preco_custo' => $precoCusto,
            'preco_venda' => $precoVenda,
            'quantidade_estoque' => (int) $produto->quantidade_estoque,
            'estoque_minimo' => (int) $produto->estoque_minimo,
            'valor_ganho' => round(
                $precoVenda - $precoCusto,
                2
            ),
        ];
    }

    /**
     * Salva um novo lançamento.
     */
    
    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDAÇÃO INICIAL
        |--------------------------------------------------------------------------
        |
        | centro_custo NÃO é obrigatório nesta primeira validação porque,
        | quando houver um produto, ele será definido automaticamente como
        | venda_produtos.
        |
        */

        $dadosValidados = $request->validate([
            'tipo' => [
                'required',
                'in:pagar,receber',
            ],

            'produto_id' => [
                'nullable',
                'integer',
                'exists:produtos,id',
            ],

            'quantidade' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'centro_custo' => [
                'nullable',
                'in:corte,barba,f1,outros,venda_produtos',
            ],

            'descricao' => [
                'nullable',
                'string',
                'max:255',
            ],

            'valor_total' => [
                'required',
                'numeric',
                'min:0.01',
            ],

            'data_vencimento' => [
                'required',
                'date',
            ],

            'status' => [
                'required',
                'in:pago,pendente',
            ],

            'data_pagamento' => [
                'nullable',
                'date',
            ],

            'parcelas' => [
                'required',
                'integer',
                'min:1',
                'max:120',
            ],

            'intervalo' => [
                'required',
                'in:mensal,30_dias,quinzenal,semanal,diario',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | IDENTIFICAR PRODUTO
        |--------------------------------------------------------------------------
        */

        $produtoId = !empty($dadosValidados['produto_id'])
            ? (int) $dadosValidados['produto_id']
            : null;

        $quantidadeProduto = !empty($dadosValidados['quantidade'])
            ? (int) $dadosValidados['quantidade']
            : 1;

        /*
        |--------------------------------------------------------------------------
        | RECEBIMENTO SEM PRODUTO
        |--------------------------------------------------------------------------
        |
        | Somente neste caso o centro de custo precisa ser informado
        | manualmente.
        |
        */

        if (
            $dadosValidados['tipo'] === 'receber' &&
            $produtoId === null &&
            empty($dadosValidados['centro_custo'])
        ) {

            throw ValidationException::withMessages([
                'centro_custo' =>
                    'Selecione o tipo de lançamento: Corte, Barba, F1 ou Outros.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PRODUTO SÓ PODE SER UTILIZADO EM RECEBIMENTO
        |--------------------------------------------------------------------------
        */

        if ($produtoId !== null) {

            if ($dadosValidados['tipo'] !== 'receber') {

                throw ValidationException::withMessages([
                    'produto_id' =>
                        'Produtos só podem ser utilizados em lançamentos de recebimento.',
                ]);
            }

            if ($quantidadeProduto < 1) {

                throw ValidationException::withMessages([
                    'quantidade' =>
                        'A quantidade do produto deve ser maior que zero.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | DATA DE PAGAMENTO
        |--------------------------------------------------------------------------
        */

        if ($dadosValidados['status'] !== 'pago') {

            $dadosValidados['data_pagamento'] = null;
        }

        /*
        |--------------------------------------------------------------------------
        | PRODUTO SELECIONADO
        |--------------------------------------------------------------------------
        |
        | O preço informado pelo navegador não é utilizado.
        | O preço oficial vem do banco de dados.
        |
        */

        if ($produtoId !== null) {

            $produto = Produto::find($produtoId);

            if (!$produto) {

                throw ValidationException::withMessages([
                    'produto_id' =>
                        'O produto selecionado não foi encontrado.',
                ]);
            }

            if (
                (int) $produto->quantidade_estoque
                < $quantidadeProduto
            ) {

                throw ValidationException::withMessages([
                    'quantidade' =>
                        'Estoque insuficiente para o produto "' .
                        $produto->nome .
                        '". Estoque disponível: ' .
                        $produto->quantidade_estoque .
                        '.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | PREÇO OFICIAL
            |--------------------------------------------------------------------------
            */

            $precoVenda = (float) $produto->preco_venda;

            $valorTotalProduto = round(
                $precoVenda * $quantidadeProduto,
                2
            );

            $dadosValidados['valor_total'] =
                $valorTotalProduto;

            /*
            |--------------------------------------------------------------------------
            | CENTRO DE CUSTO AUTOMÁTICO
            |--------------------------------------------------------------------------
            */

            $dadosValidados['centro_custo'] =
                'venda_produtos';

            /*
            |--------------------------------------------------------------------------
            | DESCRIÇÃO AUTOMÁTICA
            |--------------------------------------------------------------------------
            */

            if (
                !isset($dadosValidados['descricao']) ||
                trim($dadosValidados['descricao']) === ''
            ) {

                $dadosValidados['descricao'] =
                    'Venda de ' . $produto->nome;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SEM PRODUTO
        |--------------------------------------------------------------------------
        */

        if ($produtoId === null) {

            $quantidadeProduto = 1;

            if ($dadosValidados['tipo'] !== 'receber') {

                $dadosValidados['centro_custo'] = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | TRANSAÇÃO
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            &$dadosValidados,
            $produtoId,
            $quantidadeProduto
        ) {

            $produto = null;

            /*
            |--------------------------------------------------------------------------
            | TRAVAR PRODUTO
            |--------------------------------------------------------------------------
            */

            if ($produtoId !== null) {

                $produto = Produto::query()
                    ->whereKey($produtoId)
                    ->lockForUpdate()
                    ->first();

                if (!$produto) {

                    throw ValidationException::withMessages([
                        'produto_id' =>
                            'O produto selecionado não foi encontrado.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | CONFERIR ESTOQUE NOVAMENTE
                |--------------------------------------------------------------------------
                */

                if (
                    (int) $produto->quantidade_estoque
                    < $quantidadeProduto
                ) {

                    throw ValidationException::withMessages([
                        'quantidade' =>
                            'O estoque do produto "' .
                            $produto->nome .
                            '" não é suficiente. ' .
                            'Estoque disponível: ' .
                            $produto->quantidade_estoque .
                            '.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | RECALCULAR TOTAL COM PREÇO DO BANCO
                |--------------------------------------------------------------------------
                */

                $precoVenda =
                    (float) $produto->preco_venda;

                $dadosValidados['valor_total'] =
                    round(
                        $precoVenda * $quantidadeProduto,
                        2
                    );

                /*
                |--------------------------------------------------------------------------
                | VENDA DE PRODUTO
                |--------------------------------------------------------------------------
                */

                $dadosValidados['centro_custo'] =
                    'venda_produtos';

                /*
                |--------------------------------------------------------------------------
                | DESCRIÇÃO
                |--------------------------------------------------------------------------
                */

                if (
                    !isset($dadosValidados['descricao']) ||
                    trim($dadosValidados['descricao']) === ''
                ) {

                    $dadosValidados['descricao'] =
                        'Venda de ' . $produto->nome;
                }

                /*
                |--------------------------------------------------------------------------
                | BAIXAR ESTOQUE
                |--------------------------------------------------------------------------
                |
                | A baixa ocorre uma única vez, mesmo que existam várias parcelas.
                |
                */

                $produto->quantidade_estoque =
                    (int) $produto->quantidade_estoque
                    - $quantidadeProduto;

                $produto->save();
            }

            /*
            |--------------------------------------------------------------------------
            | PARCELAMENTO
            |--------------------------------------------------------------------------
            */

            $totalParcelas =
                (int) $dadosValidados['parcelas'];

            $valorTotal =
                round(
                    (float) $dadosValidados['valor_total'],
                    2
                );

            /*
            |--------------------------------------------------------------------------
            | TRABALHAR EM CENTAVOS
            |--------------------------------------------------------------------------
            */

            $valorTotalCentavos =
                (int) round(
                    $valorTotal * 100
                );

            $valorBaseCentavos =
                intdiv(
                    $valorTotalCentavos,
                    $totalParcelas
                );

            $restoCentavos =
                $valorTotalCentavos -
                (
                    $valorBaseCentavos *
                    $totalParcelas
                );

            /*
            |--------------------------------------------------------------------------
            | GRUPO DAS PARCELAS
            |--------------------------------------------------------------------------
            */

            $grupoId =
                (string) Str::uuid();

            /*
            |--------------------------------------------------------------------------
            | PRIMEIRO VENCIMENTO
            |--------------------------------------------------------------------------
            */

            $primeiroVencimento =
                Carbon::parse(
                    $dadosValidados['data_vencimento']
                );

            /*
            |--------------------------------------------------------------------------
            | CRIAR PARCELAS
            |--------------------------------------------------------------------------
            */

            for (
                $numeroParcela = 1;
                $numeroParcela <= $totalParcelas;
                $numeroParcela++
            ) {

                $dataVencimento =
                    $primeiroVencimento->clone();

                /*
                |--------------------------------------------------------------------------
                | INTERVALO
                |--------------------------------------------------------------------------
                */

                if ($numeroParcela > 1) {

                    $quantidadeIntervalos =
                        $numeroParcela - 1;

                    switch (
                        $dadosValidados['intervalo']
                    ) {

                        case 'diario':

                            $dataVencimento->addDays(
                                $quantidadeIntervalos
                            );

                            break;

                        case 'mensal':

                            $dataVencimento->addMonthsNoOverflow(
                                $quantidadeIntervalos
                            );

                            break;

                        case '30_dias':

                            $dataVencimento->addDays(
                                30 * $quantidadeIntervalos
                            );

                            break;

                        case 'quinzenal':

                            $dataVencimento->addDays(
                                15 * $quantidadeIntervalos
                            );

                            break;

                        case 'semanal':

                            $dataVencimento->addDays(
                                7 * $quantidadeIntervalos
                            );

                            break;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | VALOR DA PARCELA
                |--------------------------------------------------------------------------
                */

                $valorParcelaCentavos =
                    $valorBaseCentavos;

                if ($numeroParcela === 1) {

                    $valorParcelaCentavos +=
                        $restoCentavos;
                }

                $valorParcela =
                    $valorParcelaCentavos / 100;

                /*
                |--------------------------------------------------------------------------
                | CRIAR CONTA
                |--------------------------------------------------------------------------
                */

                Conta::create([

                    'tipo' =>
                        $dadosValidados['tipo'],

                    'centro_custo' =>
                        $dadosValidados['tipo'] === 'receber'
                            ? ($dadosValidados['centro_custo'] ?? null)
                            : null,

                    'produto_id' =>
                        $produtoId,

                    'quantidade' =>
                        $produtoId !== null
                            ? $quantidadeProduto
                            : 1,

                    'descricao' =>
                        $dadosValidados['descricao'] ?? '',

                    'valor' =>
                        $valorParcela,

                    'data_vencimento' =>
                        $dataVencimento,

                    'data_pagamento' =>
                        $dadosValidados['status'] === 'pago'
                            ? (
                                $dadosValidados['data_pagamento']
                                ?? now()->format('Y-m-d')
                            )
                            : null,

                    'status' =>
                        $dadosValidados['status'],

                    'numero_parcela' =>
                        $numeroParcela,

                    'total_parcelas' =>
                        $totalParcelas,

                    'grupo_id' =>
                        $grupoId,
                ]);
            }
        });

        /*
        |--------------------------------------------------------------------------
        | RETORNO
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('contas.create')
            ->with(
                'sucesso',
                'Lançamento registrado com sucesso!'
            );
    }



    /**
     * Dá baixa em um lançamento pendente.
     */
    public function darBaixa(Request $request, $id)
    {
        $dadosValidados =
            $request->validate([
                'data_pagamento' => [
                    'required',
                    'date',
                ],
            ]);

        $conta =
            Conta::findOrFail($id);

        $conta->update([
            'status' =>
                'pago',

            'data_pagamento' =>
                $dadosValidados['data_pagamento'],
        ]);

        return redirect()
            ->back()
            ->with(
                'sucesso',
                'Lançamento marcado como pago!'
            );
    }
}
