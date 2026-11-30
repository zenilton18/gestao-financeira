<?php

namespace App\Models;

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
}
