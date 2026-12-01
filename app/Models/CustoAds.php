<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustoAds extends Model
{
    protected $table = 'custos_ads';

    protected $fillable = ['loja_id', 'marketplace', 'data', 'valor', 'descricao', 'origem'];

    public const MARKETPLACES = ['tiktok' => 'TikTok', 'mercadolivre' => 'Mercado Livre', 'shopee' => 'Shopee'];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'valor' => 'decimal:2',
        ];
    }

    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }
}
