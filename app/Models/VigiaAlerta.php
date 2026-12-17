<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VigiaAlerta extends Model
{
    protected $table = 'vigia_alertas';

    protected $fillable = [
        'chave', 'tipo', 'nivel', 'marketplace', 'loja_id', 'titulo', 'detalhe', 'link', 'dados',
        'visto_em', 'resolvido_em', 'visto_por_ultimo_em',
    ];

    /** Ordem na tela: o mais urgente primeiro. */
    public const NIVEIS = [
        'critico' => ['ordem' => 1, 'nome' => 'Urgente', 'icone' => 'bi-exclamation-octagon-fill', 'cor' => 'danger'],
        'atencao' => ['ordem' => 2, 'nome' => 'Atenção', 'icone' => 'bi-exclamation-triangle-fill', 'cor' => 'warning'],
        'oportunidade' => ['ordem' => 3, 'nome' => 'Oportunidade', 'icone' => 'bi-piggy-bank-fill', 'cor' => 'success'],
        'info' => ['ordem' => 4, 'nome' => 'Para saber', 'icone' => 'bi-info-circle-fill', 'cor' => 'secondary'],
    ];

    protected function casts(): array
    {
        return [
            'dados' => 'array',
            'visto_em' => 'datetime',
            'resolvido_em' => 'datetime',
            'visto_por_ultimo_em' => 'datetime',
        ];
    }

    public function loja(): BelongsTo
    {
        return $this->belongsTo(Loja::class);
    }

    public function nivelInfo(): array
    {
        return self::NIVEIS[$this->nivel] ?? self::NIVEIS['info'];
    }
}
