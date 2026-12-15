<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use SweetAlert2\Laravel\Swal;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

/**
 * Crea un usuario activo con el rol indicado.
 */
function usuarioDeAcceso(int $rol): User
{
    return User::create([
        'nombre' => "Acceso rol {$rol}",
        'email' => "acceso{$rol}@correo.test",
        'documento' => "300{$rol}",
        'password' => 'password',
        'role_id' => $rol,
    ]);
}

/**
 * Crea un usuario con un rol distinto de Administrador. Ese rol no existe en el seeder: simula una fila
 * heredada o un rol agregado a mano, para comprobar que el acceso se rechaza de forma defensiva.
 */
function usuarioSinAcceso(): User
{
    Role::forceCreate(['id' => 9, 'role' => 'Sin acceso', 'icon' => 'mdi:account-off']);

    return usuarioDeAcceso(9);
}

test('el administrador ingresa y llega al listado de notificaciones', function () {
    $administrador = usuarioDeAcceso(1);

    $this->post(route('login'), ['email' => $administrador->email, 'password' => 'password'])
        ->assertRedirect(route('notificaciones.index'))
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($administrador);
});

test('al ingresar se muestra la bienvenida en un toast de SweetAlert en el listado', function () {
    $administrador = usuarioDeAcceso(1);

    $this->post(route('login'), ['email' => $administrador->email, 'password' => 'password'])
        ->assertRedirect(route('notificaciones.index'))
        ->assertSessionMissing('success')
        ->assertSessionHas(Swal::SESSION_KEY, [
            'titleText' => "¡Bienvenido {$administrador->nombre}!",
            'position' => 'top-end',
            'showConfirmButton' => false,
            'timer' => 4000,
            'timerProgressBar' => true,
            'toast' => true,
            'icon' => 'success',
        ]);

    $this->get(route('notificaciones.index'))->assertOk()->assertSee('Swal.fire({"titleText":', false);
    $this->get(route('notificaciones.index'))->assertOk()->assertDontSee('Swal.fire({"titleText":', false);
});

test('un administrador con sesión iniciada que abre el inicio de sesión va al listado de notificaciones', function () {
    $this->actingAs(usuarioDeAcceso(1))
        ->get(route('login'))
        ->assertRedirect(route('notificaciones.index'));
});

test('un usuario con un rol distinto de administrador no puede ingresar', function () {
    $usuario = usuarioSinAcceso();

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
});

test('una sesión iniciada sin rol administrador se cierra al abrir el inicio de sesión', function () {
    $this->actingAs(usuarioSinAcceso())
        ->get(route('login'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertSee('Su usuario no tiene acceso a este software.');
});

test('el administrador abre la guía de estilos', function () {
    $this->actingAs(usuarioDeAcceso(1))
        ->get(route('guia-estilos'))
        ->assertOk()
        ->assertSee('<title>Guía de estilos | ' . config('app.name') . '</title>', false)
        ->assertSeeLivewire('admin::guia-estilos')
        ->assertSee('href="' . route('notificaciones.index') . '"', false)
        ->assertDontSee('Cambiar Rol');

    expect(route('guia-estilos', absolute: false))->toBe('/guia-estilos');
});

test('una sesión sin rol administrador no abre la guía de estilos', function () {
    $this->actingAs(usuarioSinAcceso())
        ->get(route('guia-estilos'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('las rutas de inicio y dashboard ya no existen', function () {
    expect(Route::has('inicio'))->toBeFalse()
        ->and(Route::has('dashboard'))->toBeFalse();

    $this->actingAs(usuarioDeAcceso(1));
    $this->get('/inicio')->assertNotFound();
    $this->get('/dashboard')->assertNotFound();
});

test('el logo de la barra superior lleva al listado de notificaciones', function () {
    $this->actingAs(usuarioDeAcceso(1))
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertSee('<a href="' . route('notificaciones.index') . '" class="topbar-logo"', false);
});
