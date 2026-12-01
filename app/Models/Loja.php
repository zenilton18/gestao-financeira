<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loja extends Model
{
    protected $table = 'lojas';

    protected $fillable = ['marketplace', 'nome', 'externo_id', 'shopee_shop_id'];
}
