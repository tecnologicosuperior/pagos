<?php

use App\Http\Controllers\SessionController;
use App\Http\Middleware\AssignRequestReference;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\VerificarIpProveedor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestReference::class);

        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'ip.proveedor' => VerificarIpProveedor::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        )->render(function (HttpException $e, $request) {

            if ($e->getStatusCode() === 403 && Auth::check()) {
                $request->session()->reflash('cambioRole');

                return redirect()->route(
                    SessionController::defaultRoute(Auth::user()->role_id)
                )->with('403', $e->getMessage() ?? 'No tienes permisos para acceder a la página anterior.');
            }

        });
    })->create();