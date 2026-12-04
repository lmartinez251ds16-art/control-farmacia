@extends('layouts.app')

@section('titulo', 'Inventario de Lotes')

@section('contenido')
    <hgroup>
        <h1>Inventario de Lotes (FEFO)</h1>
        <p>{{ $lotes->total() }} lotes registrados</p>
    </hgroup>

    <form method="GET" action="{{ route('lotes.index') }}">
        <div class="grid">
            <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar por lote o medicamento">
            <select name="estado">
                <option value="">Todos los estados</option>
                <option value="vigente" @selected($estado === 'vigente')>Vigente</option>
                <option value="vencido" @selected($estado === 'vencido')>Vencido</option>
                <option value="baja" @selected($estado === 'baja')>De baja</option>
            </select>
            <button type="submit">Filtrar</button>
        </div>
    </form>

    @if (auth()->user()->tieneRol('administrador', 'tecnico_farmacia'))
        <p><a href="{{ route('lotes.create') }}" role="button">+ Registrar ingreso de lote</a></p>
    @endif

    <table>
        <thead>
            <tr>
                <th>Medicamento</th>
                <th>Lote</th>
                <th>Proveedor</th>
                <th>Vencimiento</th>
                <th>Stock</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lotes as $lote)
                <tr>
                    <td>
                        <strong>{{ $lote->medicamento->nombre_comercial }}</strong><br>
                        <small>{{ $lote->medicamento->codigo_interno }}</small>
                    </td>
                    <td>{{ $lote->numero_lote }}</td>
                    <td>{{ $lote->proveedor->razon_social }}</td>
                    <td>{{ $lote->fecha_vencimiento->format('d/m/Y') }}</td>
                    <td>{{ $lote->cantidad_actual }} / {{ $lote->cantidad_inicial }}</td>
                    <td><mark>{{ ucfirst($lote->estado) }}</mark></td>
                    <td><a href="{{ route('lotes.show', $lote) }}">Kardex</a></td>
                </tr>
            @empty
                <tr><td colspan="7">No se encontraron lotes registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $lotes->links() }}
@endsection