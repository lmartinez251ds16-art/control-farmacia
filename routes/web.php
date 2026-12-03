<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

// 1. Rutas solo para visitantes no autenticados (guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])->name('login');
    Route::post('/login', [SesionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

// 2. Rutas protegidas: exigen haber iniciado sesión (auth)
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('inicio');
    })->name('inicio');

    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');

    Route::resource('clientes', ClienteController::class);

    Route::resource('medicamentos', MedicamentoController::class)
        ->except(['destroy']);
    Route::patch('medicamentos/{medicamento}/estado', [MedicamentoController::class, 'cambiarEstado'])
        ->name('medicamentos.estado');
});