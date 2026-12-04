@extends('layouts.app')

@section('titulo', 'Dispensaciones')

@section('contenido')
    <hgroup>
        <h1>Registro de Dispensaciones</h1>
        <p>{{ $dispensaciones->total() }} dispensaciones registradas</p>
    </hgroup>

    <form method="GET" action="{{ route('dispensaciones.index') }}">
        <div class="grid">
            <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar por receta, DNI paciente o cliente">
            <select name="estado">
                <option value="">Todos los estados</option>
                <option value="registrada" @selected($estado === 'registrada')>Registrada</option>
                <option value="anulada" @selected($estado === 'anulada')>Anulada</option>
            </select>
            <button type="submit">Filtrar</button>
        </div>
    </form>

    @if (auth()->user()->tieneRol('administrador', 'tecnico_farmacia'))
        <p><a href="{{ route('dispensaciones.create') }}" role="button">+ Nueva dispensación</a></p>
    @endif

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Fecha</th>
                <th>Cliente / Paciente</th>
                <th>Receta</th>
                <th>Ítems</th>
                <th>Total</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dispensaciones as $disp)
                <tr>
                    <td><strong>#{{ str_pad($disp->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                    <td>{{ $disp->fecha->format('d/m/Y H:i') }}</td>
                    <td>
                        @if ($disp->cliente)
                            {{ $disp->cliente->nombres }} {{ $disp->cliente->apellidos }}
                        @elseif ($disp->paciente_nombres)
                            {{ $disp->paciente_nombres }} <small>(DNI {{ $disp->paciente_dni }})</small>
                        @else
                            <small>Público general</small>
                        @endif
                    </td>
                    <td>
                        @if ($disp->receta_especial_numero)
                            <mark>Esp. {{ $disp->receta_especial_numero }}</mark>
                        @elseif ($disp->numero_receta)
                            Rec. {{ $disp->numero_receta }}
                        @else
                            <small>Venta libre</small>
                        @endif
                    </td>
                    <td>{{ $disp->detalles_count }}</td>
                    <td><strong>S/ {{ number_format($disp->total, 2) }}</strong></td>
                    <td><mark>{{ ucfirst($disp->estado) }}</mark></td>
                    <td><a href="{{ route('dispensaciones.show', $disp) }}">Detalle</a></td>
                </tr>
            @empty
                <tr><td colspan="8">No se encontraron dispensaciones registradas.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $dispensaciones->links() }}
@endsection