<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use SweetAlert2\Laravel\Swal;

class SessionController extends Controller
{
    /**
     * Mensaje para los usuarios cuyo rol no tiene acceso al software. Administrador (1) es el único rol del
     * seeder; el rechazo se conserva por si una fila de usuarios conserva o recibe otro rol.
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

        Swal::toastSuccess([
            'titleText' => '¡Bienvenid' . (request()->user()->sexo == 'Femenino' ? 'a ' : 'o ') . request()->user()->nombre . '!',
            'position' => 'top-end',
            'showConfirmButton' => false,
            'timer' => 4000,
            'timerProgressBar' => true,
        ]);

        return redirect()->route($this->defaultRoute(Auth::user()?->role_id));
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
     * Proporciona la ruta predeterminada según el rol del usuario: el listado de notificaciones para el
     * administrador (rol 1) y, para cualquier otro rol, el inicio de sesión, que cierra esa sesión.
     */
    public static function defaultRoute(int $rol): string
    {
        return $rol === 1 ? 'notificaciones.index' : 'login';
    }
}