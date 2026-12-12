<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestReference
{
    /**
     * Asigna un código de referencia único a la petición (ej. A1B2-C3D4).
     * Se agrega al Context, por lo que se incluye automáticamente en cada log
     * y se muestra en las páginas de error para facilitar el soporte.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $code = Str::upper(Str::substr((string) Str::ulid(), -8));

        Context::add('reference', Str::substr($code, 0, 4).'-'.Str::substr($code, 4));

        return $next($request);
    }
}