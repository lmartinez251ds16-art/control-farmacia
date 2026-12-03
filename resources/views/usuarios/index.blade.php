@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <hgroup>
        <h1>Usuarios del sistema</h1>
        <p>{{ $usuarios->total() }} cuentas registradas</p>
    </hgroup>

    <form method="GET" action="{{ route('usuarios.index') }}" role="search">
        <select name="rol" onchange="this.form.submit()">
            <option value="">Todos los roles</option>
            @foreach (\App\Models\User::ROLES as $clave => $etiqueta)
                <option value="{{ $clave }}" @selected($rol === $clave)>{{ $etiqueta }}</option>
            @endforeach
        </select>
    </form>

    <p><a href="{{ route('usuarios.create') }}" role="button">+ Nuevo usuario</a></p>

    <table>
        <thead>
            <tr>
                <th>DNI</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Regente</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($usuarios as $u)
                <tr>
                    <td>{{ $u->dni }}</td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->nombreRol() }}</td>
                    <td>{{ $u->esRegente() ? 'Sí' : '—' }}</td>
                    <td><x-estado :activo="$u->activo" /></td>
                    <td><a href="{{ route('usuarios.show', $u) }}">Ver</a></td>
                </tr>
            @empty
                <tr><td colspan="7">No hay usuarios para ese filtro.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $usuarios->links() }}
@endsection