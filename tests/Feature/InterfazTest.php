<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

test('el inicio de sesión muestra el formulario con los componentes x-form', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Iniciar sesión')
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="remember"', false)
        ->assertSee('icon="mdi:email-outline"', false)
        ->assertSee('class="login-ilustracion"', false)
        ->assertSee('style="fill: var(--bs-primary)"', false)
        ->assertDontSee('stars');
});

test('un inicio de sesión fallido muestra el error y conserva el correo', function () {
    $this->from(route('login'))
        ->post(route('login'), ['email' => 'nadie@correo.test', 'password' => 'incorrecta'])
        ->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertSee('Datos Incorrectos. Intente de nuevo.')
        ->assertSee('value="nadie@correo.test"', false);
});

test('el layout muestra la barra superior solo con sesión iniciada', function () {
    $this->seed(RoleSeeder::class);
    $administrador = User::create([
        'nombre' => 'Ana Administradora',
        'email' => 'ana@correo.test',
        'documento' => '2001',
        'password' => 'password',
        'role_id' => 2,
        'roles_permitidos' => [2],
    ]);

    $this->actingAs($administrador)->get(route('notificaciones.index'))
        ->assertOk()
        ->assertSee('class="topbar"', false)
        ->assertSee('Ana Administradora')
        ->assertSee('data-theme-toggle', false)
        ->assertSee('action="' . route('logout') . '"', false);

    Auth::logout();

    $this->get(route('login'))->assertDontSee('class="topbar"', false);
});

test('los componentes x-form marcan el campo inválido y muestran el error de la propiedad en camelCase', function () {
    $errores = (new ViewErrorBag)->put('default', new MessageBag(['fechaInicio' => ['La fecha es obligatoria.']]));
    view()->share('errors', $errores);

    $html = Blade::render(<<<'BLADE'
        <x-form.input label="Fecha de inicio" field="fecha-inicio" icon="mdi:calendar" />
        <x-form.select label="Estado" field="estado" placeholder="Todos"><option value="A">A</option></x-form.select>
        <x-form.textarea label="Nota" field="nota" />
        <x-form.check field="acepta">Acepto</x-form.check>
        BLADE);

    expect($html)
        ->toContain('id="fecha-inicio"')
        ->toContain('<iconify-icon icon="mdi:calendar">')
        ->toMatch('/<input[^>]*class="form-control is-invalid"/')
        ->toContain('La fecha es obligatoria.')
        ->toContain('class="form-select"')
        ->toContain('<option value="">Todos</option>')
        ->toContain('<textarea name="nota"')
        ->toContain('class="form-check-input"');
});
