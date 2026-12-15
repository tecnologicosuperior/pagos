<?php

use App\Jobs\EnviarEntrega;
use App\Models\Notificacion;
use App\Models\Role;
use App\Models\User;
use Database\Factories\EntregaFactory;
use Database\Factories\NotificacionFactory;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
});

/**
 * Crea un usuario activo con el rol indicado (1 administrador, el único rol del seeder).
 */
function usuarioConRol(int $rol): User
{
    return User::create([
        'nombre' => "Usuario rol {$rol}",
        'email' => "rol{$rol}@correo.test",
        'documento' => "100{$rol}",
        'password' => 'password',
        'role_id' => $rol,
    ]);
}

/**
 * Crea un usuario con un rol distinto de Administrador. Ese rol no existe en el seeder: simula una fila
 * heredada o un rol agregado a mano, para comprobar que el panel lo rechaza de forma defensiva.
 */
function usuarioConRolAjeno(): User
{
    Role::forceCreate(['id' => 9, 'role' => 'Sin acceso', 'icon' => 'mdi:account-off']);

    return usuarioConRol(9);
}

/**
 * Extrae el HTML de la fila del listado que corresponde a la notificación indicada.
 */
function filaDelListado(string $html, int $id): string
{
    preg_match('/<tr wire:key="notificacion-' . $id . '"[^>]*>.*?<\/tr>/s', $html, $coincidencia);

    return $coincidencia[0] ?? '';
}

/**
 * Extrae el HTML del chip de atención indicado ('todas', 'fallas', 'pendientes' o 'al-dia').
 */
function chipDeAtencion(string $html, string $clave): string
{
    preg_match('/<button[^>]*wire:key="atencion-' . $clave . '"[^>]*>.*?<\/button>/s', $html, $coincidencia);

    return $coincidencia[0] ?? '';
}

/**
 * Envía una petición de actualización de Livewire tal como la envía el navegador: toma la instantánea
 * del componente del HTML de la página y la manda al endpoint de Livewire con las propiedades cambiadas
 * y los métodos llamados. A diferencia de Livewire::test, recorre la ruta real de actualización, donde
 * Livewire vuelve a aplicar el middleware persistente de la ruta original.
 *
 * @param  array<string, mixed>  $propiedades
 * @param  list<array{path: string, method: string, params: array<int, mixed>}>  $llamadas
 */
function actualizarComponente(TestCase $prueba, string $html, array $propiedades = [], array $llamadas = []): TestResponse
{
    preg_match('/wire:snapshot="([^"]*)"/', $html, $coincidencia);

    $carga = json_encode(['components' => [[
        'snapshot' => html_entity_decode($coincidencia[1] ?? '', ENT_QUOTES),
        'updates' => $propiedades,
        'calls' => $llamadas,
    ]]]);

    return $prueba->call('POST', app('livewire')->getUpdateUri(), server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_LIVEWIRE' => '1',
    ], content: $carga);
}

/**
 * Crea una notificación por cada nivel de atención: con una entrega fallida, con una pendiente,
 * con todas entregadas y sin destinos.
 *
 * @return array{fallas: Notificacion, pendientes: Notificacion, alDia: Notificacion, sinDestino: Notificacion}
 */
function notificacionesPorAtencion(): array
{
    $fallas = NotificacionFactory::new()->create(['transaccion_id' => 'PR-FALLA']);
    EntregaFactory::new()->for($fallas)->fallida()->create(['destino' => 'diplomados']);
    EntregaFactory::new()->for($fallas)->create(['destino' => 'polisoft', 'estado' => 'Pendiente']);

    $pendientes = NotificacionFactory::new()->create(['transaccion_id' => 'PR-PEND']);
    EntregaFactory::new()->for($pendientes)->create(['destino' => 'diplomados', 'estado' => 'Pendiente']);
    EntregaFactory::new()->for($pendientes)->create(['destino' => 'polisoft', 'estado' => 'Entregada']);

    $alDia = NotificacionFactory::new()->create(['transaccion_id' => 'PR-OK']);
    EntregaFactory::new()->for($alDia)->create(['destino' => 'diplomados', 'estado' => 'Entregada']);

    $sinDestino = NotificacionFactory::new()->create(['transaccion_id' => 'PR-VACIA']);

    return ['fallas' => $fallas, 'pendientes' => $pendientes, 'alDia' => $alDia, 'sinDestino' => $sinDestino];
}

test('un invitado es redirigido al inicio de sesión desde el listado y el detalle', function () {
    $notificacion = NotificacionFactory::new()->create();

    $this->get(route('notificaciones.index'))->assertRedirect(route('login'));
    $this->get(route('notificaciones.show', $notificacion))->assertRedirect(route('login'));
});

test('un usuario sin rol administrador con sesión iniciada es desconectado al entrar al listado o al detalle', function (string $ruta) {
    $notificacion = NotificacionFactory::new()->create();
    $url = $ruta === 'notificaciones.index' ? route($ruta) : route($ruta, $notificacion);

    $this->actingAs(usuarioConRolAjeno())
        ->get($url)
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertSee('Su usuario no tiene acceso a este software.');
})->with(['notificaciones.index', 'notificaciones.show']);

test('un usuario sin rol administrador o un invitado no puede reenviar una entrega', function (bool $conSesion) {
    $entrega = EntregaFactory::new()->fallida()->create();
    $componente = $conSesion ? Livewire::actingAs(usuarioConRolAjeno())->test('notificacion', ['notificacion' => $entrega->notificacion])
        : Livewire::test('notificacion', ['notificacion' => $entrega->notificacion]);

    $componente->call('confirmarReenvio', $entrega->id)->assertDispatched('errorAuth')->assertNotDispatched('confirmarReenvio');
    $componente->call('reenviar', $entrega->id)->assertDispatched('errorAuth')->assertNotDispatched('reenvioProgramado');

    Queue::assertNothingPushed();
    $actual = $entrega->fresh();
    expect($actual->estado)->toBe('Fallida')->and($actual->intentos)->toBe(5);
})->with(['invitado' => [false], 'rol distinto de administrador' => [true]]);

test('el administrador sigue filtrando el listado y refrescando el detalle con peticiones Livewire', function () {
    $notificaciones = notificacionesPorAtencion();
    $this->actingAs(usuarioConRol(1));

    $listado = actualizarComponente($this, $this->get(route('notificaciones.index'))->assertOk()->getContent(), ['atencion' => 'fallas'])
        ->assertOk();

    expect($listado->json('components.0.effects.html'))->toContain('PR-FALLA')->not->toContain('PR-PEND');

    $detalle = actualizarComponente($this, $this->get(route('notificaciones.show', $notificaciones['fallas']))->assertOk()->getContent(),
        llamadas: [['path' => '', 'method' => '$refresh', 'params' => []]])
        ->assertOk();

    expect($detalle->json('components.0.effects.html'))->toContain('PR-FALLA');
});

test('una petición Livewire al listado se rechaza si el usuario dejó de ser administrador o cerró la sesión', function (bool $cierraSesion) {
    notificacionesPorAtencion();
    $administrador = usuarioConRol(1);
    $html = $this->actingAs($administrador)->get(route('notificaciones.index'))->assertOk()->assertSee('PR-FALLA')->getContent();

    if ($cierraSesion) {
        Auth::logout();
    } else {
        usuarioConRolAjeno();
        $administrador->update(['role_id' => 9]);
    }

    actualizarComponente($this, $html, ['atencion' => 'fallas'])
        ->assertRedirect(route('login'))
        ->assertDontSee('PR-FALLA');

    $this->assertGuest();
})->with(['rol distinto de administrador' => [false], 'sesión cerrada' => [true]]);

test('una petición Livewire al detalle se rechaza si el usuario dejó de ser administrador o cerró la sesión', function (bool $cierraSesion) {
    $entrega = EntregaFactory::new()->fallida()->create(['respuesta' => 'Error interno del destino']);
    $administrador = usuarioConRol(1);
    $html = $this->actingAs($administrador)->get(route('notificaciones.show', $entrega->notificacion))
        ->assertOk()->assertSee('Error interno del destino')->getContent();

    if ($cierraSesion) {
        Auth::logout();
    } else {
        usuarioConRolAjeno();
        $administrador->update(['role_id' => 9]);
    }

    actualizarComponente($this, $html, llamadas: [['path' => '', 'method' => '$refresh', 'params' => []]])
        ->assertRedirect(route('login'))
        ->assertDontSee('Error interno del destino')
        ->assertDontSee($entrega->notificacion->transaccion_id);

    $this->assertGuest();
})->with(['rol distinto de administrador' => [false], 'sesión cerrada' => [true]]);

test('al rechazar una petición Livewire de quien dejó de ser administrador se muestra el motivo en el inicio de sesión', function () {
    $administrador = usuarioConRol(1);
    $html = $this->actingAs($administrador)->get(route('notificaciones.index'))->assertOk()->getContent();
    usuarioConRolAjeno();
    $administrador->update(['role_id' => 9]);

    actualizarComponente($this, $html, ['buscar' => 'PR'])->assertRedirect(route('login'));

    $this->get(route('login'))->assertOk()->assertSee('Su usuario no tiene acceso a este software.');
});

test('el administrador ve las notificaciones con el estado de sus entregas', function () {
    $notificacion = NotificacionFactory::new()->create(['transaccion_id' => 'PR-7001', 'referencia' => '1-Inscripcion-7']);
    EntregaFactory::new()->for($notificacion)->create(['destino' => 'diplomados', 'estado' => 'Entregada']);

    $this->actingAs(usuarioConRol(1))
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertSeeLivewire('notificaciones')
        ->assertSee('<title>Notificaciones | ' . config('app.name') . '</title>', false)
        ->assertSee('PR-7001')
        ->assertSee('1-Inscripcion-7')
        ->assertSee('Diplomados')
        ->assertSee('Entregada');
});

test('el detalle de una notificación inexistente responde 404', function () {
    $this->actingAs(usuarioConRol(1))
        ->get('/notificaciones/999999')
        ->assertNotFound();
});

test('el listado muestra el proveedor y los destinos con inicial mayúscula', function () {
    $notificacion = NotificacionFactory::new()->create(['proveedor' => 'paymentez']);
    EntregaFactory::new()->for($notificacion)->create(['destino' => 'diplomados', 'estado' => 'Entregada']);
    EntregaFactory::new()->for($notificacion)->fallida()->create(['destino' => 'polisoft']);

    $fila = filaDelListado(Livewire::actingAs(usuarioConRol(1))->test('notificaciones')->html(), $notificacion->id);

    expect($fila)->toContain('>Paymentez<')
        ->toContain('Diplomados: Entregada')
        ->toContain('Polisoft: Fallida')
        ->not->toContain('paymentez')
        ->not->toContain('diplomados')
        ->not->toContain('polisoft');
});

test('el administrador filtra por estado, referencia, transacción y fecha', function () {
    NotificacionFactory::new()->create(['transaccion_id' => 'PR-AAA', 'referencia' => '1-Ref-Alfa', 'estado' => 'Aprobado', 'created_at' => '2026-01-10 10:00:00']);
    NotificacionFactory::new()->create(['transaccion_id' => 'PR-BBB', 'referencia' => '9-Ref-Beta', 'estado' => 'Rechazado', 'created_at' => '2026-02-20 10:00:00']);

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificaciones')
        ->assertSee('PR-AAA')->assertSee('PR-BBB')
        ->set('estado', 'Rechazado')
        ->assertSee('PR-BBB')->assertDontSee('PR-AAA')
        ->set('estado', '')
        ->set('buscar', 'Alfa')
        ->assertSee('PR-AAA')->assertDontSee('PR-BBB')
        ->set('buscar', 'PR-BBB')
        ->assertSee('PR-BBB')->assertDontSee('PR-AAA')
        ->set('buscar', '')
        ->set('fechaDesde', '2026-02-01')
        ->assertSee('PR-BBB')->assertDontSee('PR-AAA')
        ->set('fechaDesde', '')
        ->set('fechaHasta', '2026-01-10')
        ->assertSee('PR-AAA')->assertDontSee('PR-BBB');
});

test('el administrador filtra las notificaciones por la atención de sus entregas', function () {
    notificacionesPorAtencion();

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificaciones')
        ->assertSee(['PR-FALLA', 'PR-PEND', 'PR-OK', 'PR-VACIA'])
        ->set('atencion', 'fallas')
        ->assertSee('PR-FALLA')->assertDontSee('PR-PEND')->assertDontSee('PR-OK')->assertDontSee('PR-VACIA')
        ->set('atencion', 'pendientes')
        ->assertSee('PR-PEND')->assertDontSee('PR-FALLA')->assertDontSee('PR-OK')->assertDontSee('PR-VACIA')
        ->set('atencion', 'al-dia')
        ->assertSee('PR-OK')->assertDontSee('PR-VACIA')->assertDontSee('PR-FALLA')->assertDontSee('PR-PEND')
        ->set('atencion', '')
        ->assertSee(['PR-FALLA', 'PR-PEND', 'PR-OK', 'PR-VACIA'])
        ->set('atencion', 'desconocida')
        ->assertSee(['PR-FALLA', 'PR-PEND', 'PR-OK', 'PR-VACIA']);
});

test('el filtro de atención se combina con los demás filtros y se limpia con ellos', function () {
    notificacionesPorAtencion();

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificaciones')
        ->set('buscar', 'PR-OK')
        ->set('atencion', 'fallas')
        ->assertDontSee('PR-FALLA')->assertDontSee('PR-OK')
        ->call('limpiarFiltros')
        ->assertSet('atencion', '')
        ->assertSet('buscar', '')
        ->assertSee(['PR-FALLA', 'PR-PEND', 'PR-OK', 'PR-VACIA']);
});

test('los chips de atención muestran su conteo y marcan el filtro activo', function () {
    notificacionesPorAtencion();

    $componente = Livewire::actingAs(usuarioConRol(1))->test('notificaciones');
    $html = $componente->html();

    expect(chipDeAtencion($html, 'todas'))->toContain('aria-pressed="true"')->toContain('Todas')->toContain('>4<')
        ->and(chipDeAtencion($html, 'fallas'))->toContain('aria-pressed="false"')->toContain('Con fallas')->toContain('>1<')
        ->and(chipDeAtencion($html, 'pendientes'))->toContain('aria-pressed="false"')->toContain('Pendientes')->toContain('>1<')
        ->and(chipDeAtencion($html, 'al-dia'))->toContain('aria-pressed="false"')->toContain('Al día')->toContain('>1<');

    $html = $componente->set('atencion', 'fallas')->html();

    expect(chipDeAtencion($html, 'fallas'))->toContain('aria-pressed="true"')
        ->and(chipDeAtencion($html, 'todas'))->toContain('aria-pressed="false"')->toContain('>4<');

    $html = $componente->set('atencion', '')->set('buscar', 'PR-PEND')->html();

    expect(chipDeAtencion($html, 'todas'))->toContain('>1<')
        ->and(chipDeAtencion($html, 'pendientes'))->toContain('>1<')
        ->and(chipDeAtencion($html, 'fallas'))->toContain('>0<');
});

test('cada fila se tiñe y muestra la atención según su peor entrega', function () {
    $notificaciones = notificacionesPorAtencion();

    $html = Livewire::actingAs(usuarioConRol(1))->test('notificaciones')->html();

    expect(filaDelListado($html, $notificaciones['fallas']->id))
        ->toContain('table-danger')->toContain('row-accent')->toContain('Con fallas')->toContain('mdi:close-circle-outline')
        ->not->toContain('table-warning')
        ->and(filaDelListado($html, $notificaciones['pendientes']->id))
        ->toContain('table-warning')->toContain('row-accent')->toContain('Pendiente')->toContain('mdi:clock-outline')
        ->not->toContain('table-danger')
        ->and(filaDelListado($html, $notificaciones['alDia']->id))
        ->toContain('Al día')->toContain('mdi:check-circle-outline')
        ->not->toContain('table-danger')->not->toContain('table-warning')->not->toContain('row-accent')
        ->and(filaDelListado($html, $notificaciones['sinDestino']->id))
        ->toContain('Sin destino')
        ->not->toContain('table-danger')->not->toContain('table-warning')->not->toContain('row-accent');
});

test('el administrador ve el detalle con el contenido, el evento y las entregas', function () {
    $notificacion = NotificacionFactory::new()->create([
        'transaccion_id' => 'PR-8001',
        'contenido' => ['transaction' => ['id' => 'PR-8001', 'dev_reference' => 'contenido-original']],
        'evento' => ['version' => 1, 'proveedor' => 'evento-normalizado'],
    ]);
    EntregaFactory::new()->for($notificacion)->fallida()->create(['destino' => 'polisoft', 'respuesta' => 'Error interno del destino']);

    $this->actingAs(usuarioConRol(1))
        ->get(route('notificaciones.show', $notificacion))
        ->assertOk()
        ->assertSeeLivewire('notificacion')
        ->assertSee('<title>Notificación PR-8001 | ' . config('app.name') . '</title>', false)
        ->assertSee('<link rel="modulepreload"', false)
        ->assertSee('&quot;scriptModule&quot;', false)
        ->assertSee('PR-8001')
        ->assertSee('contenido-original')
        ->assertSee('evento-normalizado')
        ->assertSee('Polisoft')
        ->assertSee('Fallida')
        ->assertSee('500')
        ->assertSee('Error interno del destino');
});

test('el detalle muestra el proveedor y los destinos con inicial mayúscula sin alterar el JSON', function () {
    $notificacion = NotificacionFactory::new()->create(['proveedor' => 'paymentez']);
    $entrega = EntregaFactory::new()->for($notificacion)->fallida()->create(['destino' => 'diplomados']);

    $this->actingAs(usuarioConRol(1))
        ->get(route('notificaciones.show', $notificacion))
        ->assertOk()
        ->assertSee('Paymentez')
        ->assertSee('Diplomados')
        ->assertSee('"proveedor": "paymentez"');

    expect($notificacion->fresh()->proveedor)->toBe('paymentez')
        ->and($entrega->fresh()->destino)->toBe('diplomados');
});

test('el detalle resume la atención según la peor entrega', function () {
    $notificaciones = notificacionesPorAtencion();
    $administrador = usuarioConRol(1);
    $componente = fn (Notificacion $notificacion) => Livewire::actingAs($administrador)
        ->test('notificacion', ['notificacion' => $notificacion]);

    $componente($notificaciones['fallas'])
        ->assertSeeHtml('tone-danger')
        ->assertSeeHtml('mdi:close-circle-outline')
        ->assertSeeInOrder(['Resumen del evento', 'Con fallas', '1 de 2 entregas falló: Diplomados. Revise la respuesta y reenvíe.']);

    $componente($notificaciones['pendientes'])
        ->assertSeeHtml('tone-warning')
        ->assertSeeInOrder(['Resumen del evento', 'Pendiente', '1 de 2 entregas sigue pendiente: Diplomados. El sistema reintenta automáticamente.'])
        ->assertDontSee('Con fallas');

    $componente($notificaciones['alDia'])
        ->assertSeeHtml('tone-success')
        ->assertSeeInOrder(['Resumen del evento', 'Al día', 'Todas las entregas confirmadas (1 de 1).']);

    $componente($notificaciones['sinDestino'])
        ->assertSeeHtml('tone-muted')
        ->assertSeeInOrder(['Resumen del evento', 'Sin destino', 'La referencia no tiene destino configurado; no hay entregas.'])
        ->assertDontSeeHtml('wire:click="confirmarReenvio(');
});

test('cada entrega muestra sus intentos sobre el máximo configurado y su botón de reenvío', function () {
    config(['pagos.entregas.intentos' => 7]);
    $entrega = EntregaFactory::new()->fallida()->create(['destino' => 'polisoft']);

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificacion', ['notificacion' => $entrega->notificacion])
        ->assertSee('5 de 7')
        ->assertSeeHtml('edge-danger')
        ->assertSeeHtml('btn-outline-warning')
        ->assertSeeHtml('wire:click="confirmarReenvio(' . $entrega->id . ')"')
        ->assertDontSeeHtml('wire:confirm');
});

test('reenviar pide confirmación con un evento para el script del componente sin modificar la entrega', function () {
    $entrega = EntregaFactory::new()->fallida()->create(['destino' => 'diplomados']);

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificacion', ['notificacion' => $entrega->notificacion])
        ->call('confirmarReenvio', $entrega->id)
        ->assertDispatched('confirmarReenvio', entrega: $entrega->id, texto: '¿Reenviar el evento a Diplomados? La entrega volverá a Pendiente con cero intentos.')
        ->assertNotDispatched('reenvioProgramado')
        ->assertNotDispatched('errorTransaction');

    Queue::assertNothingPushed();
    $actual = $entrega->fresh();
    expect($actual->estado)->toBe('Fallida')->and($actual->intentos)->toBe(5);
});

test('el script del componente muestra con SweetAlert la confirmación, el éxito y los errores', function () {
    $script = file_get_contents(resource_path('views/⚡notificacion/notificacion.js'));

    expect($script)
        ->toContain("\$wire.on('confirmarReenvio'")
        ->toContain('$wire.reenviar(entrega)')
        ->toContain("\$wire.on('reenvioProgramado'")
        ->toContain("\$wire.on('errorTransaction'")
        ->toContain("\$wire.on('errorAuth'")
        ->toContain('sweetalert2-message');
});

test('el panel JSON muestra pestañas accesibles para lo recibido y lo reenviado con botón de copiar', function () {
    $notificacion = NotificacionFactory::new()->create([
        'contenido' => ['transaction' => ['dev_reference' => 'contenido-original']],
        'evento' => ['version' => 1, 'proveedor' => 'evento-normalizado'],
    ]);

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificacion', ['notificacion' => $notificacion])
        ->assertSeeHtml('role="tablist"')
        ->assertSeeHtml('id="tab-recibido"')
        ->assertSeeHtml('id="tab-reenviado"')
        ->assertSeeHtml('aria-controls="panel-recibido"')
        ->assertSeeHtml('aria-controls="panel-reenviado"')
        ->assertSeeHtml('role="tabpanel"')
        ->assertSeeHtml('navigator.clipboard')
        ->assertSeeInOrder(['Recibido', 'Reenviado', 'Copiar', 'contenido-original', 'Copiar', 'evento-normalizado'])
        ->assertSee('Copiado');
});

test('el reenvío manual deja la entrega pendiente, reinicia los intentos y programa el envío', function () {
    $entrega = EntregaFactory::new()->fallida()->create();

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificacion', ['notificacion' => $entrega->notificacion])
        ->call('reenviar', $entrega->id)
        ->assertNotDispatched('errorAuth')
        ->assertNotDispatched('sweetalert2-message')
        ->assertDispatched('reenvioProgramado', titulo: 'Reenvío a Diplomados programado.');

    Queue::assertPushed(EnviarEntrega::class, 1);
    Queue::assertPushed(EnviarEntrega::class, fn (EnviarEntrega $job) => $job->entrega->is($entrega) && $job->ronda === 1);
    $actual = $entrega->fresh();
    expect($actual->estado)->toBe('Pendiente')
        ->and($actual->ronda)->toBe(1)
        ->and($actual->intentos)->toBe(0)
        ->and($actual->entregada_en)->toBeNull()
        ->and($actual->codigo_respuesta)->toBe(500);
});

test('no reenvía una entrega que pertenece a otra notificación', function () {
    $entrega = EntregaFactory::new()->fallida()->create();
    $otra = NotificacionFactory::new()->create();

    Livewire::actingAs(usuarioConRol(1))
        ->test('notificacion', ['notificacion' => $otra])
        ->call('confirmarReenvio', $entrega->id)
        ->assertDispatched('errorTransaction', title: 'La entrega no pertenece a esta notificación.')
        ->assertNotDispatched('confirmarReenvio')
        ->call('reenviar', $entrega->id)
        ->assertDispatched('errorTransaction', title: 'La entrega no pertenece a esta notificación.')
        ->assertNotDispatched('reenvioProgramado');

    Queue::assertNothingPushed();
    expect($entrega->fresh()->estado)->toBe('Fallida');
});
