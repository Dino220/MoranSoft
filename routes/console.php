<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('moransoft:respaldo')
    ->dailyAt(config('moransoft.respaldos.hora'))
    ->withoutOverlapping();

Schedule::command('moransoft:avisos')
    ->dailyAt('08:00')
    ->withoutOverlapping();
