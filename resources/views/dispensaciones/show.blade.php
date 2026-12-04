@extends('layouts.app')

@section('titulo', 'Dispensación #' . $dispensacion->id)

@section('contenido')
    <hgroup>
        <h1>Dispensación #{{ str_pad($dispensacion->id, 5, '0', STR_PAD_LEFT) }}</h1>
        <p>
            Fecha: {{ $dispensacion->fecha->format('d/m/Y H:i') }} ·
            Atendido por: {{ $dispensacion->usuario->name }} ·
            Estado: <mark>{{ ucfirst($dispensacion->estado) }}</mark>
        </p>
    </hgroup>

    <article>
        <div class="grid">
            <div>
                <strong>Cliente / Paciente:</strong><br>
                @if ($dispensacion->cliente)
                    {{ $dispensacion->cliente->nombres }} {{ $dispensacion->cliente->apellidos }}
                    ({{ $dispensacion->cliente->tipo_documento }} {{ $dispensacion->cliente->numero_documento }})
                @elseif ($dispensacion->paciente_nombres)
                    {{ $dispensacion->paciente_nombres }} (DNI {{ $dispensacion->paciente_dni }})
                @else
                    Público general
                @endif
            </div>
            <div>
                <strong>Total dispensado:</strong><br>
                S/ {{ number_format($dispensacion->total, 2) }}
            </div>
        </div>

        @if ($dispensacion->numero_receta || $dispensacion->receta_especial_numero)
            <hr>
            <div class="grid">
                <div>
                    <strong>Receta Médica:</strong> {{ $dispensacion->numero_receta ?? '—' }}
                    ({{ $dispensacion->fecha_receta?->format('d/m/Y') ?? '—' }})<br>
                    <strong>Médico:</strong> {{ $dispensacion->medico_nombre }} (CMP {{ $dispensacion->medico_cmp }})
                </div>
                @if ($dispensacion->receta_especial_numero)
                    <div>
                        <strong>Receta Especial:</strong> {{ $dispensacion->receta_especial_numero }}<br>
                        <strong>Paciente:</strong> {{ $dispensacion->paciente_nombres }} · DNI {{ $dispensacion->paciente_dni }}<br>
                        <strong>Retenida:</strong> {{ $dispensacion->receta_retenida ? 'Sí' : 'No' }}
                        @if ($dispensacion->referencia_archivo_receta)
                            · Archivo: {{ $dispensacion->referencia_archivo_receta }}
                        @endif
                    </div>
                @endif
            </div>
        @endif

        @if ($dispensacion->estado === 'anulada')
            <hr>
            <p>
                <mark>DISPENSACIÓN ANULADA</mark> · Autorizado por: {{ $dispensacion->autorizador?->name ?? '—' }}<br>
                <strong>Motivo:</strong> {{ $dispensacion->motivo_anulacion }}
            </p>
        @endif
    </article>

    <h2>Detalle y Trazabilidad de Lotes (FEFO)</h2>
    <table>
        <thead>
            <tr>
                <th>Medicamento</th>
                <th>Cantidad</th>
                <th>Precio Unit.</th>
                <th>Subtotal</th>
                <th>Lotes descontados (FEFO)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dispensacion->detalles as $det)
                <tr>
                    <td>
                        <strong>{{ $det->medicamento->nombre_comercial }}</strong>
                        @if ($det->medicamento->esControlado())
                            <mark>Controlado</mark>
                        @endif
                    </td>
                    <td>{{ $det->cantidad }}</td>
                    <td>S/ {{ number_format($det->precio_unitario, 2) }}</td>
                    <td>S/ {{ number_format($det->subtotal, 2) }}</td>
                    <td>
                        @foreach ($det->lotesAsignados as $asig)
                            <div>
                                Lote <strong>{{ $asig->lote->numero_lote }}</strong>
                                (vence {{ $asig->lote->fecha_vencimiento->format('d/m/Y') }}):
                                <strong>{{ $asig->cantidad }} und.</strong>
                            </div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (auth()->user()->tieneRol('administrador') && $dispensacion->estado === 'registrada')
        <details>
            <summary role="button" class="secondary outline">Anular dispensación</summary>
            <form method="POST" action="{{ route('dispensaciones.anular', $dispensacion) }}"
                  onsubmit="return confirm('¿Confirmas anular esta dispensación? Se restituirá el stock a sus lotes originales y se generará contra-asiento si aplica.')">
                @csrf
                @method('PATCH')
                <label>Motivo de anulación
                    <input type="text" name="motivo_anulacion" required minlength="5" maxlength="300"
                           placeholder="Ej. Error en prescripción / devolución antes de retiro">
                </label>
                <button type="submit" class="secondary">Confirmar anulación y restituir stock</button>
            </form>
        </details>
    @endif

    <p><a href="{{ route('dispensaciones.index') }}">← Volver a dispensaciones</a></p>
@endsection