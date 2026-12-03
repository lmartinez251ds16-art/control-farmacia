@extends('layouts.app')

@section('titulo', 'Proveedores')

@section('contenido')
    <hgroup>
        <h1>Proveedores</h1>
        <p>{{ $proveedores->total() }} proveedores registrados</p>
    </hgroup>

    <form method="GET" action="{{ route('proveedores.index') }}" role="search">
        <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar por RUC o razón social">
        <button type="submit">Buscar</button>
    </form>

    <p><a href="{{ route('proveedores.create') }}" role="button">+ Nuevo proveedor</a></p>

    <table>
        <thead>
            <tr>
                <th>RUC</th>
                <th>Razón Social</th>
                <th>Teléfono</th>
                <th>Lotes</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($proveedores as $prov)
                <tr>
                    <td>{{ $prov->ruc }}</td>
                    <td><strong>{{ $prov->razon_social }}</strong></td>
                    <td>{{ $prov->telefono ?? '—' }}</td>
                    <td>{{ $prov->lotes_count }}</td>
                    <td><x-estado :activo="$prov->activo" /></td>
                    <td><a href="{{ route('proveedores.show', $prov) }}">Ver</a></td>
                </tr>
            @empty
                <tr><td colspan="6">No se encontraron proveedores.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $proveedores->links() }}
@endsection