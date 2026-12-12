<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    /**
     * Revisa si se encuentra una sección activa, en tal caso, redirige a su vista predeterminada según el rol,
     * de lo contrario, carga la página de inicio de sesión.
     */
    public function index()
    {
        if (Auth::check()) {
            return redirect()->route($this->defaultRoute(Auth::user()?->role_id));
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

        return redirect()->route($this->defaultRoute(Auth::user()?->role_id))
            ->with('success', '¡Bienvenid' . (request()->user()->sexo == 'Femenino' ? 'a ' : 'o ') . request()->user()->nombre . '!');
    }

    /**
     * Cierra la sesión activa e invalida los tokens CSRF y de sesión.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Proporciona la ruta predeterminada según el rol del usuario.
     */
    public static function defaultRoute(int $rol)
    {
        switch ($rol) {
            case 1: // Estudiante
                $route = 'inicio';
                break;
            case 2: // Admin
                $route = 'dashboard';
                break;
            case 3: // Colaborador
                $route = 'inicio';
                break;
            default:
                abort(403);
                break;
        }

        return $route;
    }

    /**
     * Cambia el rol del usuario autenticado entre los roles que este tiene disponibles dentro del array roles_permitidos.
     */
    public function cambiarRole(int $role)
    {
        $user = Auth::user();

        if (!in_array($role, $user->roles_permitidos)) {
            abort(403);
        }

        $user->update([
            'role_id' => $role,
        ]);

        return redirect()->back()->with('cambioRole', $user->role->role);
    }
}