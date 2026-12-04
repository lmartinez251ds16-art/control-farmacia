<?php

use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\LibroControlController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// 1. Visitantes sin sesión
Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])->name('login');
    Route::post('/login', [SesionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

// 2. Usuarios autenticados
Route::middleware('auth')->group(function () {
    Route::get('/', fn () => view('inicio'))->name('inicio');
    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');

    // Solo Administrador: medicamentos, usuarios, categorías y proveedores
    Route::middleware('rol:administrador')->group(function () {
        Route::resource('medicamentos', MedicamentoController::class)
            ->only(['create', 'store', 'edit', 'update']);
        Route::patch('medicamentos/{medicamento}/estado', [MedicamentoController::class, 'cambiarEstado'])
            ->name('medicamentos.estado');

        Route::resource('usuarios', UsuarioController::class);
        Route::resource('categorias', CategoriaController::class)->except(['show']);
        Route::resource('proveedores', ProveedorController::class);
    });

    // Administrador y Técnico en Farmacia: clientes, ingreso y baja de lotes
    Route::middleware('rol:administrador,tecnico_farmacia')->group(function () {
        Route::resource('clientes', ClienteController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('lotes', LoteController::class)
            ->only(['create', 'store']);
        Route::patch('lotes/{lote}/baja', [LoteController::class, 'darDeBaja'])
            ->name('lotes.baja');
    });

    // Todos los roles autenticados: consulta de medicamentos, clientes, lotes y libro de control
    Route::resource('medicamentos', MedicamentoController::class)
        ->only(['index', 'show']);
    Route::resource('clientes', ClienteController::class)
        ->only(['index', 'show']);
    Route::resource('lotes', LoteController::class)
        ->only(['index', 'show']);
    Route::get('libro-control', [LibroControlController::class, 'index'])
        ->name('libro-control.index');
});