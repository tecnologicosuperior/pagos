<?php

use App\Http\Controllers\SessionController;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('el seeder base crea un único rol, Administrador, y su usuario es administrador', function () {
    $this->seed(DatabaseSeeder::class);

    $roles = [];
    foreach (Role::query()->orderBy('id')->get() as $role) {
        $roles[$role->id] = $role->role;
    }

    expect($roles)->toBe([1 => 'Administrador'])
        ->and(User::query()->count())->toBe(1)
        ->and(User::query()->first()->role_id)->toBe(1)
        ->and(User::query()->first()->isAdministrador())->toBeTrue()
        ->and(Schema::hasColumn('users', 'roles_permitidos'))->toBeFalse();
});

test('tras el seeder no puede existir un usuario con los roles eliminados', function (int $rol) {
    $this->seed(DatabaseSeeder::class);

    expect(fn () => User::create([
        'nombre' => "Rol eliminado {$rol}",
        'email' => "eliminado{$rol}@correo.test",
        'documento' => "400{$rol}",
        'password' => 'password',
        'role_id' => $rol,
    ]))->toThrow(QueryException::class);

    expect(User::query()->where('role_id', $rol)->count())->toBe(0)
        ->and(User::query()->count())->toBe(1);
})->with([2, 3]);

test('la factoría de usuarios crea administradores', function () {
    $this->seed(DatabaseSeeder::class);

    $usuario = User::factory()->create();

    expect($usuario->fresh()->role_id)->toBe(1)
        ->and($usuario->fresh()->isAdministrador())->toBeTrue();
});

test('la ruta para cambiar de rol ya no existe', function () {
    $this->seed(DatabaseSeeder::class);
    $administrador = User::query()->first();

    expect(Route::has('cambiarRole'))->toBeFalse();

    $this->actingAs($administrador)->get('/cambiarRole/1')->assertNotFound();

    expect($administrador->fresh()->role_id)->toBe(1);
});

test('las directivas Blade de los roles eliminados ya no existen', function (string $directiva) {
    expect(Blade::render("@{$directiva} visible @end{$directiva}"))->toContain("@{$directiva}");
})->with(['estudiante', 'colaborador', 'administrador']);

test('el modelo de usuario ya no expone los métodos de los roles eliminados', function (string $metodo) {
    expect(method_exists(User::class, $metodo))->toBeFalse();
})->with(['isEstudiante', 'isColaborador', 'rolesPermitidos']);

test('el administrador se reconoce aunque el driver devuelva role_id como texto', function () {
    $usuario = (new User)->setRawAttributes(['role_id' => '1']);

    expect($usuario->isAdministrador())->toBeTrue()
        ->and($usuario->role_id)->toBe(1);
});

test('el antiguo id 2 del administrador ya no da acceso', function () {
    $usuario = (new User)->setRawAttributes(['role_id' => 2]);

    expect($usuario->isAdministrador())->toBeFalse()
        ->and(SessionController::defaultRoute(2))->toBe('login')
        ->and(SessionController::defaultRoute(1))->toBe('notificaciones.index');
});
