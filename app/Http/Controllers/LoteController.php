<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoteRequest;
use App\Models\LibroControl;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\MovimientoInventario;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class LoteController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $estado = $request->string('estado')->trim()->toString();

        $lotes = Lote::with(['medicamento', 'proveedor'])
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where('numero_lote', 'ilike', "%{$buscar}%")
                  ->orWhereHas('medicamento', fn ($m) => $m->where('nombre_comercial', 'ilike', "%{$buscar}%")
                      ->orWhere('codigo_interno', 'ilike', "%{$buscar}%"));
            })
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->orderBy('fecha_vencimiento', 'asc')
            ->paginate(12)
            ->withQueryString();

        return view('lotes.index', compact('lotes', 'buscar', 'estado'));
    }

    public function create()
    {
        $medicamentos = Medicamento::where('activo', true)
            ->orderBy('nombre_comercial')
            ->get();

        $proveedores = Proveedor::where('activo', true)
            ->orderBy('razon_social')
            ->get();

        return view('lotes.create', compact('medicamentos', 'proveedores'));
    }

    public function store(StoreLoteRequest $request)
    {
        $datos = $request->validated();
        $usuarioId = Auth::id();

        $lote = DB::transaction(function () use ($datos, $usuarioId) {
            $medicamento = Medicamento::lockForUpdate()->findOrFail($datos['medicamento_id']);

            // 1. Crear el lote vigente con cantidad_actual = cantidad_inicial
            $lote = Lote::create([
                'medicamento_id'        => $medicamento->id,
                'proveedor_id'          => $datos['proveedor_id'],
                'numero_lote'           => $datos['numero_lote'],
                'fecha_vencimiento'     => $datos['fecha_vencimiento'],
                'cantidad_inicial'      => $datos['cantidad_inicial'],
                'cantidad_actual'       => $datos['cantidad_inicial'],
                'precio_compra'         => $datos['precio_compra'],
                'comprobante_proveedor' => $datos['comprobante_proveedor'],
                'estado'                => 'vigente',
            ]);

            // 2. Registrar movimiento de ingreso en Kardex (movimientos_inventario)
            MovimientoInventario::create([
                'lote_id'    => $lote->id,
                'tipo'       => 'ingreso',
                'cantidad'   => $datos['cantidad_inicial'],
                'motivo'     => "Ingreso por compra · Comprobante: {$datos['comprobante_proveedor']}",
                'usuario_id' => $usuarioId,
                'fecha'      => now(),
            ]);

            // 3. Si es medicamento controlado, generar asiento correlativo en libro_control (RN09)
            if ($medicamento->esControlado()) {
                $ultimoAsiento = LibroControl::where('medicamento_id', $medicamento->id)
                    ->orderByDesc('correlativo')
                    ->lockForUpdate()
                    ->first();

                $nuevoCorrelativo = ($ultimoAsiento?->correlativo ?? 0) + 1;
                $saldoAnterior    = $ultimoAsiento?->saldo_resultante ?? 0;
                $nuevoSaldo       = $saldoAnterior + $datos['cantidad_inicial'];

                LibroControl::create([
                    'medicamento_id'     => $medicamento->id,
                    'lote_id'            => $lote->id,
                    'correlativo'        => $nuevoCorrelativo,
                    'fecha'              => now(),
                    'tipo'               => 'ingreso',
                    'documento_respaldo' => "Lote {$lote->numero_lote} · {$datos['comprobante_proveedor']}",
                    'cantidad'           => $datos['cantidad_inicial'],
                    'saldo_resultante'   => $nuevoSaldo,
                    'usuario_id'         => $usuarioId,
                ]);
            }

            return $lote;
        });

        return redirect()->route('lotes.show', $lote)
            ->with('ok', 'Ingreso de lote registrado y actualizado en Kardex.');
    }

    public function show(Lote $lote)
    {
        $lote->load([
            'medicamento.listaControl',
            'proveedor',
            'movimientos' => fn ($q) => $q->with('usuario')->orderByDesc('fecha')->orderByDesc('id'),
        ]);

        return view('lotes.show', compact('lote'));
    }

    public function darDeBaja(Request $request, Lote $lote)
    {
        $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:250'],
        ], [
            'motivo.required' => 'Debes indicar el motivo de la baja (ej. vencimiento, rotura).',
            'motivo.min'      => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        if ($lote->estado === 'baja' || $lote->cantidad_actual <= 0) {
            return back()->with('error', 'Este lote ya no tiene stock disponible para dar de baja.');
        }

        $usuarioId = $request->user()->id;
        $motivo    = $request->string('motivo')->trim()->toString();

        DB::transaction(function () use ($lote, $usuarioId, $motivo) {
            $loteBloqueado   = Lote::lockForUpdate()->findOrFail($lote->id);
            $medicamento     = Medicamento::lockForUpdate()->findOrFail($loteBloqueado->medicamento_id);
            $cantidadBaja    = $loteBloqueado->cantidad_actual;

            // 1. Actualizar lote a estado baja y stock 0
            $loteBloqueado->update([
                'cantidad_actual' => 0,
                'estado'          => 'baja',
            ]);

            // 2. Registrar movimiento de baja en Kardex
            MovimientoInventario::create([
                'lote_id'    => $loteBloqueado->id,
                'tipo'       => 'baja',
                'cantidad'   => $cantidadBaja,
                'motivo'     => "Baja de lote: {$motivo}",
                'usuario_id' => $usuarioId,
                'fecha'      => now(),
            ]);

            // 3. Si es controlado, registrar asiento de baja en Libro de Control (RN09)
            if ($medicamento->esControlado()) {
                $ultimoAsiento = LibroControl::where('medicamento_id', $medicamento->id)
                    ->orderByDesc('correlativo')
                    ->lockForUpdate()
                    ->first();

                $nuevoCorrelativo = ($ultimoAsiento?->correlativo ?? 0) + 1;
                $saldoAnterior    = $ultimoAsiento?->saldo_resultante ?? 0;
                $nuevoSaldo       = max(0, $saldoAnterior - $cantidadBaja);

                LibroControl::create([
                    'medicamento_id'     => $medicamento->id,
                    'lote_id'            => $loteBloqueado->id,
                    'correlativo'        => $nuevoCorrelativo,
                    'fecha'              => now(),
                    'tipo'               => 'baja',
                    'documento_respaldo' => "Acta baja Lote {$loteBloqueado->numero_lote} · {$motivo}",
                    'cantidad'           => $cantidadBaja,
                    'saldo_resultante'   => $nuevoSaldo,
                    'usuario_id'         => $usuarioId,
                ]);
            }
        });

        return redirect()->route('lotes.show', $lote)
            ->with('ok', 'Lote dado de baja correctamente y actualizado en Kardex.');
    }
}