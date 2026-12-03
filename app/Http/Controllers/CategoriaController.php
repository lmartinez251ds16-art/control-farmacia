<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->toString();

        $categorias = Categoria::withCount('medicamentos')
            ->when($buscar !== '', fn ($q) => $q->where('nombre', 'ilike', "%{$buscar}%"))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('categorias.index', compact('categorias', 'buscar'));
    }

    public function create()
    {
        return view('categorias.create');
    }

    public function store(StoreCategoriaRequest $request)
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo', true);

        Categoria::create($datos);

        return redirect()->route('categorias.index')
            ->with('ok', 'Categoría registrada correctamente.');
    }

    public function edit(Categoria $categoria)
    {
        return view('categorias.edit', compact('categoria'));
    }

    public function update(UpdateCategoriaRequest $request, Categoria $categoria)
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo');

        $categoria->update($datos);

        return redirect()->route('categorias.index')
            ->with('ok', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria)
    {
        if ($categoria->medicamentos()->exists()) {
            return back()->with('error', 'No se puede eliminar: tiene medicamentos asociados. Desactívala en su lugar.');
        }

        $categoria->delete();

        return redirect()->route('categorias.index')
            ->with('ok', 'Categoría eliminada.');
    }
}