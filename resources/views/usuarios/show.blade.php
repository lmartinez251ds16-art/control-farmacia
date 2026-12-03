@extends('layouts.app')

@section('titulo', $usuario->name)

@section('contenido')
    <hgroup>
        <h1>{{ $usuario->name }}</h1>
        <p>DNI {{ $usuario->dni }} · {{ $usuario->nombreRol() }} @if($usuario->esRegente()) (Regente) @endif</p>
    </hgroup>

    <article>
        <p><strong>Correo:</strong> {{ $usuario->email }}</p>
        <p><strong>Estado:</strong> <x-estado :activo="$usuario->activo" /></p>
        <p><strong>Permiso de regente:</strong> {{ $usuario->esRegente() ? 'Autorizado' : 'No aplica / No autorizado' }}</p>
        <p><strong>Registrado:</strong> {{ $usuario->created_at->format('d/m/Y H:i') }}</p>
    </article>

    <div class="acciones">
        <a href="{{ route('usuarios.edit', $usuario) }}" role="button">Editar</a>
        <a href="{{ route('usuarios.index') }}">Volver</a>
        @if ($usuario->id !== auth()->id())
            <form method="POST" action="{{ route('usuarios.destroy', $usuario) }}"
                  onsubmit="return confirm('¿Eliminar esta cuenta?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="secondary">Eliminar</button>
            </form>
        @endif
    </div>
@endsection