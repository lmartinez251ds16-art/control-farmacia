@extends('layouts.app')

@section('titulo', 'Libro de Control Oficial')

@section('contenido')
    <hgroup>
        <h1>Libro de Control de Estupefacientes y Psicotrópicos</h1>
        <p>Registro oficial correlativo e inmutable (RN09)</p>
    </hgroup>

    <form method="GET" action="{{ route('libro-control.index') }}">
        <div class="grid">
            <label>Medicamento controlado
                <select name="medicamento_id">
                    <option value="">Todos los controlados</option>
                    @foreach ($medicamentosControlados as $med)
                        <option value="{{ $med->id }}" @selected($medicamentoId === $med->id)>
                            {{ $med->codigo_interno }} — {{ $med->nombre_comercial }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>Desde
                <input type="date" name="desde" value="{{ $desde }}">
            </label>

            <label>Hasta
                <input type="date" name="hasta" value="{{ $hasta }}">
            </label>

            <label>&nbsp;
                <button type="submit">Filtrar</button>
            </label>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Correlativo</th>
                <th>Fecha</th>
                <th>Medicamento</th>
                <th>Lote</th>
                <th>Tipo</th>
                <th>Documento Respaldo</th>
                <th>Cantidad</th>
                <th>Saldo</th>
                <th>Responsable</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($asientos as $asiento)
                <tr>
                    <td><strong>#{{ str_pad($asiento->correlativo, 4, '0', STR_PAD_LEFT) }}</strong></td>
                    <td>{{ $asiento->fecha->format('d/m/Y H:i') }}</td>
                    <td>
                        {{ $asiento->medicamento->nombre_comercial }}
                        @if ($asiento->medicamento->listaControl)
                            <br><small>Lista {{ $asiento->medicamento->listaControl->codigo }}</small>
                        @endif
                    </td>
                    <td>{{ $asiento->lote?->numero_lote ?? '—' }}</td>
                    <td><mark>{{ ucfirst($asiento->tipo) }}</mark></td>
                    <td>{{ $asiento->documento_respaldo }}</td>
                    <td>{{ $asiento->cantidad }}</td>
                    <td><strong>{{ $asiento->saldo_resultante }}</strong></td>
                    <td>{{ $asiento->usuario->name }}</td>
                </tr>
            @empty
                <tr><td colspan="9">No hay asientos registrados en el Libro de Control.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $asientos->links() }}
@endsection