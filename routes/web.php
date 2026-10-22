<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeguimientoController;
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

require __DIR__.'/auth.php';
