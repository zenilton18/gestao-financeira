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
        'divida_id',
        'tipo_lancamento',
    ];

    protected $casts = [
        'data_vencimento' => 'date',
        'data_pagamento' => 'date',
        'quantidade' => 'integer',
        'valor' => 'float',
    ];

    public function produto()
    {
        return $this->belongsTo(Produto::class,'produto_id');
    }

    public function divida()
    {
        return $this->belongsTo(Divida::class,'divida_id');
    }

    public function scopeApenasFinanceiro($query)
    {
        return $query->where(function($q){
            $q->whereNull('centro_custo')
                ->orWhere('centro_custo','!=','venda_produtos');
        });
    }

    public function scopeApenasVendasProdutos($query)
    {
        return $query->where('centro_custo','venda_produtos');
    }
}