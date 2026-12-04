<?php

namespace App\Http\Controllers;

use App\Models\LibroControl;
use App\Models\Medicamento;
use Illuminate\Http\Request;

class LibroControlController extends Controller
{
    public function index(Request $request)
    {
        $medicamentoId = $request->integer('medicamento_id');
        $desde         = $request->string('desde')->trim()->toString();
        $hasta         = $request->string('hasta')->trim()->toString();

        $medicamentosControlados = Medicamento::where(function ($q) {
                $q->where('condicion_venta', 'controlado')
                  ->orWhereNotNull('lista_control_id');
            })
            ->orderBy('nombre_comercial')
            ->get();

        $asientos = LibroControl::with(['medicamento.listaControl', 'lote', 'usuario'])
            ->when($medicamentoId > 0, fn ($q) => $q->where('medicamento_id', $medicamentoId))
            ->when($desde !== '', fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta !== '', fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->orderBy('medicamento_id')
            ->orderBy('correlativo')
            ->paginate(15)
            ->withQueryString();

        return view('libro_control.index', compact(
            'asientos',
            'medicamentosControlados',
            'medicamentoId',
            'desde',
            'hasta'
        ));
    }
}