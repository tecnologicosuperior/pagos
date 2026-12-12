<?php

use App\Http\Controllers\SampleController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'index'])->name('login');
Route::post('/', [SessionController::class, 'store']);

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
    });
});