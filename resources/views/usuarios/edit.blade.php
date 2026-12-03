@extends('layouts.app')

@section('titulo', 'Editar usuario')

@section('contenido')
    <h1>Editar: {{ $usuario->name }}</h1>
    <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
        @method('PUT')
        @include('usuarios._form')
        <button type="submit">Guardar cambios</button>
        <a href="{{ route('usuarios.show', $usuario) }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection