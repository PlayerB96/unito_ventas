<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Diario: venta LAN (días cerrados) + ppto central (mes actual y siguiente).
Schedule::command('reports:sync')->dailyAt('06:00');
