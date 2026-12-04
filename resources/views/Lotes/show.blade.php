@extends('layouts.app')

@section('titulo', 'Lote ' . $lote->numero_lote)

@section('contenido')
    <hgroup>
        <h1>Lote {{ $lote->numero_lote }} — {{ $lote->medicamento->nombre_comercial }}</h1>
        <p>
            Proveedor: {{ $lote->proveedor->razon_social }} ·
            Vence: {{ $lote->fecha_vencimiento->format('d/m/Y') }} ·
            Estado: <mark>{{ ucfirst($lote->estado) }}</mark>
        </p>
    </hgroup>

    <article>
        <div class="grid">
            <p><strong>Stock actual:</strong> {{ $lote->cantidad_actual }} / {{ $lote->cantidad_inicial }} und.</p>
            <p><strong>Precio compra:</strong> S/ {{ number_format($lote->precio_compra, 2) }}</p>
            <p><strong>Comprobante:</strong> {{ $lote->comprobante_proveedor }}</p>
        </div>
        @if ($lote->medicamento->esControlado())
            <p><mark>Medicamento controlado</mark> — Los ingresos y salidas generan asiento automático en el Libro de Control.</p>
        @endif
    </article>

    @if (auth()->user()->tieneRol('administrador', 'tecnico_farmacia') && $lote->estado !== 'baja' && $lote->cantidad_actual > 0)
        <details>
            <summary role="button" class="secondary outline">Dar de baja este lote</summary>
            <form method="POST" action="{{ route('lotes.baja', $lote) }}"
                  onsubmit="return confirm('¿Confirmas dar de baja las {{ $lote->cantidad_actual }} unidades restantes? Esta acción dejará el stock en 0.')">
                @csrf
                @method('PATCH')
                <label>Motivo de la baja (vencimiento, deterioro, merma, etc.)
                    <input type="text" name="motivo" required minlength="5" maxlength="250"
                           placeholder="Ej. Producto vencido según revisión mensual"
                           @error('motivo') aria-invalid="true" @enderror>
                    @error('motivo') <small>{{ $message }}</small> @enderror
                </label>
                <button type="submit" class="secondary">Confirmar baja definitiva</button>
            </form>
        </details>
    @endif

    <h2>Movimientos de Inventario (Kardex del lote)</h2>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Cantidad</th>
                <th>Motivo</th>
                <th>Responsable</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lote->movimientos as $mov)
                <tr>
                    <td>{{ $mov->fecha->format('d/m/Y H:i') }}</td>
                    <td>{{ ucfirst($mov->tipo) }}</td>
                    <td>{{ $mov->cantidad }}</td>
                    <td>{{ $mov->motivo }}</td>
                    <td>{{ $mov->usuario->name }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin movimientos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p><a href="{{ route('lotes.index') }}">← Volver a lotes</a></p>
@endsection