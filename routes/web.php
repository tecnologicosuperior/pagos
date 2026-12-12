<?php

use App\Http\Controllers\PanelController;
use App\Http\Controllers\SampleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'index'])->name('login');
Route::post('/', [SessionController::class, 'store']);

// Webhooks de proveedores de pago
Route::post('/webhooks/paymentez', [WebhookController::class, 'paymentez'])->middleware('ip.proveedor:paymentez')->name('webhooks.paymentez');

Route::middleware('auth')->group(function () {

    // Cambio de Rol
    Route::get('/cambiarRole/{rol}', [SessionController::class, 'cambiarRole'])->name('cambiarRole');

    // Cierre de Sesión
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');

    // Vista Default
    Route::get('/inicio', [SampleController::class, 'inicio'])->name('inicio');

    // Dashboard
    Route::middleware('role:2')->group(function () {
        Route::get('/dashboard', [SampleController::class, 'dashboard'])->name('dashboard');

        // Panel de notificaciones de pago
        Route::get('/notificaciones', [PanelController::class, 'notificaciones'])->name('notificaciones.index');
        Route::get('/notificaciones/{notificacion}', [PanelController::class, 'notificacion'])->name('notificaciones.show');
    });
});