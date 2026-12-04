<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDispensacionRequest;
use App\Models\Cliente;
use App\Models\Dispensacion;
use App\Models\DispensacionDetalle;
use App\Models\DispensacionLote;
use App\Models\LibroControl;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispensacionController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $estado = $request->string('estado')->trim()->toString();

        $dispensaciones = Dispensacion::with(['cliente', 'usuario'])
            ->withCount('detalles')
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where('numero_receta', 'ilike', "%{$buscar}%")
                  ->orWhere('receta_especial_numero', 'ilike', "%{$buscar}%")
                  ->orWhere('paciente_dni', 'ilike', "%{$buscar}%")
                  ->orWhereHas('cliente', fn ($c) => $c->where('nombres', 'ilike', "%{$buscar}%")
                      ->orWhere('apellidos', 'ilike', "%{$buscar}%")
                      ->orWhere('numero_documento', 'ilike', "%{$buscar}%"));
            })
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('dispensaciones.index', compact('dispensaciones', 'buscar', 'estado'));
    }

    public function create()
    {
        $clientes = Cliente::where('activo', true)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();

        $medicamentos = Medicamento::where('activo', true)
            ->withSum(['lotes as stock_disponible' => function ($q) {
                $q->where('estado', 'vigente')
                  ->where('cantidad_actual', '>', 0)
                  ->whereDate('fecha_vencimiento', '>', now()->toDateString());
            }], 'cantidad_actual')
            ->orderBy('nombre_comercial')
            ->get();

        return view('dispensaciones.create', compact('clientes', 'medicamentos'));
    }

    public function store(StoreDispensacionRequest $request)
    {
        $datos     = $request->validated();
        $usuarioId = $request->user()->id;

        $dispensacion = DB::transaction(function () use ($datos, $usuarioId) {
            $totalGeneral = 0;

            $dispensacion = Dispensacion::create([
                'cliente_id'                => $datos['cliente_id'] ?? null,
                'usuario_id'                => $usuarioId,
                'fecha'                     => now(),
                'total'                     => 0,
                'estado'                    => 'registrada',
                'numero_receta'             => $datos['numero_receta'] ?? null,
                'fecha_receta'              => $datos['fecha_receta'] ?? null,
                'medico_nombre'             => $datos['medico_nombre'] ?? null,
                'medico_cmp'                => $datos['medico_cmp'] ?? null,
                'paciente_dni'              => $datos['paciente_dni'] ?? null,
                'paciente_nombres'          => $datos['paciente_nombres'] ?? null,
                'receta_especial_numero'    => $datos['receta_especial_numero'] ?? null,
                'receta_retenida'           => (bool) ($datos['receta_retenida'] ?? false),
                'referencia_archivo_receta' => $datos['referencia_archivo_receta'] ?? null,
            ]);

            foreach ($datos['items'] as $idx => $item) {
                $medicamento = Medicamento::lockForUpdate()->findOrFail($item['medicamento_id']);

                if (! $medicamento->activo) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.medicamento_id" => "El medicamento {$medicamento->nombre_comercial} está inactivo.",
                    ]);
                }

                $cantidadRequerida = (int) $item['cantidad'];

                // Obtener lotes vigentes y no vencidos ordenados por FEFO
                $lotesDisponibles = Lote::where('medicamento_id', $medicamento->id)
                    ->where('estado', 'vigente')
                    ->where('cantidad_actual', '>', 0)
                    ->whereDate('fecha_vencimiento', '>', now()->toDateString())
                    ->orderBy('fecha_vencimiento', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $stockTotal = (int) $lotesDisponibles->sum('cantidad_actual');

                if ($stockTotal < $cantidadRequerida) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.cantidad" => "Stock insuficiente para {$medicamento->nombre_comercial}. Disponible vigente: {$stockTotal} und.",
                    ]);
                }

                $precioUnitario = (float) $medicamento->precio_venta;
                $totalGeneral  += $precioUnitario * $cantidadRequerida;

                $detalle = DispensacionDetalle::create([
                    'dispensacion_id' => $dispensacion->id,
                    'medicamento_id'  => $medicamento->id,
                    'cantidad'        => $cantidadRequerida,
                    'precio_unitario' => $precioUnitario,
                ]);

                // Descuento FEFO lote por lote
                $pendiente = $cantidadRequerida;

                foreach ($lotesDisponibles as $lote) {
                    if ($pendiente <= 0) {
                        break;
                    }

                    $tomar = min($pendiente, (int) $lote->cantidad_actual);

                    $lote->decrement('cantidad_actual', $tomar);

                    DispensacionLote::create([
                        'detalle_id' => $detalle->id,
                        'lote_id'    => $lote->id,
                        'cantidad'   => $tomar,
                    ]);

                    MovimientoInventario::create([
                        'lote_id'    => $lote->id,
                        'tipo'       => 'dispensacion',
                        'cantidad'   => $tomar,
                        'motivo'     => "Dispensación #{$dispensacion->id}",
                        'usuario_id' => $usuarioId,
                        'fecha'      => now(),
                    ]);

                    $pendiente -= $tomar;
                }

                // Si es medicamento controlado, registrar salida en Libro de Control (RN09)
                if ($medicamento->esControlado()) {
                    $ultimoAsiento = LibroControl::where('medicamento_id', $medicamento->id)
                        ->orderByDesc('correlativo')
                        ->lockForUpdate()
                        ->first();

                    $nuevoCorrelativo = ($ultimoAsiento?->correlativo ?? 0) + 1;
                    $saldoAnterior    = $ultimoAsiento?->saldo_resultante ?? 0;
                    $nuevoSaldo       = max(0, $saldoAnterior - $cantidadRequerida);
                    $primerLoteId     = $detalle->lotesAsignados()->value('lote_id');

                    LibroControl::create([
                        'medicamento_id'     => $medicamento->id,
                        'lote_id'            => $primerLoteId,
                        'correlativo'        => $nuevoCorrelativo,
                        'fecha'              => now(),
                        'tipo'               => 'salida',
                        'documento_respaldo' => "Disp. #{$dispensacion->id} · Receta Esp. {$dispensacion->receta_especial_numero}",
                        'cantidad'           => $cantidadRequerida,
                        'saldo_resultante'   => $nuevoSaldo,
                        'usuario_id'         => $usuarioId,
                    ]);
                }
            }

            $dispensacion->update(['total' => $totalGeneral]);

            return $dispensacion;
        });

        return redirect()->route('dispensaciones.show', $dispensacion)
            ->with('ok', "Dispensación #{$dispensacion->id} registrada correctamente.");
    }

    public function show(Dispensacion $dispensacion)
    {
        $dispensacion->load([
            'cliente',
            'usuario',
            'autorizador',
            'detalles.medicamento.listaControl',
            'detalles.lotesAsignados.lote',
        ]);

        return view('dispensaciones.show', compact('dispensacion'));
    }

    public function anular(Request $request, Dispensacion $dispensacion)
    {
        $request->validate([
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:300'],
        ], [
            'motivo_anulacion.required' => 'Debes ingresar el motivo de anulación.',
            'motivo_anulacion.min'      => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        if ($dispensacion->estado === 'anulada') {
            return back()->with('error', 'Esta dispensación ya se encuentra anulada.');
        }

        $usuarioId = $request->user()->id;
        $motivo    = $request->string('motivo_anulacion')->trim()->toString();

        DB::transaction(function () use ($dispensacion, $usuarioId, $motivo) {
            $dispBloqueada = Dispensacion::with(['detalles.medicamento', 'detalles.lotesAsignados'])
                ->lockForUpdate()
                ->findOrFail($dispensacion->id);

            foreach ($dispBloqueada->detalles as $detalle) {
                $medicamento = Medicamento::lockForUpdate()->findOrFail($detalle->medicamento_id);

                // Devolver stock a cada lote descontado originalmente
                foreach ($detalle->lotesAsignados as $asignacion) {
                    $lote = Lote::lockForUpdate()->findOrFail($asignacion->lote_id);
                    $lote->increment('cantidad_actual', (int) $asignacion->cantidad);

                    MovimientoInventario::create([
                        'lote_id'    => $lote->id,
                        'tipo'       => 'anulacion',
                        'cantidad'   => (int) $asignacion->cantidad,
                        'motivo'     => "Anulación Disp. #{$dispBloqueada->id}: {$motivo}",
                        'usuario_id' => $usuarioId,
                        'fecha'      => now(),
                    ]);
                }

                // Si es controlado, registrar contra-asiento en Libro de Control
                if ($medicamento->esControlado()) {
                    $asientoOriginal = LibroControl::where('medicamento_id', $medicamento->id)
                        ->where('tipo', 'salida')
                        ->where('documento_respaldo', 'like', "Disp. #{$dispBloqueada->id} ·%")
                        ->orderByDesc('correlativo')
                        ->first();

                    $ultimoAsiento = LibroControl::where('medicamento_id', $medicamento->id)
                        ->orderByDesc('correlativo')
                        ->lockForUpdate()
                        ->first();

                    $nuevoCorrelativo = ($ultimoAsiento?->correlativo ?? 0) + 1;
                    $saldoAnterior    = $ultimoAsiento?->saldo_resultante ?? 0;
                    $nuevoSaldo       = $saldoAnterior + (int) $detalle->cantidad;

                    LibroControl::create([
                        'medicamento_id'        => $medicamento->id,
                        'lote_id'               => $detalle->lotesAsignados->first()?->lote_id,
                        'correlativo'           => $nuevoCorrelativo,
                        'fecha'                 => now(),
                        'tipo'                  => 'contra-asiento',
                        'asiento_referencia_id' => $asientoOriginal?->id,
                        'documento_respaldo'    => "Anulación Disp. #{$dispBloqueada->id} · {$motivo}",
                        'cantidad'              => (int) $detalle->cantidad,
                        'saldo_resultante'      => $nuevoSaldo,
                        'usuario_id'            => $usuarioId,
                    ]);
                }
            }

            $dispBloqueada->update([
                'estado'           => 'anulada',
                'autorizado_por'   => $usuarioId,
                'motivo_anulacion' => $motivo,
            ]);
        });

        return redirect()->route('dispensaciones.show', $dispensacion)
            ->with('ok', "Dispensación #{$dispensacion->id} anulada. Stock restituido al inventario.");
    }
}