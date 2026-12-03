@extends('layouts.app')

@section('titulo', 'Categorías')

@section('contenido')
    <hgroup>
        <h1>Categorías de Medicamentos</h1>
        <p>{{ $categorias->total() }} categorías registradas</p>
    </hgroup>

    <form method="GET" action="{{ route('categorias.index') }}" role="search">
        <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar categoría">
        <button type="submit">Buscar</button>
    </form>

    <p><a href="{{ route('categorias.create') }}" role="button">+ Nueva categoría</a></p>

    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Medicamentos</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($categorias as $cat)
                <tr>
                    <td><strong>{{ $cat->nombre }}</strong></td>
                    <td>{{ $cat->medicamentos_count }}</td>
                    <td><x-estado :activo="$cat->activo" /></td>
                    <td class="acciones">
                        <a href="{{ route('categorias.edit', $cat) }}">Editar</a>
                        <form method="POST" action="{{ route('categorias.destroy', $cat) }}"
                              onsubmit="return confirm('¿Eliminar esta categoría?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="secondary outline">Eliminar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No se encontraron categorías.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $categorias->links() }}
@endsection