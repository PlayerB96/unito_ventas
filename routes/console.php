<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Venta LAN: cada día (días cerrados hoy−7…hoy−1).
Schedule::command('reports:sync --only=venta')->dailyAt('06:00');

// PPTOXBASE_2019: lo cargan a fin de mes (29/30/31) para el mes siguiente.
// Ventana días 1–3 a las 06:00 por si la carga llega tarde el 31.
Schedule::command('reports:sync --only=presupuesto')
    ->monthlyOn(1, '06:00');
Schedule::command('reports:sync --only=presupuesto')
    ->monthlyOn(2, '06:00');
Schedule::command('reports:sync --only=presupuesto')
    ->monthlyOn(3, '06:00');
