<?php

use App\Jobs\EnviarEntrega;
use App\Models\Notificacion;
use App\Models\User;
use Database\Factories\EntregaFactory;
use Database\Factories\NotificacionFactory;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
});

/**
 * Crea un usuario activo con el rol indicado (1 usuario, 2 administrador, 3 colaborador).
 */
function usuarioConRol(int $rol): User
{
    return User::create([
        'nombre' => "Usuario rol {$rol}",
        'email' => "rol{$rol}@correo.test",
        'documento' => "100{$rol}",
        'password' => 'password',
        'role_id' => $rol,
        'roles_permitidos' => [$rol],
    ]);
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

test('un usuario sin rol administrador no accede al listado ni al detalle', function (int $rol) {
    $notificacion = NotificacionFactory::new()->create();
    $usuario = usuarioConRol($rol);

    $this->actingAs($usuario)->get(route('notificaciones.index'))->assertRedirect(route('inicio'));
    $this->actingAs($usuario)->get(route('notificaciones.show', $notificacion))->assertRedirect(route('inicio'));
})->with([1, 3]);

test('un usuario sin rol administrador o un invitado no puede reenviar una entrega', function (?int $rol) {
    $entrega = EntregaFactory::new()->fallida()->create();
    $componente = $rol === null ? Livewire::test('admin::notificacion', ['notificacion' => $entrega->notificacion])
        : Livewire::actingAs(usuarioConRol($rol))->test('admin::notificacion', ['notificacion' => $entrega->notificacion]);

    $componente->call('reenviar', $entrega->id)->assertDispatched('errorAuth');

    Queue::assertNothingPushed();
    $actual = $entrega->fresh();
    expect($actual->estado)->toBe('Fallida')->and($actual->intentos)->toBe(5);
})->with([null, 1, 3]);

test('el administrador ve las notificaciones con el estado de sus entregas', function () {
    $notificacion = NotificacionFactory::new()->create(['transaccion_id' => 'PR-7001', 'referencia' => '1-Inscripcion-7']);
    EntregaFactory::new()->for($notificacion)->create(['destino' => 'diplomados', 'estado' => 'Entregada']);

    $this->actingAs(usuarioConRol(2))
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertSeeLivewire('admin::notificaciones')
        ->assertSee('PR-7001')
        ->assertSee('1-Inscripcion-7')
        ->assertSee('diplomados')
        ->assertSee('Entregada');
});

test('el administrador filtra por estado, referencia, transacción y fecha', function () {
    NotificacionFactory::new()->create(['transaccion_id' => 'PR-AAA', 'referencia' => '1-Ref-Alfa', 'estado' => 'Aprobado', 'created_at' => '2026-01-10 10:00:00']);
    NotificacionFactory::new()->create(['transaccion_id' => 'PR-BBB', 'referencia' => '9-Ref-Beta', 'estado' => 'Rechazado', 'created_at' => '2026-02-20 10:00:00']);

    Livewire::actingAs(usuarioConRol(2))
        ->test('admin::notificaciones')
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

    Livewire::actingAs(usuarioConRol(2))
        ->test('admin::notificaciones')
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

    Livewire::actingAs(usuarioConRol(2))
        ->test('admin::notificaciones')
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

    $componente = Livewire::actingAs(usuarioConRol(2))->test('admin::notificaciones');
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

    $html = Livewire::actingAs(usuarioConRol(2))->test('admin::notificaciones')->html();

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

    $this->actingAs(usuarioConRol(2))
        ->get(route('notificaciones.show', $notificacion))
        ->assertOk()
        ->assertSeeLivewire('admin::notificacion')
        ->assertSee('PR-8001')
        ->assertSee('contenido-original')
        ->assertSee('evento-normalizado')
        ->assertSee('polisoft')
        ->assertSee('Fallida')
        ->assertSee('500')
        ->assertSee('Error interno del destino');
});

test('el reenvío manual deja la entrega pendiente, reinicia los intentos y programa el envío', function () {
    $entrega = EntregaFactory::new()->fallida()->create();

    Livewire::actingAs(usuarioConRol(2))
        ->test('admin::notificacion', ['notificacion' => $entrega->notificacion])
        ->call('reenviar', $entrega->id)
        ->assertNotDispatched('errorAuth');

    Queue::assertPushed(EnviarEntrega::class, 1);
    Queue::assertPushed(EnviarEntrega::class, fn (EnviarEntrega $job) => $job->entrega->is($entrega));
    $actual = $entrega->fresh();
    expect($actual->estado)->toBe('Pendiente')
        ->and($actual->intentos)->toBe(0)
        ->and($actual->entregada_en)->toBeNull()
        ->and($actual->codigo_respuesta)->toBe(500);
});

test('no reenvía una entrega que pertenece a otra notificación', function () {
    $entrega = EntregaFactory::new()->fallida()->create();
    $otra = NotificacionFactory::new()->create();

    Livewire::actingAs(usuarioConRol(2))
        ->test('admin::notificacion', ['notificacion' => $otra])
        ->call('reenviar', $entrega->id);

    Queue::assertNothingPushed();
    expect($entrega->fresh()->estado)->toBe('Fallida');
});
