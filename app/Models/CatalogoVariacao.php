<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogoVariacao extends Model
{
    protected $table = 'catalogo_variacoes';

    protected $fillable = ['catalogo_produto_id', 'nome', 'sku', 'custo', 'ativo'];

    protected function casts(): array
    {
        return [
            'custo' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }

    public function vinculos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CatalogoVinculo::class, 'catalogo_variacao_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(CatalogoProduto::class, 'catalogo_produto_id');
    }

    /** Custo da variação; se estiver vazio, usa o custo do produto. */
    public function custoEfetivo(): float
    {
        return (float) ($this->custo ?? $this->produto?->custo ?? 0);
    }

    public function semCusto(): bool
    {
        return $this->custoEfetivo() <= 0;
    }
}
