<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\BalanceTrimestral;
use App\Models\LibroControl;
use App\Models\Medicamento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BalanceTrimestralController extends Controller
{
    public function index(Request $request)
    {
        $anio      = $request->integer('anio', now()->year);
        $trimestre = $request->integer('trimestre', (int) ceil(now()->month / 3));

        $balances = BalanceTrimestral::with(['medicamento.listaControl', 'generador'])
            ->where('anio', $anio)
            ->where('trimestre', $trimestre)
            ->orderBy('medicamento_id')
            ->get();

        return view('balances.index', compact('balances', 'anio', 'trimestre'));
    }

    public function generar(Request $request)
    {
        $datos = $request->validate([
            'anio'      => ['required', 'integer', 'min:2020', 'max:2100'],
            'trimestre' => ['required', 'integer', 'between:1,4'],
        ]);

        $anio      = (int) $datos['anio'];
        $trimestre = (int) $datos['trimestre'];
        $usuarioId = $request->user()->id;

        $mesInicio = (($trimestre - 1) * 3) + 1;
        $inicio    = Carbon::create($anio, $mesInicio, 1)->startOfDay();
        $fin       = $inicio->copy()->addMonths(2)->endOfMonth()->endOfDay();

        $controlados = Medicamento::where(function ($q) {
                $q->where('condicion_venta', 'controlado')
                  ->orWhereNotNull('lista_control_id');
            })
            ->orderBy('nombre_comercial')
            ->get();

        DB::transaction(function () use ($controlados, $anio, $trimestre, $inicio, $fin, $usuarioId) {
            foreach ($controlados as $med) {
                // Saldo al cierre inmediato anterior al inicio del trimestre
                $ultimoPrevio = LibroControl::where('medicamento_id', $med->id)
                    ->where('fecha', '<', $inicio)
                    ->orderByDesc('correlativo')
                    ->first();

                $saldoInicial = (int) ($ultimoPrevio?->saldo_resultante ?? 0);

                $movimientosTrimestre = LibroControl::where('medicamento_id', $med->id)
                    ->whereBetween('fecha', [$inicio, $fin])
                    ->get();

                $ingresos = (int) $movimientosTrimestre
                    ->where('tipo', 'ingreso')
                    ->sum('cantidad');

                $salidas = (int) $movimientosTrimestre
                    ->where('tipo', 'salida')
                    ->sum('cantidad');

                // Contra-asientos suman (+) y bajas restan (-) en ajustes netos
                $contraAsientos = (int) $movimientosTrimestre
                    ->where('tipo', 'contra-asiento')
                    ->sum('cantidad');
                $bajas = (int) $movimientosTrimestre
                    ->where('tipo', 'baja')
                    ->sum('cantidad');

                $ajustes    = $contraAsientos - $bajas;
                $saldoFinal = $saldoInicial + $ingresos - $salidas + $ajustes;

                BalanceTrimestral::updateOrCreate(
                    [
                        'medicamento_id' => $med->id,
                        'anio'           => $anio,
                        'trimestre'      => $trimestre,
                    ],
                    [
                        'saldo_inicial'    => $saldoInicial,
                        'ingresos'         => $ingresos,
                        'salidas'          => $salidas,
                        'ajustes'          => $ajustes,
                        'saldo_final'      => $saldoFinal,
                        'generado_por'     => $usuarioId,
                        'fecha_generacion' => now(),
                    ]
                );
            }

            Auditoria::registrar('generar_balance', 'balances_trimestrales', null, [
                'anio'                  => $anio,
                'trimestre'             => $trimestre,
                'medicamentos_evaluados'=> $controlados->count(),
            ]);
        });

        return redirect()->route('balances.index', ['anio' => $anio, 'trimestre' => $trimestre])
            ->with('ok', "Balance consolidado del Trimestre {$trimestre} - {$anio} generado correctamente.");
    }
}