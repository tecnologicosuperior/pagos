<?php

use App\Models\Notificacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'pagos.proveedores.paymentez' => [
            'server_code' => 'SERVER-CODE',
            'server_key' => 'server-key',
            'client_code' => null,
            'client_key' => null,
            'ips' => ['18.209.1.10', '54.80.0.0/16'],
        ],
        'pagos.destinos' => [
            'diplomados' => ['url' => 'https://diplomados.test/pagos/router', 'secreto' => 'secreto', 'prefijos' => ['1']],
        ],
    ]);

    Queue::fake();
});

/**
 * Envía un webhook válido de Paymentez desde la IP indicada.
 */
function webhookDesdeIp(string $ip): TestResponse
{
    $transaccion = ['id' => 'PR-1', 'status' => '1', 'dev_reference' => '1-Inscripcion-25-abc'];
    $transaccion['stoken'] = md5('PR-1_SERVER-CODE_25_server-key');

    return test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->postJson('/webhooks/paymentez', ['transaction' => $transaccion, 'user' => ['id' => '25']]);
}

test('acepta un webhook desde una IP permitida', function () {
    webhookDesdeIp('18.209.1.10')->assertOk();

    expect(Notificacion::count())->toBe(1);
});

test('acepta un webhook desde una IP dentro de un rango CIDR permitido', function () {
    webhookDesdeIp('54.80.200.7')->assertOk();

    expect(Notificacion::count())->toBe(1);
});

test('rechaza con 403 una IP no permitida sin guardar ni reenviar y lo registra en el log', function () {
    Log::spy();

    webhookDesdeIp('203.0.113.9')
        ->assertForbidden()
        ->assertExactJson(['status' => 'error', 'message' => 'IP no permitida']);

    expect(Notificacion::count())->toBe(0);
    Queue::assertNothingPushed();
    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $mensaje, array $contexto) => $contexto['ip'] === '203.0.113.9' && $contexto['proveedor'] === 'paymentez');
});

test('no filtra cuando la lista de IPs está vacía', function () {
    config(['pagos.proveedores.paymentez.ips' => []]);

    webhookDesdeIp('203.0.113.9')->assertOk();

    expect(Notificacion::count())->toBe(1);
});
