<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogoVinculo extends Model
{
    protected $table = 'catalogo_vinculos';

    protected $fillable = ['loja_id', 'marketplace', 'sku_marketplace', 'catalogo_variacao_id'];

    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    public function variacao(): BelongsTo
    {
        return $this->belongsTo(CatalogoVariacao::class, 'catalogo_variacao_id');
    }

    public function nomeMarketplace(): string
    {
        return CustoAds::MARKETPLACES[$this->marketplace] ?? 'Outro';
    }
}
