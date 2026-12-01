<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Atualização diária (só lê na Shopee e no Mercado Livre; grava no nosso banco).
| No servidor precisa do cron: * * * * * php artisan schedule:run
*/
Schedule::command('mercadolivre:importar-pedidos --a-liberar')->dailyAt('05:00')->withoutOverlapping();
Schedule::command('shopee:importar pedidos --a-liberar')->dailyAt('05:20')->withoutOverlapping();
Schedule::command('shopee:importar pedidos --dias=3')->dailyAt('05:40')->withoutOverlapping(); // pega algum pedido que o webhook tenha perdido
Schedule::command('mercadolivre:importar-ads --dias=7')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('shopee:importar-ads --dias=7')->dailyAt('06:10')->withoutOverlapping();
