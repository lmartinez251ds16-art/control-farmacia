@extends('layouts.app')

@section('titulo', 'Editar proveedor')

@section('contenido')
    <h1>Editar: {{ $proveedor->razon_social }}</h1>
    <form method="POST" action="{{ route('proveedores.update', $proveedor) }}" novalidate>
        @method('PUT')
        @include('proveedores._form')
        <button type="submit">Guardar cambios</button>
        <a href="{{ route('proveedores.show', $proveedor) }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection