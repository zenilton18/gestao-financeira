<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Atualização automática (só lê na Shopee e no Mercado Livre; grava no nosso banco).
| No servidor precisa do cron: * * * * * php artisan schedule:run
|
| A hospedagem bloqueia proc_open, então Schedule::command() (que abre outro processo) falha.
| Por isso cada tarefa roda dentro do próprio schedule:run, com Artisan::call().
*/
$tarefa = function (string $comando) {
    return function () use ($comando) {
        try {
            Artisan::call($comando);
            Log::info("[Agendador] {$comando}", ['saida' => trim(Artisan::output())]);
        } catch (\Throwable $erro) {
            Log::error("[Agendador] {$comando} falhou", ['erro' => $erro->getMessage()]);
        }
    };
};

$agendar = fn (string $comando) => Schedule::call($tarefa($comando))->name($comando)->withoutOverlapping(30);

$agendar('mercadolivre:importar-pedidos --a-liberar')->dailyAt('05:00');
$agendar('shopee:importar pedidos --a-liberar')->dailyAt('05:20');
// rede de segurança: de hora em hora pega algum pedido que o webhook tenha perdido
$agendar('mercadolivre:importar-pedidos --dias=2')->hourlyAt(15);
$agendar('shopee:importar pedidos --dias=2')->hourlyAt(35);
$agendar('mercadolivre:importar-ads --dias=7')->dailyAt('06:00');
$agendar('shopee:importar-ads --dias=7')->dailyAt('06:10');
// o gasto de ads do dia (e de ontem) só fecha mais tarde: atualiza de hora em hora
$agendar('mercadolivre:importar-ads --dias=2')->hourlyAt(45);
$agendar('shopee:importar-ads --dias=2')->hourlyAt(50);
// vigia da loja: promoções, rebate, ads, reputação e produtos parados (de 3 em 3 horas, das 7h às 22h)
$agendar('vigia:verificar')->cron('5 7-22/3 * * *');
