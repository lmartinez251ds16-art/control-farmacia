<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $rol = $request->string('rol')->toString();

        $usuarios = User::when($rol !== '', fn ($q) => $q->where('rol', $rol))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('usuarios.index', compact('usuarios', 'rol'));
    }

    public function create()
    {
        return view('usuarios.create');
    }

    public function store(StoreUserRequest $request)
    {
        $datos = $request->validated();
        $datos['permiso_regente'] = $datos['rol'] === 'administrador' && $request->boolean('permiso_regente');
        $datos['activo'] = $request->boolean('activo', true);

        User::create($datos);

        return redirect()->route('usuarios.index')
            ->with('ok', 'Usuario creado correctamente.');
    }

    public function show(User $usuario)
    {
        return view('usuarios.show', compact('usuario'));
    }

    public function edit(User $usuario)
    {
        return view('usuarios.edit', compact('usuario'));
    }

    public function update(UpdateUserRequest $request, User $usuario)
    {
        $datos = $request->validated();

       if ($usuario->id === Auth::id()) {
            $datos['rol'] = $usuario->rol;
            $datos['activo'] = true;
        } else {
            $datos['activo'] = $request->boolean('activo');
        }

        $datos['permiso_regente'] = $datos['rol'] === 'administrador' && $request->boolean('permiso_regente');

        if (blank($datos['password'])) {
            unset($datos['password']);
        }

        $usuario->update($datos);

        return redirect()->route('usuarios.index')
            ->with('ok', 'Usuario actualizado.');
    }

    public function destroy(User $usuario)
    {
        if ($usuario->id === Auth::id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        if ($usuario->dispensaciones()->exists() || $usuario->movimientos()->exists()) {
            return back()->with('error', 'No se puede eliminar: el usuario tiene operaciones registradas. Desactívalo en su lugar.');
        }

        $usuario->delete();

        return redirect()->route('usuarios.index')
            ->with('ok', 'Usuario eliminado.');
    }
}