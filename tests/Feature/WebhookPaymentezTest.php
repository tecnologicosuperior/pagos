<?php

use App\Jobs\EnviarEntrega;
use App\Models\Entrega;
use App\Models\Notificacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'institucion.id' => 'PS',
        'pagos.proveedores.paymentez' => [
            'server_code' => 'SERVER-CODE',
            'server_key' => 'server-key',
            'client_code' => 'CLIENT-CODE',
            'client_key' => 'client-key',
        ],
        'pagos.destinos' => [
            'diplomados' => ['url' => 'https://diplomados.test/pagos/router', 'secreto' => 'secreto-diplomados', 'prefijos' => ['1']],
            'polisoft' => ['url' => 'https://polisoft.test/pagos/router', 'secreto' => 'secreto-polisoft', 'prefijos' => ['9', '10']],
        ],
    ]);

    Queue::fake();
});

/**
 * Construye un webhook de Paymentez firmado con el par de credenciales indicado.
 *
 * @param  array<string, mixed>  $transaccion
 * @return array<string, mixed>
 */
function webhookPaymentez(array $transaccion = [], string $codigo = 'SERVER-CODE', string $llave = 'server-key'): array
{
    $transaccion = array_merge([
        'id' => 'PR-1001',
        'status' => '1',
        'status_detail' => '3',
        'amount' => '150000.00',
        'dev_reference' => '1-Inscripcion-25-abc',
        'payment_method_type' => '0',
        'authorization_code' => 'AUT123',
    ], $transaccion);

    $usuario = ['id' => '25', 'email' => 'estudiante@correo.com'];
    $transaccion['stoken'] = md5("{$transaccion['id']}_{$codigo}_{$usuario['id']}_{$llave}");

    return ['transaction' => $transaccion, 'user' => $usuario];
}

test('registra un webhook válido y programa la entrega al destino del prefijo', function () {
    $respuesta = $this->postJson('/webhooks/paymentez', webhookPaymentez());

    $respuesta->assertOk()->assertExactJson(['status' => 'ok']);

    $notificacion = Notificacion::sole();
    expect($notificacion->proveedor)->toBe('paymentez')
        ->and($notificacion->transaccion_id)->toBe('PR-1001')
        ->and($notificacion->referencia)->toBe('1-Inscripcion-25-abc')
        ->and($notificacion->estado)->toBe('Aprobado')
        ->and($notificacion->evento['institucion'])->toBe('PS')
        ->and($notificacion->evento['transaccion']['estado'])->toBe('aprobado')
        ->and($notificacion->evento['transaccion']['metodo_pago'])->toBe('tarjeta_credito')
        ->and($notificacion->evento['usuario'])->toBe(['id' => '25', 'email' => 'estudiante@correo.com']);

    $entrega = Entrega::sole();
    expect($entrega->destino)->toBe('diplomados')
        ->and($entrega->estado)->toBe('Pendiente');

    Queue::assertPushed(EnviarEntrega::class, fn (EnviarEntrega $job) => $job->entrega->is($entrega));
});

test('acepta la firma con las credenciales CLIENT y enruta el prefijo 9 a PoliSoft', function () {
    $this->postJson('/webhooks/paymentez', webhookPaymentez(['dev_reference' => '9-Crédito-4-Referencia-8'], 'CLIENT-CODE', 'client-key'))
        ->assertOk();

    expect(Entrega::sole()->destino)->toBe('polisoft');
});

test('reenvía todos los estados con su equivalencia normalizada', function (string $status, string $detalle, string $estado, string $estadoEvento) {
    $this->postJson('/webhooks/paymentez', webhookPaymentez(['status' => $status, 'status_detail' => $detalle]))->assertOk();

    $notificacion = Notificacion::sole();
    expect($notificacion->estado)->toBe($estado)
        ->and($notificacion->evento['transaccion']['estado'])->toBe($estadoEvento);
    expect(Entrega::count())->toBe(1);
})->with([
    ['0', '0', 'Pendiente', 'pendiente'],
    ['1', '3', 'Aprobado', 'aprobado'],
    ['2', '1', 'Cancelado', 'cancelado'],
    ['2', '7', 'Reembolsado', 'reembolsado'],
    ['4', '9', 'Rechazado', 'rechazado'],
    ['5', '0', 'Expirado', 'expirado'],
    ['3', '0', 'Desconocido', 'desconocido'],
]);

test('rechaza con 401 un webhook con firma inválida sin guardar ni reenviar', function () {
    $payload = webhookPaymentez();
    $payload['transaction']['stoken'] = 'firma-falsa';

    $this->postJson('/webhooks/paymentez', $payload)
        ->assertUnauthorized()
        ->assertExactJson(['status' => 'error', 'message' => 'Firma inválida']);

    expect(Notificacion::count())->toBe(0)->and(Entrega::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('rechaza con 422 un webhook malformado sin guardar ni reenviar', function () {
    $this->postJson('/webhooks/paymentez', ['transaction' => ['id' => 'PR-1']])
        ->assertUnprocessable()
        ->assertJsonPath('status', 'error');

    expect(Notificacion::count())->toBe(0)->and(Entrega::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('responde 200 a un webhook duplicado sin crear otra entrega', function () {
    $this->postJson('/webhooks/paymentez', webhookPaymentez())->assertOk();
    $this->postJson('/webhooks/paymentez', webhookPaymentez())
        ->assertOk()
        ->assertExactJson(['status' => 'duplicado']);

    expect(Notificacion::count())->toBe(1)->and(Entrega::count())->toBe(1);
    Queue::assertPushed(EnviarEntrega::class, 1);
});

test('un cambio de estado de la misma transacción es una notificación nueva', function () {
    $this->postJson('/webhooks/paymentez', webhookPaymentez(['status' => '0']))->assertOk();
    $this->postJson('/webhooks/paymentez', webhookPaymentez(['status' => '1']))->assertOk();

    expect(Notificacion::count())->toBe(2)->and(Entrega::count())->toBe(2);
});

test('guarda sin reenviar una referencia cuyo prefijo no tiene destino', function () {
    $this->postJson('/webhooks/paymentez', webhookPaymentez(['dev_reference' => '2-55']))->assertOk();

    expect(Notificacion::count())->toBe(1)->and(Entrega::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('rechaza con 422 campos que no son escalares sin guardar ni reenviar', function (string $grupo, string $campo) {
    $payload = webhookPaymentez();
    $payload[$grupo][$campo] = ['1'];

    $this->postJson('/webhooks/paymentez', $payload)->assertUnprocessable()->assertJsonPath('status', 'error');

    expect(Notificacion::count())->toBe(0);
    Queue::assertNothingPushed();
})->with([
    ['user', 'id'],
    ['transaction', 'status'],
    ['transaction', 'status_detail'],
    ['transaction', 'payment_method_type'],
]);

test('rechaza con 401 cuando las credenciales configuradas están vacías', function () {
    config(['pagos.proveedores.paymentez' => ['server_code' => '', 'server_key' => '', 'client_code' => null, 'client_key' => ' ']]);

    $this->postJson('/webhooks/paymentez', webhookPaymentez([], '', ''))->assertUnauthorized();

    expect(Notificacion::count())->toBe(0);
});

test('rechaza con 422 un cuerpo que no es JSON', function () {
    $this->call('POST', '/webhooks/paymentez', [], [], [], ['CONTENT_TYPE' => 'application/json'], 'no es json')
        ->assertUnprocessable();

    expect(Notificacion::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('acepta un user.id numérico', function () {
    $payload = webhookPaymentez();
    $payload['user']['id'] = 25;

    $this->postJson('/webhooks/paymentez', $payload)->assertOk();

    expect(Notificacion::sole()->evento['usuario']['id'])->toBe('25');
});

test('no guarda ni reenvía el stoken del proveedor', function () {
    $this->postJson('/webhooks/paymentez', webhookPaymentez())->assertOk();

    $notificacion = Notificacion::sole();
    expect($notificacion->contenido['transaction'])->not->toHaveKey('stoken')
        ->and($notificacion->evento['datos_proveedor']['transaction'])->not->toHaveKey('stoken')
        ->and($notificacion->evento['datos_proveedor']['transaction']['id'])->toBe('PR-1001');
});
