<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\SolicitudController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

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

// Operación: administración de empleados y trabajo de solicitudes.
Route::middleware(['auth', 'rol:administrador'])->group(function () {
    Route::resource('empleados', EmpleadoController::class)->except(['show', 'destroy']);
    Route::patch('empleados/{empleado}/estado', [EmpleadoController::class, 'cambiarEstado'])->name('empleados.estado');
});

Route::middleware(['auth', 'rol:administrador,empleado'])->group(function () {
    Route::get('solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index');
    Route::get('solicitudes/create', [SolicitudController::class, 'create'])->middleware('rol:administrador')->name('solicitudes.create');
    Route::post('solicitudes', [SolicitudController::class, 'store'])->middleware('rol:administrador')->name('solicitudes.store');
    Route::get('solicitudes/{solicitud}', [SolicitudController::class, 'show'])->name('solicitudes.show');
    Route::patch('solicitudes/{solicitud}/asignacion', [SolicitudController::class, 'asignar'])->middleware('rol:administrador')->name('solicitudes.asignar');
    Route::patch('solicitudes/{solicitud}/estado', [SolicitudController::class, 'cambiarEstado'])->name('solicitudes.estado');
    Route::get('clientes/{cliente}/historial', [SolicitudController::class, 'historialCliente'])->name('clientes.historial');
});

// Catálogo de servicios y reportes: solo administrador.
Route::middleware(['auth', 'rol:administrador'])->group(function () {
    Route::resource('servicios', ServicioController::class)->except(['show', 'destroy']);
    Route::patch('servicios/{servicio}/estado', [ServicioController::class, 'cambiarEstado'])->name('servicios.estado');

    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/exportar', [ReporteController::class, 'exportar'])->name('reportes.exportar');
});

require __DIR__.'/auth.php';
