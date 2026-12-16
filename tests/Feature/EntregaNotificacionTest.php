<?php

use App\Jobs\EnviarEntrega;
use App\Models\Entrega;
use App\Models\Notificacion;
use App\Services\NotificacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'pagos.destinos.diplomados' => ['url' => 'https://diplomados.test/pagos/router', 'secreto' => 'secreto-diplomados', 'prefijos' => ['1']],
        'pagos.entregas.intentos' => 3,
    ]);

    $this->notificacion = Notificacion::create([
        'uuid' => '7f1c2a8e-0000-4000-8000-000000000001',
        'proveedor' => 'paymentez',
        'transaccion_id' => 'PR-1001',
        'referencia' => '1-Inscripcion-25-abc',
        'estado' => 'Aprobado',
        'clave' => 'paymentez|PR-1001|1|3',
        'contenido' => ['transaction' => ['id' => 'PR-1001']],
        'evento' => ['version' => 1, 'evento' => '7f1c2a8e-0000-4000-8000-000000000001', 'transaccion' => ['estado' => 'aprobado']],
    ]);

    $this->entrega = Entrega::create([
        'notificacion_id' => $this->notificacion->id,
        'destino' => 'diplomados',
        'estado' => 'Pendiente',
    ]);
});

test('envía el evento firmado con HMAC y marca la entrega como entregada con un 2xx', function () {
    Http::fake(['diplomados.test/*' => Http::response(['status' => 'ok'], 200)]);

    (new EnviarEntrega($this->entrega))->handle();

    Http::assertSent(function (Request $request) {
        $timestamp = $request->header('X-Pagos-Timestamp')[0];
        $firma = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $request->body(), 'secreto-diplomados');

        return $request->url() === 'https://diplomados.test/pagos/router'
            && $request->method() === 'POST'
            && $request->header('X-Pagos-Evento')[0] === '7f1c2a8e-0000-4000-8000-000000000001'
            && hash_equals($firma, $request->header('X-Pagos-Firma')[0])
            && $request->data() === $this->notificacion->evento;
    });

    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Entregada')
        ->and($entrega->intentos)->toBe(1)
        ->and($entrega->codigo_respuesta)->toBe(200)
        ->and($entrega->entregada_en)->not->toBeNull();
});

test('registra el intento fallido y deja la entrega pendiente para reintentar', function () {
    Http::fake(['diplomados.test/*' => Http::response('Error interno', 500)]);

    (new EnviarEntrega($this->entrega))->handle();

    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Pendiente')
        ->and($entrega->intentos)->toBe(1)
        ->and($entrega->codigo_respuesta)->toBe(500)
        ->and($entrega->respuesta)->toBe('Error interno');
});

test('registra un error de conexión como intento fallido', function () {
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    (new EnviarEntrega($this->entrega))->handle();

    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Pendiente')
        ->and($entrega->intentos)->toBe(1)
        ->and($entrega->codigo_respuesta)->toBeNull()
        ->and($entrega->respuesta)->toBe('Connection refused');
});

test('marca la entrega como fallida al agotar los intentos configurados', function () {
    Http::fake(['diplomados.test/*' => Http::response('Error interno', 500)]);
    $this->entrega->update(['intentos' => 2]);

    (new EnviarEntrega($this->entrega))->handle();

    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Fallida')->and($entrega->intentos)->toBe(3);
});

test('no vuelve a enviar una entrega ya entregada', function () {
    Http::fake();
    $this->entrega->update(['estado' => 'Entregada']);

    (new EnviarEntrega($this->entrega))->handle();

    Http::assertNothingSent();
    expect($this->entrega->fresh()->intentos)->toBe(0);
});

test('no envía y marca como fallida una entrega cuyo destino no tiene secreto', function () {
    Http::fake();
    config(['pagos.destinos.diplomados.secreto' => ' ']);

    (new EnviarEntrega($this->entrega))->handle();

    Http::assertNothingSent();
    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Fallida')
        ->and($entrega->intentos)->toBe(0)
        ->and($entrega->respuesta)->toBe('Destino sin URL o secreto configurado');
});

test('reprograma los reintentos con espera creciente hasta agotar los intentos', function () {
    Http::fake(['diplomados.test/*' => Http::response('No disponible', 503)]);
    config(['pagos.entregas.intentos' => 10]);
    $esperas = [];

    for ($i = 0; $i < 10; $i++) {
        $job = (new EnviarEntrega($this->entrega))->withFakeQueueInteractions();
        $job->handle();
        if ($job->job->isReleased()) {
            $esperas[] = $job->job->releaseDelay;
        }
    }

    expect($esperas)->toBe([60, 300, 900, 1800, 3600, 7200, 21600, 21600, 21600])
        ->and($this->entrega->fresh()->estado)->toBe('Fallida')
        ->and($this->entrega->fresh()->intentos)->toBe(10);
});

test('un envío de una ronda anterior no contacta al destino ni modifica la entrega', function () {
    Http::fake();
    $job = (new EnviarEntrega($this->entrega))->withFakeQueueInteractions();

    $this->entrega->update(['ronda' => 1]);
    $job->handle();

    Http::assertNothingSent();
    $job->assertNotReleased();
    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Pendiente')
        ->and($entrega->intentos)->toBe(0)
        ->and($entrega->ronda)->toBe(1)
        ->and($entrega->ultimo_intento_en)->toBeNull();
});

test('si la entrega se reenvía durante el envío, el envío anterior no registra su resultado ni se reprograma', function () {
    Http::fake(function () {
        Entrega::query()->whereKey($this->entrega->id)->update(['ronda' => 1, 'intentos' => 0]);

        return Http::response('error', 500);
    });
    $this->entrega->update(['intentos' => 2]);
    $job = (new EnviarEntrega($this->entrega->fresh()))->withFakeQueueInteractions();

    $job->handle();

    Http::assertSentCount(1);
    $job->assertNotReleased();
    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Pendiente')
        ->and($entrega->intentos)->toBe(0)
        ->and($entrega->codigo_respuesta)->toBeNull()
        ->and($entrega->ultimo_intento_en)->toBeNull();
});

test('un envío de una ronda anterior que termina con error no marca la entrega como fallida', function () {
    $job = new EnviarEntrega($this->entrega);

    $this->entrega->update(['ronda' => 1]);
    $job->failed(new RuntimeException('Tiempo de espera agotado'));

    $entrega = $this->entrega->fresh();
    expect($entrega->estado)->toBe('Pendiente')
        ->and($entrega->respuesta)->toBeNull();
});

test('sin POLISOFT_WEBHOOK_PREFIJOS solo el prefijo 9 va a PoliSoft y el 10 de los enlaces libres no tiene destino', function () {
    $original = [
        'putenv' => getenv('POLISOFT_WEBHOOK_PREFIJOS'),
        'env' => $_ENV['POLISOFT_WEBHOOK_PREFIJOS'] ?? null,
        'server' => $_SERVER['POLISOFT_WEBHOOK_PREFIJOS'] ?? null,
    ];

    try {
        putenv('POLISOFT_WEBHOOK_PREFIJOS');
        unset($_ENV['POLISOFT_WEBHOOK_PREFIJOS'], $_SERVER['POLISOFT_WEBHOOK_PREFIJOS']);

        $destinos = (require config_path('pagos.php'))['destinos'];
    } finally {
        if ($original['putenv'] !== false) {
            putenv('POLISOFT_WEBHOOK_PREFIJOS=' . $original['putenv']);
        }

        if ($original['env'] !== null) {
            $_ENV['POLISOFT_WEBHOOK_PREFIJOS'] = $original['env'];
        }

        if ($original['server'] !== null) {
            $_SERVER['POLISOFT_WEBHOOK_PREFIJOS'] = $original['server'];
        }
    }

    config(['pagos.destinos.polisoft' => $destinos['polisoft']]);

    expect($destinos['polisoft']['prefijos'])->toBe(['9'])
        ->and(NotificacionService::destinos('10-PT-1234567890-20260101120000'))->not->toContain('polisoft')
        ->and(NotificacionService::destinos('9-Crédito-4-Referencia-8'))->toContain('polisoft');
});

test('un envío que coincide con otro de la misma entrega se reprograma en lugar de descartarse', function () {
    $this->freezeSecond();
    $job = new EnviarEntrega($this->entrega);
    $bloqueo = $job->middleware()[0];

    // Con 3 intentos hay 2 esperas (60 y 300 s), más una hora de margen para los reprogramados por bloqueo.
    expect($bloqueo->releaseAfter)->toBe(30)
        ->and(property_exists($job, 'tries'))->toBeFalse()
        ->and($job->maxExceptions)->toBe(3)
        ->and($job->backoff)->toBe(60)
        ->and($job->retryUntil()->getTimestamp())->toBe(now()->addSeconds(60 + 300 + 3600)->getTimestamp());
});
