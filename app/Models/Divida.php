<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Divida extends Model
{
    protected $table='dividas';

    protected $fillable=[
        'nome',
        'descricao',
        'valor_original',
        'data_inicio',
        'data_vencimento',
        'status',
    ];

    protected $casts=[
        'valor_original'=>'decimal:2',
        'data_inicio'=>'date',
        'data_vencimento'=>'date',
    ];

    public function lancamentos(): HasMany
    {
        return $this->hasMany(Conta::class,'divida_id');
    }

    public function pago(): float
    {
        return round((float) $this->lancamentos()
            ->where('tipo_lancamento','abatimento')
            ->sum('valor'),2);
    }

    public function juros(): float
    {
        return round((float) $this->lancamentos()
            ->where('tipo_lancamento','acrescimo')
            ->sum('valor'),2);
    }

    public function saldo(): float
    {
        return max(0,round(
            (float) $this->valor_original-$this->pago(),2
        ));
    }

    public function percentualPago(): float
    {
        $valor=(float) $this->valor_original;

        if($valor<=0){
            return 0;
        }

        return min(100,round(($this->pago()/$valor)*100));
    }

    public function valorGasto(): float
    {
        return round($this->pago()+$this->juros(),2);
    }
}
