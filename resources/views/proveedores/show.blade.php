@extends('layouts.app')

@section('titulo', $proveedor->razon_social)

@section('contenido')
    <hgroup>
        <h1>{{ $proveedor->razon_social }}</h1>
        <p>RUC {{ $proveedor->ruc }}</p>
    </hgroup>

    <article>
        <p><strong>Teléfono:</strong> {{ $proveedor->telefono ?? '—' }}</p>
        <p><strong>Dirección:</strong> {{ $proveedor->direccion ?? '—' }}</p>
        <p><strong>Estado:</strong> <x-estado :activo="$proveedor->activo" /></p>
    </article>

    <div class="acciones">
        <a href="{{ route('proveedores.edit', $proveedor) }}" role="button">Editar</a>
        <a href="{{ route('proveedores.index') }}">Volver</a>
        <form method="POST" action="{{ route('proveedores.destroy', $proveedor) }}"
              onsubmit="return confirm('¿Eliminar este proveedor?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="secondary">Eliminar</button>
        </form>
    </div>
@endsection