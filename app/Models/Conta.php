<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conta extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipo',
        'centro_custo',
        'produto_id',
        'quantidade',
        'descricao',
        'valor',
        'data_vencimento',
        'data_pagamento',
        'status',
        'numero_parcela',
        'total_parcelas',
        'grupo_id',
    ];

    protected $casts = [
        'data_vencimento' => 'date',
        'data_pagamento' => 'date',
        'quantidade' => 'integer',
        'valor' => 'float',
    ];

    /**
     * Produto relacionado ao lançamento.
     */
    public function produto()
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    /**
     * Retorna somente os lançamentos financeiros.
     *
     * Vendas de produtos ficam completamente separadas
     * do financeiro normal.
     */
    public function scopeApenasFinanceiro($query)
    {

    
        return $query
            ->where(function ($q) {
                $q->whereNull('centro_custo')
                    ->orWhere('centro_custo', '!=', 'venda_produtos');
            });

            
            // ->where(function ($q) {
            //     $q->whereNull('centro_custo')
            //         ->orWhere('centro_custo', '!=', 'test');
            // })
            // ->where(function ($q) {
            //     $q->whereNull('descricao')
            //         ->orWhere('descricao', 'not like', '%zenilton%');
            // });
    }

    /**
     * Retorna somente as vendas de produtos.
     */
    public function scopeApenasVendasProdutos($query)
    {
        return $query->where('centro_custo', 'venda_produtos');
    }
}
