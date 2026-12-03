@extends('layouts.app')

@section('titulo', 'Nueva categoría')

@section('contenido')
    <h1>Nueva categoría</h1>
    <form method="POST" action="{{ route('categorias.store') }}" novalidate>
        @include('categorias._form')
        <button type="submit">Guardar</button>
        <a href="{{ route('categorias.index') }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection