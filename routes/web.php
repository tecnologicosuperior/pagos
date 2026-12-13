<?php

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

    // Administrador
    Route::middleware('role:2')->group(function () {
        // Panel de notificaciones de pago (vista principal)
        Route::livewire('/notificaciones', 'notificaciones')->name('notificaciones.index');
        Route::livewire('/notificaciones/{notificacion}', 'notificacion')->name('notificaciones.show');

        // Guía de estilos
        Route::view('/guia-estilos', 'admin.guia-estilos')->name('guia-estilos');
    });
});
