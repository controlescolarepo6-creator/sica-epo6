<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Respaldo de la base de datos cada noche (si el servidor está encendido a esa hora; si no, ver RESPALDOS.md: el aviso externo)
Schedule::command('sica:respaldo')->dailyAt('02:00')->withoutOverlapping();
