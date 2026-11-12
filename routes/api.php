<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClienteAuthController;
use App\Http\Controllers\Api\ClienteOrdenController;
use App\Http\Controllers\Api\NotificacionApiController;
use App\Http\Controllers\Api\OrdenController;
use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Route;

// API de la app móvil (prefijo /api). Autenticación con token de portador propio.
// Consulta pública del cliente (app móvil del cliente): solo el código de seguimiento, sin cuenta.
Route::get('/seguimiento/{token}', SeguimientoController::class)->middleware('throttle:30,1');

// App móvil del cliente: cuenta propia (registro con el código de una de sus órdenes) y sus reparaciones.
Route::prefix('cliente')->group(function () {
    Route::post('/registro', [ClienteAuthController::class, 'registro'])->middleware('throttle:5,1');
    Route::post('/login', [ClienteAuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['api.cliente', 'throttle:120,1'])->group(function () {
        Route::post('/logout', [ClienteAuthController::class, 'logout']);
        Route::get('/me', [ClienteAuthController::class, 'me']);
        Route::get('/ordenes', [ClienteOrdenController::class, 'index']);
        Route::get('/ordenes/{id}', [ClienteOrdenController::class, 'show'])->whereNumber('id');
        Route::get('/notificaciones', [NotificacionApiController::class, 'index']);
        Route::get('/notificaciones/contador', [NotificacionApiController::class, 'contador']);
        Route::post('/notificaciones/leidas', [NotificacionApiController::class, 'leerTodas']);
        Route::post('/notificaciones/{id}/leida', [NotificacionApiController::class, 'leer'])->whereNumber('id');
        Route::post('/dispositivos', [NotificacionApiController::class, 'registrarDispositivo']);
        Route::post('/dispositivos/baja', [NotificacionApiController::class, 'quitarDispositivo']);
    });
});

// API del personal del taller (técnicos y encargados).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['api.token', 'throttle:120,1'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/ordenes', [OrdenController::class, 'index']);
    Route::get('/notificaciones', [NotificacionApiController::class, 'index']);
    Route::get('/notificaciones/contador', [NotificacionApiController::class, 'contador']);
    Route::post('/notificaciones/leidas', [NotificacionApiController::class, 'leerTodas']);
    Route::post('/notificaciones/{id}/leida', [NotificacionApiController::class, 'leer'])->whereNumber('id');
    Route::post('/dispositivos', [NotificacionApiController::class, 'registrarDispositivo']);
    Route::post('/dispositivos/baja', [NotificacionApiController::class, 'quitarDispositivo']);

    Route::get('/ordenes/{id}', [OrdenController::class, 'show'])->whereNumber('id');

    Route::post('/ordenes/{id}/estado', [OrdenController::class, 'cambiarEstado'])
        ->whereNumber('id')->middleware('permiso:ordenes.cambiar_estado');

    Route::middleware('permiso:mesa.operar')->group(function () {
        Route::post('/ordenes/{id}/notas', [OrdenController::class, 'agregarNota'])->whereNumber('id');
        Route::post('/ordenes/{id}/sesion/iniciar', [OrdenController::class, 'iniciarSesion'])->whereNumber('id');
        Route::post('/sesion/finalizar', [OrdenController::class, 'finalizarSesion']);
    });
});
