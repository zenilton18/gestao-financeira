<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PedidoMarketplace extends Model
{
    protected $table = 'pedidos_marketplace';

    protected $fillable = [
        'marketplace',
        'loja_id',
        'status',
        'data_liquidacao',
        'identificador_pedido',
        'data_pedido',
        'quantidade',
        'valor_bruto',
        'valor_venda',
        'valor_liquidar',
        'produtos',
        'pedido_completo',
    ];

    public function loja(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    /** Margem em % sobre o preço de venda (venda líquida); null quando ainda não há custo. */
    public function margem(): ?float
    {
        if ($this->lucro === null || (float) $this->valor_venda <= 0) {
            return null;
        }

        return (float) $this->lucro / (float) $this->valor_venda * 100;
    }

    protected function casts(): array
    {
        return [
            'data_pedido' => 'date',
            'data_liquidacao' => 'date',
            'quantidade' => 'integer',
            'valor_bruto' => 'decimal:2',
            'valor_venda' => 'decimal:2',
            'valor_liquidar' => 'decimal:2',
            'custo_total' => 'decimal:2',
            'lucro' => 'decimal:2',
            'pedido_completo' => 'array',
        ];
    }
}
