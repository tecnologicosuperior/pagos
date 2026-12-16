<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Queue\Console\WorkCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Procesamiento de Colas: Entregas a PoliSoft y Diplomados
Schedule::command(WorkCommand::class, ['--stop-when-empty', '--max-time=50', '--memory=512', '--timeout=85', '--tries=1'])
    ->everyMinute()
    ->withoutOverlapping(10)
    ->runInBackground();
