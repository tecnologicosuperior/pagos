<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Verifica la sesión activa y el rol actual del usuario.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (Auth::check() && (in_array(Auth::user()?->role_id, $roles) || Auth::user()?->isAdministrador())) {
            return $next($request);
        }

        abort(403, 'No cuentas con permisos para acceder a la página anterior.');
    }
}