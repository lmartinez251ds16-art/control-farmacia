@extends('layouts.app')

@section('titulo', 'Auditoría del Sistema')

@section('contenido')
    <hgroup>
        <h1>Bitácora de Auditoría</h1>
        <p>{{ $registros->total() }} eventos registrados</p>
    </hgroup>

    <form method="GET" action="{{ route('auditoria.index') }}">
        <div class="grid">
            <input type="search" name="accion" value="{{ $accion }}" placeholder="Filtrar por acción (ej. generar_balance)">
            <input type="search" name="entidad" value="{{ $entidad }}" placeholder="Filtrar por entidad (ej. configuraciones)">
            <button type="submit">Filtrar</button>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Fecha y Hora</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Entidad</th>
                <th>Detalle (JSON)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registros as $reg)
                <tr>
                    <td>{{ $reg->fecha->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $reg->usuario->name }}</td>
                    <td><code>{{ $reg->accion }}</code></td>
                    <td>{{ $reg->entidad }} @if ($reg->entidad_id) #{{ $reg->entidad_id }} @endif</td>
                    <td><small><code>{{ json_encode($reg->detalle, JSON_UNESCAPED_UNICODE) }}</code></small></td>
                </tr>
            @empty
                <tr><td colspan="5">No hay eventos registrados en la bitácora de auditoría.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $registros->links() }}
@endsection