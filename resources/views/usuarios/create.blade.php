@extends('layouts.app')

@section('titulo', 'Nuevo usuario')

@section('contenido')
    <h1>Nuevo usuario</h1>
    <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
        @include('usuarios._form')
        <button type="submit">Crear usuario</button>
        <a href="{{ route('usuarios.index') }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection