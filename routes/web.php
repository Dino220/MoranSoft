<?php

use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\SeguimientoWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Consulta pública del estado de una orden con el código que recibe el cliente (para la app móvil y la web).
Route::get('/seguimiento/{token}', SeguimientoController::class)
    ->middleware('throttle:30,1')
    ->name('seguimiento');

// Página del QR: lo que ve el cliente al escanear el comprobante con la cámara, sin app ni cuenta.
Route::get('/s/{token}', SeguimientoWebController::class)
    ->middleware('throttle:30,1')
    ->name('seguimiento.publico');

// Comprobante de ingreso con el QR, para imprimir y entregar al cliente.
Route::get('/ordenes/{id}/comprobante', ComprobanteController::class)
    ->whereNumber('id')
    ->middleware(['auth', 'permiso:ordenes.crear,ordenes.cambiar_estado'])
    ->name('ordenes.comprobante');

require __DIR__.'/auth.php';
