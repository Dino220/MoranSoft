<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrdenController;
use Illuminate\Support\Facades\Route;

// API de la app móvil (prefijo /api). Autenticación con token de portador propio.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['api.token', 'throttle:120,1'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/ordenes', [OrdenController::class, 'index']);
    Route::get('/ordenes/{id}', [OrdenController::class, 'show'])->whereNumber('id');

    Route::post('/ordenes/{id}/estado', [OrdenController::class, 'cambiarEstado'])
        ->whereNumber('id')->middleware('permiso:ordenes.cambiar_estado');

    Route::middleware('permiso:mesa.operar')->group(function () {
        Route::post('/ordenes/{id}/notas', [OrdenController::class, 'agregarNota'])->whereNumber('id');
        Route::post('/ordenes/{id}/sesion/iniciar', [OrdenController::class, 'iniciarSesion'])->whereNumber('id');
        Route::post('/sesion/finalizar', [OrdenController::class, 'finalizarSesion']);
    });
});
