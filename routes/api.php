<?php

use App\Http\Controllers\MercadoLivreWebhookController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopeeWebhookController;


Route::post('/shopee/webhook', [
    ShopeeWebhookController::class,
    'handle'
]);
Route::post('/mercadolivre/webhook',[MercadoLivreWebhookController::class,'receber']);

