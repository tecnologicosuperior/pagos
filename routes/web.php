<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'index'])->name('login');
Route::post('/', [SessionController::class, 'store']);

// Webhooks de proveedores de pago
Route::post('/webhooks/paymentez', [WebhookController::class, 'paymentez'])->middleware('ip.proveedor:paymentez')->name('webhooks.paymentez');

// Formulario público de pagos de conceptos abiertos y páginas de retorno de Paymentez
Route::livewire('/pagar', 'pagos::generar-enlace-pago')->name('pagos.formulario');
Route::view('/pagar/exito', 'pagos.exito')->name('pagos.exito');
Route::view('/pagar/fallo', 'pagos.fallo')->name('pagos.fallo');
Route::view('/pagar/pendiente', 'pagos.pendiente')->name('pagos.pendiente');
Route::view('/pagar/revision', 'pagos.revision')->name('pagos.revision');

Route::middleware('auth')->group(function () {

    // Cierre de Sesión
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');

    // Administrador
    Route::middleware('role:1')->group(function () {
        // Panel de notificaciones de pago (vista principal)
        Route::livewire('/notificaciones', 'notificaciones')->name('notificaciones.index');
        Route::livewire('/notificaciones/{notificacion}', 'notificacion')->name('notificaciones.show');

        // Guía de estilos
        Route::view('/guia-estilos', 'admin.guia-estilos')->name('guia-estilos');
    });
});
