<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    /**
     * Mensaje para los usuarios cuyo rol no tiene acceso al software (solo ingresa el administrador).
     */
    public const SIN_ACCESO = 'Su usuario no tiene acceso a este software.';

    /**
     * Revisa si se encuentra una sección activa, en tal caso, redirige a su vista predeterminada según el rol,
     * de lo contrario, carga la página de inicio de sesión. Una sesión sin rol administrador se cierra.
     */
    public function index(Request $request)
    {
        if (Auth::check()) {
            if (!Auth::user()->isAdministrador()) {
                return self::rechazarSinAcceso($request);
            }

            return redirect()->route($this->defaultRoute(Auth::user()->role_id));
        }

        return view('login');
    }

    /**
     * Almacena la sesión del usuario autenticado.
     */
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt([
            'email' => trim($credentials['email']),
            'password' => trim($credentials['password']),
            fn ($query) => $query->where('estado', 'Activo')], $request->remember)) {
            throw ValidationException::withMessages([
                'status' => 'Datos Incorrectos. Intente de nuevo.',
            ]);
        }

        if (!Auth::user()->isAdministrador()) {
            self::cerrarSesion($request);

            throw ValidationException::withMessages([
                'status' => self::SIN_ACCESO,
            ]);
        }

        return redirect()->route($this->defaultRoute(Auth::user()?->role_id))
            ->with('success', '¡Bienvenid' . (request()->user()->sexo == 'Femenino' ? 'a ' : 'o ') . request()->user()->nombre . '!');
    }

    /**
     * Cierra la sesión activa e invalida los tokens CSRF y de sesión.
     */
    public function logout(Request $request): RedirectResponse
    {
        self::cerrarSesion($request);

        return redirect()->route('login');
    }

    /**
     * Cierra la sesión de un usuario sin rol administrador y lo lleva al inicio de sesión con el motivo.
     */
    public static function rechazarSinAcceso(Request $request): RedirectResponse
    {
        self::cerrarSesion($request);

        return redirect()->route('login')->withErrors(['status' => self::SIN_ACCESO]);
    }

    /**
     * Cierra la sesión activa e invalida los tokens CSRF y de sesión.
     */
    private static function cerrarSesion(Request $request): void
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }

    /**
     * Proporciona la ruta predeterminada según el rol del usuario. Solo el administrador (rol 2) tiene
     * acceso al software; para cualquier otro rol devuelve el inicio de sesión, que cierra esa sesión.
     */
    public static function defaultRoute(int $rol): string
    {
        return match ($rol) {
            2 => 'notificaciones.index', // Administrador
            default => 'login',
        };
    }

    /**
     * Cambia el rol del usuario autenticado entre los roles que este tiene disponibles dentro del array roles_permitidos.
     * Solo admite roles con acceso al software (administrador) y lleva a la vista principal del nuevo rol.
     */
    public function cambiarRole(int $role)
    {
        $user = Auth::user();

        if (!in_array($role, $user->roles_permitidos) || $role !== 2) {
            abort(403, 'Ese rol no tiene acceso a este software.');
        }

        $user->update([
            'role_id' => $role,
        ]);

        return redirect()->route(self::defaultRoute($role))->with('cambioRole', $user->role->role);
    }
}