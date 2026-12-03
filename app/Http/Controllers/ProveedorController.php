<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProveedorRequest;
use App\Http\Requests\UpdateProveedorRequest;
use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->toString();

        $proveedores = Proveedor::withCount('lotes')
            ->when($buscar !== '', fn ($q) => $q->where(function ($sub) use ($buscar) {
                $sub->where('ruc', 'ilike', "%{$buscar}%")
                    ->orWhere('razon_social', 'ilike', "%{$buscar}%");
            }))
            ->orderBy('razon_social')
            ->paginate(10)
            ->withQueryString();

        return view('proveedores.index', compact('proveedores', 'buscar'));
    }

    public function create()
    {
        return view('proveedores.create');
    }

    public function store(StoreProveedorRequest $request)
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo', true);

        Proveedor::create($datos);

        return redirect()->route('proveedores.index')
            ->with('ok', 'Proveedor registrado correctamente.');
    }

    public function show(Proveedor $proveedore)
    {
        $proveedor = $proveedore->load(['lotes.medicamento']);
        return view('proveedores.show', compact('proveedor'));
    }

    public function edit(Proveedor $proveedore)
    {
        $proveedor = $proveedore;
        return view('proveedores.edit', compact('proveedor'));
    }

    public function update(UpdateProveedorRequest $request, Proveedor $proveedore)
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo');

        $proveedore->update($datos);

        return redirect()->route('proveedores.index')
            ->with('ok', 'Proveedor actualizado.');
    }

    public function destroy(Proveedor $proveedore)
    {
        if ($proveedore->lotes()->exists()) {
            return back()->with('error', 'No se puede eliminar: tiene lotes registrados. Desactívalo en su lugar.');
        }

        $proveedore->delete();

        return redirect()->route('proveedores.index')
            ->with('ok', 'Proveedor eliminado.');
    }
}