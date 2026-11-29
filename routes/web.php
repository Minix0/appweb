<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Módulo de clientes
Route::middleware(['auth', 'rol:administrador,empleado'])->group(function () {
    Route::resource('clientes', ClienteController::class)->except(['show', 'destroy']);
});

Route::middleware(['auth', 'rol:administrador'])
    ->patch('clientes/{cliente}/estado', [ClienteController::class, 'cambiarEstado'])
    ->name('clientes.estado');

require __DIR__.'/auth.php';