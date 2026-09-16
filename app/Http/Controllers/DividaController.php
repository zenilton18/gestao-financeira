<?php

namespace App\Http\Controllers;

use App\Models\Conta;
use App\Models\Divida;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DividaController extends Controller
{
    public function index()
    {
        $dividas=Divida::latest()->get();

        return view('dividas.index',compact('dividas'));
    }

    public function create()
    {
        return view('dividas.cadastro');
    }

    public function store(Request $request)
    {
        $dados=$request->validate([
            'nome'=>'required|string|max:255',
            'descricao'=>'nullable|string',
            'valor_original'=>'required|numeric|min:0.01',
            'data_inicio'=>'required|date',
            'data_vencimento'=>'nullable|date',
        ]);

        $divida=Divida::create([
            'nome'=>$dados['nome'],
            'descricao'=>$dados['descricao']??null,
            'valor_original'=>$dados['valor_original'],
            'data_inicio'=>$dados['data_inicio'],
            'data_vencimento'=>$dados['data_vencimento']??null,
            'status'=>'aberta',
        ]);

        return redirect()
            ->route('dividas.index')
            ->with('sucesso','Dívida criada com sucesso!');
    }

    public function show(Divida $divida)
    {
        $lancamentos=$divida->lancamentos()->latest()->get();

        $valorOriginal=(float) $divida->valor_original;
        $pago=$divida->pago();
        $juros=$divida->juros();
        $valorGasto=$divida->valorGasto();
        $saldo=$divida->saldo();
        $percentualPago=$divida->percentualPago();

        return view('dividas.detalhes',compact(
            'divida',
            'lancamentos',
            'valorOriginal',
            'pago',
            'juros',
            'valorGasto',
            'saldo',
            'percentualPago'
        ));
    }

    public function adicionarLancamento(Request $request,Divida $divida)
    {
        $dados=$request->validate([
            'tipo_lancamento'=>'required|in:acrescimo,abatimento',
            'descricao'=>'required|string|max:255',
            'valor'=>'required|numeric|min:0.01',
            'data_vencimento'=>'required|date',
        ]);

        $valor=round((float) $dados['valor'],2);

        if($dados['tipo_lancamento']==='abatimento'&&$valor>$divida->saldo()){
            throw ValidationException::withMessages([
                'valor'=>'O pagamento não pode ser maior que o saldo da dívida.',
            ]);
        }

        Conta::create([
            'tipo'=>'pagar',
            'descricao'=>$dados['descricao'],
            'valor'=>$valor,
            'data_vencimento'=>$dados['data_vencimento'],
            'status'=>'pendente',
            'numero_parcela'=>1,
            'total_parcelas'=>1,
            'divida_id'=>$divida->id,
            'tipo_lancamento'=>$dados['tipo_lancamento'],
        ]);

        $divida->update([
            'status'=>$divida->saldo()<=0?'quitada':'aberta',
        ]);

        return redirect()
            ->route('dividas.show',$divida)
            ->with('sucesso','Lançamento registrado com sucesso!');
    }
}