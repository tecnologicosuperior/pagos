<?php

namespace App\Http\Middleware;

use App\Http\Controllers\SessionController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Verifica la sesión activa y que el rol del usuario sea uno de los indicados (role:1, Administrador,
     * el único rol del software). Una sesión con otro rol se cierra y vuelve al inicio de sesión con el
     * motivo, en lugar de redirigirla a una vista que tampoco podría abrir.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (Auth::check() && in_array((string) Auth::user()->role_id, $roles, true)) {
            return $next($request);
        }

        if (Auth::check()) {
            return SessionController::rechazarSinAcceso($request);
        }

        abort(403, 'No cuentas con permisos para acceder a la página anterior.');
    }
}