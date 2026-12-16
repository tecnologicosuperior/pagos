<?php

use App\Models\Entrega;
use App\Models\Notificacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const COMPONENTE_ENLACE_PAGO = 'pagos::generar-enlace-pago';

const URL_ENLACE_PAGO = 'https://pay.paymentez.com/linktopay/ABC123';

beforeEach(function () {
    config([
        'pagos.proveedores.paymentez.url' => 'https://noccapi.paymentez.com/linktopay/init_order/',
        'pagos.proveedores.paymentez.server_code' => 'CODIGO-PRUEBA',
        'pagos.proveedores.paymentez.server_key' => 'LLAVE-PRUEBA',
    ]);
});

/**
 * Componente del formulario con todos los campos válidos diligenciados.
 */
function formularioEnlacePago(): Testable
{
    return Livewire::test(COMPONENTE_ENLACE_PAGO)
        ->set('nombre', ' ana maría ')
        ->set('apellido', 'pérez gómez ')
        ->set('tipoDocumento', 'Cédula de Ciudadanía - CC.')
        ->set('documento', '1234567890')
        ->set('correo', 'ana@example.com')
        ->set('concepto', 'Derechos de grado')
        ->set('valor', '150000')
        ->set('observacion', 'Pago del segundo semestre');
}

test('la página pública de pagos carga sin autenticación y sin la barra superior', function () {
    $this->assertGuest();

    $respuesta = $this->get(route('pagos.formulario'))
        ->assertOk()
        ->assertSee('<title>Realizar un Pago | ' . config('app.name') . '</title>', false)
        ->assertSeeLivewire(COMPONENTE_ENLACE_PAGO)
        ->assertSee('Realizar un Pago')
        ->assertSee('Diligencia tus datos y el concepto del pago para generar un enlace de pago seguro con Paymentez.')
        ->assertSee('Generar Enlace de Pago')
        ->assertSee('Nombre *')
        ->assertSee('¿Qué vas a pagar?')
        ->assertSee('Información adicional sobre el pago (opcional)')
        ->assertDontSee('class="topbar"', false);

    foreach (config('pagos.tipos_documento') as $tipo) {
        $respuesta->assertSee('<option value="' . e($tipo) . '"', false);
    }

    expect(route('pagos.formulario', absolute: false))->toBe('/pagar')
        ->and(config('pagos.tipos_documento'))->toBe([
            'Cédula de Ciudadanía - CC.',
            'Tarjeta de Identidad - TI.',
            'Permiso Especial de Permanencia - PEP.',
            'Permiso de Protección Temporal - PPT.',
            'Cédula ó Identificación de Extranjería - CE.',
            'Número Único de Identificación Personal - NUIP.',
            'Pasaporte - Ppte.',
        ]);
});

test('genera el enlace de pago con la petición exacta a Paymentez sin escribir en la base de datos', function () {
    $this->freezeSecond();
    Http::fake(['*' => Http::response(['data' => ['payment' => ['payment_url' => URL_ENLACE_PAGO]]])]);

    $notificacionesAntes = Notificacion::count();
    $entregasAntes = Entrega::count();
    $escrituras = [];
    DB::listen(function ($consulta) use (&$escrituras) {
        if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $consulta->sql)) {
            $escrituras[] = $consulta->sql;
        }
    });

    formularioEnlacePago()
        ->call('generarEnlacePago')
        ->assertHasNoErrors()
        ->assertSet('enlacePago', URL_ENLACE_PAGO)
        ->assertSee('¡Tu enlace de pago está listo!')
        ->assertSee(URL_ENLACE_PAGO)
        ->assertSee(Str::currency(150000))
        ->assertSee('Derechos de grado')
        ->assertSee('Copiar')
        ->assertSee('Pagar')
        ->assertSee('Generar Otro Enlace');

    $timestamp = now()->getTimestamp();
    $token = base64_encode('CODIGO-PRUEBA;' . $timestamp . ';' . hash('sha256', 'LLAVE-PRUEBA' . $timestamp));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://noccapi.paymentez.com/linktopay/init_order/'
        && $request->method() === 'POST'
        && $request->header('auth-token') === [$token]
        && $request->data() === [
            'user' => [
                'id' => '1234567890',
                'email' => 'ana@example.com',
                'name' => 'ANA MARÍA',
                'last_name' => 'PÉREZ GÓMEZ',
            ],
            'order' => [
                'dev_reference' => '10-PT-1234567890-' . now()->format('YmdHis'),
                'description' => 'CC 1234567890 - Derechos de grado / Pago del segundo semestre',
                'amount' => 150000,
                'installments_type' => 0,
                'currency' => 'COP',
            ],
            'configuration' => [
                'partial_payment' => false,
                'allowed_payment_methods' => ['All', 'Cash', 'BankTransfer', 'Card'],
                'success_url' => route('pagos.exito'),
                'failure_url' => route('pagos.fallo'),
                'pending_url' => route('pagos.pendiente'),
                'review_url' => route('pagos.revision'),
            ],
        ]);

    expect($escrituras)->toBe([])
        ->and(Notificacion::count())->toBe($notificacionesAntes)
        ->and(Entrega::count())->toBe($entregasAntes);
});

test('la descripción usa la abreviatura del documento, omite la observación vacía y se corta a 250 caracteres', function () {
    Http::fake(['*' => Http::response(['data' => ['payment' => ['payment_url' => URL_ENLACE_PAGO]]])]);

    formularioEnlacePago()
        ->set('tipoDocumento', 'Pasaporte - Ppte.')
        ->set('observacion', '')
        ->call('generarEnlacePago')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $request): bool => $request['order']['description'] === 'Ppte 1234567890 - Derechos de grado');

    Http::fake(['*' => Http::response(['data' => ['payment' => ['payment_url' => URL_ENLACE_PAGO]]])]);

    $documento = Str::repeat('9', 20);

    formularioEnlacePago()
        ->set('documento', $documento)
        ->set('concepto', Str::repeat('a', 100))
        ->set('observacion', Str::repeat('b', 120))
        ->set('tipoDocumento', 'Número Único de Identificación Personal - NUIP.')
        ->call('generarEnlacePago')
        ->assertHasNoErrors();

    // 'NUIP ' + 20 + ' - ' + 100 + ' / ' + 120 = 251 caracteres; se envían los primeros 250.
    Http::assertSent(fn (Request $request): bool => $request['order']['description'] === 'NUIP ' . $documento . ' - ' . Str::repeat('a', 100) . ' / ' . Str::repeat('b', 119));
});

test('muestra el error y lo registra cuando Paymentez no devuelve el enlace', function () {
    Log::spy();
    Http::fake(['*' => Http::response(['error' => ['type' => 'Unauthorized']], 401)]);

    formularioEnlacePago()
        ->call('generarEnlacePago')
        ->assertHasErrors('enlacePago')
        ->assertSet('enlacePago', null)
        ->assertSee('No fue posible generar el enlace de pago. Intenta de nuevo en unos minutos.')
        ->assertDontSee('¡Tu enlace de pago está listo!');

    Log::shouldHaveReceived('error')->once();
});

test('registra el error cuando Paymentez responde 2xx sin el enlace de pago', function () {
    Log::spy();
    Http::fake(['*' => Http::response(['data' => ['payment' => []]])]);

    formularioEnlacePago()
        ->call('generarEnlacePago')
        ->assertHasErrors('enlacePago')
        ->assertSet('enlacePago', null)
        ->assertSee('No fue posible generar el enlace de pago. Intenta de nuevo en unos minutos.');

    Log::shouldHaveReceived('error')->once();
});

test('el enlace de pago no se puede modificar desde el navegador', function () {
    Livewire::test(COMPONENTE_ENLACE_PAGO)->set('enlacePago', 'javascript:alert(1)');
})->throws(CannotUpdateLockedPropertyException::class);

test('sin PAYMENTEZ_URL muestra el error y lo registra sin contactar a Paymentez', function () {
    Log::spy();
    config(['pagos.proveedores.paymentez.url' => null]);
    Http::fake();

    formularioEnlacePago()
        ->call('generarEnlacePago')
        ->assertHasErrors('enlacePago')
        ->assertSet('enlacePago', null)
        ->assertSee('No fue posible generar el enlace de pago. Intenta de nuevo en unos minutos.');

    Http::assertNothingSent();
    Log::shouldHaveReceived('error')->once();
});

test('valida los campos obligatorios y el valor mínimo sin contactar a Paymentez', function () {
    Http::fake();

    Livewire::test(COMPONENTE_ENLACE_PAGO)
        ->set('valor', 500)
        ->assertHasErrors(['valor' => 'min'])
        ->set('tipoDocumento', 'Otro documento')
        ->assertHasErrors(['tipoDocumento' => 'in'])
        ->call('generarEnlacePago')
        ->assertHasErrors([
            'nombre' => 'required',
            'apellido' => 'required',
            'tipoDocumento' => 'in',
            'documento' => 'required',
            'correo' => 'required',
            'concepto' => 'required',
            'valor' => 'min',
        ])
        ->assertHasNoErrors('observacion')
        ->assertSet('enlacePago', null);

    Http::assertNothingSent();
});

test('limita a cinco los enlaces generados por minuto', function () {
    $this->freezeSecond();
    Http::fake(['*' => Http::response(['data' => ['payment' => ['payment_url' => URL_ENLACE_PAGO]]])]);

    for ($intento = 0; $intento < 5; $intento++) {
        formularioEnlacePago()->call('generarEnlacePago')->assertHasNoErrors();
    }

    formularioEnlacePago()
        ->call('generarEnlacePago')
        ->assertHasErrors('enlacePago')
        ->assertSet('enlacePago', null)
        ->assertSee('Has generado demasiados enlaces de pago. Intenta de nuevo en 60 segundos.');

    Http::assertSentCount(5);
});

test('generar otro enlace limpia el formulario', function () {
    Http::fake(['*' => Http::response(['data' => ['payment' => ['payment_url' => URL_ENLACE_PAGO]]])]);

    formularioEnlacePago()
        ->call('generarEnlacePago')
        ->assertSet('enlacePago', URL_ENLACE_PAGO)
        ->call('nuevoEnlace')
        ->assertSet('enlacePago', null)
        ->assertSet('nombre', null)
        ->assertSet('apellido', null)
        ->assertSet('tipoDocumento', null)
        ->assertSet('documento', null)
        ->assertSet('correo', null)
        ->assertSet('concepto', null)
        ->assertSet('valor', null)
        ->assertSet('observacion', null)
        ->assertHasNoErrors()
        ->assertSee('Generar Enlace de Pago');
});

test('las páginas de retorno de Paymentez cargan sin autenticación', function (string $ruta, string $rutaRelativa, string $titulo, string $mensaje) {
    $this->get(route($ruta))
        ->assertOk()
        ->assertSee('<title>' . $titulo . ' | ' . config('app.name') . '</title>', false)
        ->assertSee($titulo)
        ->assertSee($mensaje)
        ->assertSee('href="' . route('pagos.formulario') . '"', false)
        ->assertDontSee('class="topbar"', false);

    expect(route($ruta, absolute: false))->toBe($rutaRelativa);
})->with([
    'éxito' => ['pagos.exito', '/pagar/exito', 'Pago Exitoso', 'Su pago se ha procesado exitosamente. Gracias por su paciencia.'],
    'fallo' => ['pagos.fallo', '/pagar/fallo', 'Pago Fallido', 'Ocurrió un error al momento de procesar su pago.'],
    'pendiente' => ['pagos.pendiente', '/pagar/pendiente', 'Pago Pendiente', 'Su pago se encuentra pendiente de confirmación.'],
    'revisión' => ['pagos.revision', '/pagar/revision', 'Pago en Revisión', 'Su pago se encuentra en proceso de revisión.'],
]);
