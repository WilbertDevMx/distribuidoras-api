<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Procesar corte los días 14 y 28 de cada mes a las 00:01
Schedule::job(new \App\Jobs\ProcesarCorte)->twiceMonthly(14, 28, '00:01');

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');