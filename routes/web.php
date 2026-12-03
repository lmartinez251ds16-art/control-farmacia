<?php

use App\Http\Controllers\ClienteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\SesionController;

Route::get('/', function () {
    return view('inicio');
})->name('inicio');

Route::resource('clientes', ClienteController::class);

Route::resource('medicamentos', MedicamentoController::class)
    ->except(['destroy']);

Route::patch('medicamentos/{medicamento}/estado', [MedicamentoController::class, 'cambiarEstado'])
    ->name('medicamentos.estado');

// Rutas de autenticación (temporales hasta el Bloque C)
Route::get('/login', [SesionController::class, 'create'])->name('login');
Route::post('/login', [SesionController::class, 'store'])->name('login.store');
Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');
