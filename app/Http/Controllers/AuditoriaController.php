<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $accion  = $request->string('accion')->trim()->toString();
        $entidad = $request->string('entidad')->trim()->toString();

        $registros = Auditoria::with('usuario')
            ->when($accion !== '', fn ($q) => $q->where('accion', 'ilike', "%{$accion}%"))
            ->when($entidad !== '', fn ($q) => $q->where('entidad', 'ilike', "%{$entidad}%"))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('auditoria.index', compact('registros', 'accion', 'entidad'));
    }
}