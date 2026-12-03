@extends('layouts.app')

@section('titulo', 'Editar categoría')

@section('contenido')
    <h1>Editar: {{ $categoria->nombre }}</h1>
    <form method="POST" action="{{ route('categorias.update', $categoria) }}" novalidate>
        @method('PUT')
        @include('categorias._form')
        <button type="submit">Guardar cambios</button>
        <a href="{{ route('categorias.index') }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection