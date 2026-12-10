<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\BalanceTrimestralController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DispensacionController;
use App\Http\Controllers\LibroControlController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use App\Models\Configuracion;
use App\Models\Dispensacion;
use App\Models\Lote;
use App\Models\Medicamento;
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
    Route::get('/', function () {
        $diasAlerta = (int) Configuracion::obtener('dias_alerta_vencimiento', '60');
        $fechaLimite = now()->addDays($diasAlerta)->toDateString();

        $lotesPorVencer = Lote::with('medicamento')
            ->where('estado', 'vigente')
            ->where('cantidad_actual', '>', 0)
            ->whereDate('fecha_vencimiento', '<=', $fechaLimite)
            ->orderBy('fecha_vencimiento')
            ->get();

        $medicamentosStockBajo = Medicamento::where('activo', true)
            ->withSum(['lotes as stock_vigente' => function ($q) {$q->where('estado', 'vigente')
                  ->where('cantidad_actual', '>', 0)
                  ->whereDate('fecha_vencimiento', '>', now()->toDateString());
            }], 'cantidad_actual')
            ->get()
            ->filter(fn ($m) => (int) ($m->stock_vigente ?? 0) <= (int) $m->stock_minimo);

        $dispensacionesHoy = Dispensacion::where('estado', 'registrada')
            ->whereDate('fecha', now()->toDateString())
            ->count();

        return view('inicio', compact('lotesPorVencer', 'medicamentosStockBajo', 'dispensacionesHoy', 'diasAlerta'));
    })->name('inicio');

    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');

    // Solo Administrador: catálogo, usuarios, proveedores, anulaciones, balances, configuración y auditoría
    Route::middleware('rol:administrador')->group(function () {
        Route::resource('medicamentos', MedicamentoController::class)
            ->only(['create', 'store', 'edit', 'update']);
        Route::patch('medicamentos/{medicamento}/estado', [MedicamentoController::class, 'cambiarEstado'])
            ->name('medicamentos.estado');

        Route::resource('usuarios', UsuarioController::class);
        Route::resource('categorias', CategoriaController::class)->except(['show']);
        Route::resource('proveedores', ProveedorController::class);

        Route::patch('dispensaciones/{dispensacion}/anular', [DispensacionController::class, 'anular'])
            ->name('dispensaciones.anular');

        Route::post('balances/generar', [BalanceTrimestralController::class, 'generar'])
            ->name('balances.generar');

        Route::get('configuracion', [ConfiguracionController::class, 'edit'])
            ->name('configuracion.edit');
        Route::put('configuracion', [ConfiguracionController::class, 'update'])
            ->name('configuracion.update');

        Route::get('auditoria', [AuditoriaController::class, 'index'])
            ->name('auditoria.index');
    });

    // Administrador y Técnico en Farmacia: clientes, lotes y registro de dispensaciones
    Route::middleware('rol:administrador,tecnico_farmacia')->group(function () {
        Route::resource('clientes', ClienteController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::resource('lotes', LoteController::class)
            ->only(['create', 'store']);
        Route::patch('lotes/{lote}/baja', [LoteController::class, 'darDeBaja'])
            ->name('lotes.baja');
        Route::resource('dispensaciones', DispensacionController::class)
            ->only(['create', 'store']);
    });

    // Todos los roles autenticados: consultas
    Route::resource('medicamentos', MedicamentoController::class)
        ->only(['index', 'show']);
    Route::resource('clientes', ClienteController::class)
        ->only(['index', 'show']);
    Route::resource('lotes', LoteController::class)
        ->only(['index', 'show']);
    Route::resource('dispensaciones', DispensacionController::class)
        ->only(['index', 'show']);
    Route::get('libro-control', [LibroControlController::class, 'index'])
        ->name('libro-control.index');
    Route::get('balances', [BalanceTrimestralController::class, 'index'])
        ->name('balances.index');
});