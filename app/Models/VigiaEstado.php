<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VigiaEstado extends Model
{
    protected $table = 'vigia_estado';

    protected $fillable = ['chave', 'dados'];

    protected function casts(): array
    {
        return ['dados' => 'array'];
    }

    public static function ler(string $chave, $padrao = null)
    {
        return static::where('chave', $chave)->first()?->dados ?? $padrao;
    }

    public static function gravar(string $chave, $dados): void
    {
        static::updateOrCreate(['chave' => $chave], ['dados' => $dados]);
    }
}
