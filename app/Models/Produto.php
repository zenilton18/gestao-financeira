<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'nome',
        'imagem',
        'preco_custo',
        'preco_venda',
        'quantidade_estoque',
        'estoque_minimo',
    ];

    protected $casts = [
        'preco_custo' => 'decimal:2',
        'preco_venda' => 'decimal:2',
        'quantidade_estoque' => 'integer',
        'estoque_minimo' => 'integer',
    ];

    /**
     * Retorna o valor ganho por unidade.
     */
    protected function valorGanho(): Attribute
    {
        return Attribute::make(
            get: fn () =>
                (float) $this->preco_venda -
                (float) $this->preco_custo
        );
    }

    /**
     * Retorna o percentual de ganho.
     */
    protected function percentualGanho(): Attribute
    {
        return Attribute::make(
            get: function () {

                $precoCusto = (float) $this->preco_custo;

                if ($precoCusto <= 0) {
                    return 0;
                }

                return (
                    (
                        (float) $this->preco_venda -
                        $precoCusto
                    ) / $precoCusto
                ) * 100;
            }
        );
    }

    /**
     * Verifica se o estoque está baixo.
     */
    protected function estoqueBaixo(): Attribute
    {
        return Attribute::make(
            get: fn () =>
                $this->quantidade_estoque <= $this->estoque_minimo
        );
    }
        public function produto()
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }
}