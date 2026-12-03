@extends('layouts.app')

@section('titulo', 'Nuevo proveedor')

@section('contenido')
    <h1>Nuevo proveedor</h1>
    <form method="POST" action="{{ route('proveedores.store') }}" novalidate>
        @include('proveedores._form')
        <button type="submit">Guardar</button>
        <a href="{{ route('proveedores.index') }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection