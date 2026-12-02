<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogoProduto extends Model
{
    protected $table = 'catalogo_produtos';

    protected $fillable = ['nome', 'foto', 'sku', 'custo', 'ativo'];

    public function urlFoto(): ?string
    {
        if (!$this->foto) {
            return null;
        }

        return str_starts_with($this->foto, 'http') ? $this->foto : asset('storage/' . $this->foto);
    }

    protected function casts(): array
    {
        return [
            'custo' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }

    public function variacoes(): HasMany
    {
        return $this->hasMany(CatalogoVariacao::class, 'catalogo_produto_id');
    }

    /** Produtos com alguma variação sem custo (nem na variação, nem no custo padrão do produto). */
    public function scopeSemCusto(Builder $consulta): Builder
    {
        return $consulta->whereHas('variacoes', fn ($variacao) => $variacao
            ->where('custo', 0)
            ->orWhere(fn ($vazia) => $vazia->whereNull('custo')->whereHas(
                'produto',
                fn ($produto) => $produto->whereNull('custo')->orWhere('custo', '<=', 0)
            )));
    }

    /** Marketplaces/contas onde o produto está anunciado: ["Zenilton · Shopee", ...] */
    public function ondeVende(): array
    {
        return $this->variacoes
            ->flatMap(fn ($variacao) => $variacao->vinculos)
            ->map(fn ($vinculo) => ['marketplace' => $vinculo->marketplace, 'texto' => $vinculo->loja?->nome . ' · ' . $vinculo->nomeMarketplace()])
            ->unique('texto')->sortBy('texto')->values()->all();
    }
}
