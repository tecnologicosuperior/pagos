<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

test('el worker de colas se programa cada minuto con las mismas opciones de PoliSoft', function () {
    $eventos = collect(app(Schedule::class)->events())
        ->filter(fn (Event $evento) => str_contains($evento->command, 'queue:work'));

    expect($eventos)->toHaveCount(1);

    $worker = $eventos->first();

    expect($worker->command)->toContain('queue:work')
        ->and($worker->command)->toEndWith('--stop-when-empty --max-time=50 --memory=512 --timeout=85 --tries=1')
        ->and($worker->expression)->toBe('* * * * *')
        ->and($worker->withoutOverlapping)->toBeTrue()
        ->and($worker->expiresAt)->toBe(10)
        ->and($worker->runInBackground)->toBeTrue();
});

test('el tiempo máximo del worker es menor que el retry_after de la cola', function () {
    expect(85)->toBeLessThan(config('queue.connections.database.retry_after'));
});
