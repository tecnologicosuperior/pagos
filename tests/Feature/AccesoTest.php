<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

/**
 * Crea un usuario activo con el rol indicado y los roles permitidos dados.
 *
 * @param  array<int, int>|null  $rolesPermitidos
 */
function usuarioDeAcceso(int $rol, ?array $rolesPermitidos = null): User
{
    return User::create([
        'nombre' => "Acceso rol {$rol}",
        'email' => "acceso{$rol}@correo.test",
        'documento' => "300{$rol}",
        'password' => 'password',
        'role_id' => $rol,
        'roles_permitidos' => $rolesPermitidos ?? [$rol],
    ]);
}

test('el administrador ingresa y llega al listado de notificaciones', function () {
    $administrador = usuarioDeAcceso(2);

    $this->post(route('login'), ['email' => $administrador->email, 'password' => 'password'])
        ->assertRedirect(route('notificaciones.index'))
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($administrador);
});

test('un administrador con sesión iniciada que abre el inicio de sesión va al listado de notificaciones', function () {
    $this->actingAs(usuarioDeAcceso(2))
        ->get(route('login'))
        ->assertRedirect(route('notificaciones.index'));
});

test('los roles distintos de administrador no pueden ingresar', function (int $rol) {
    $usuario = usuarioDeAcceso($rol);

    $this->from(route('login'))
        ->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])
        ->assertRedirect(route('login'));

    // El mensaje se comprueba en la página siguiente: assertSessionHasErrors reinicia la sesión de prueba
    // y vacía la bolsa de errores antes de la segunda petición.
    $this->assertGuest();
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Su usuario no tiene acceso a este software.')
        ->assertSee('value="' . $usuario->email . '"', false);
})->with([1, 3]);

test('una sesión iniciada sin rol administrador se cierra al abrir el inicio de sesión', function (int $rol) {
    $this->actingAs(usuarioDeAcceso($rol))
        ->get(route('login'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertSee('Su usuario no tiene acceso a este software.');
})->with([1, 3]);

test('el administrador abre la guía de estilos', function () {
    $this->actingAs(usuarioDeAcceso(2))
        ->get(route('guia-estilos'))
        ->assertOk()
        ->assertSee('<title>Guía de estilos | ' . config('app.name') . '</title>', false)
        ->assertSeeLivewire('admin::guia-estilos')
        ->assertSee('href="' . route('notificaciones.index') . '"', false);

    expect(route('guia-estilos', absolute: false))->toBe('/guia-estilos');
});

test('una sesión sin rol administrador no abre la guía de estilos', function () {
    $this->actingAs(usuarioDeAcceso(1))
        ->get(route('guia-estilos'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('las rutas de inicio y dashboard ya no existen', function () {
    expect(Route::has('inicio'))->toBeFalse()
        ->and(Route::has('dashboard'))->toBeFalse();

    $this->actingAs(usuarioDeAcceso(2));
    $this->get('/inicio')->assertNotFound();
    $this->get('/dashboard')->assertNotFound();
});

test('el logo de la barra superior lleva al listado de notificaciones', function () {
    $this->actingAs(usuarioDeAcceso(2))
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertSee('<a href="' . route('notificaciones.index') . '" class="topbar-logo"', false);
});

test('el administrador cambia a un rol permitido de administrador y llega a su vista principal', function () {
    $administrador = usuarioDeAcceso(2, [2, 1]);

    $this->actingAs($administrador)
        ->get(route('cambiarRole', 2))
        ->assertRedirect(route('notificaciones.index'))
        ->assertSessionHas('cambioRole', 'Administrador');

    expect($administrador->fresh()->role_id)->toBe(2);
});

test('el administrador no puede cambiar a un rol sin acceso al software', function () {
    $administrador = usuarioDeAcceso(2, [2, 1]);

    $this->actingAs($administrador)
        ->get(route('cambiarRole', 1))
        ->assertRedirect(route('notificaciones.index'))
        ->assertSessionHas('403');

    expect($administrador->fresh()->role_id)->toBe(2);
    $this->assertAuthenticatedAs($administrador);
});

test('el administrador no puede cambiar a un rol que no tiene permitido', function () {
    $administrador = usuarioDeAcceso(2);

    $this->actingAs($administrador)
        ->get(route('cambiarRole', 3))
        ->assertRedirect(route('notificaciones.index'));

    expect($administrador->fresh()->role_id)->toBe(2);
});
