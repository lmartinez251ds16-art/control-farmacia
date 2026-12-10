@extends('layouts.app')

@section('titulo', 'Balances Trimestrales')

@section('contenido')
    <hgroup>
        <h1>Balance Trimestral de Sustancias Controladas</h1>
        <p>Consolidado regulatorio oficial — Trimestre {{ $trimestre }} / {{ $anio }}</p>
    </hgroup>

    <div class="grid">
        <form method="GET" action="{{ route('balances.index') }}">
            <div class="grid">
                <label>Año
                    <input type="number" name="anio" min="2020" max="2100" value="{{ $anio }}" required>
                </label>
                <label>Trimestre
                    <select name="trimestre">
                        <option value="1" @selected($trimestre === 1)>T1 (Ene – Mar)</option>
                        <option value="2" @selected($trimestre === 2)>T2 (Abr – Jun)</option>
                        <option value="3" @selected($trimestre === 3)>T3 (Jul – Sep)</option>
                        <option value="4" @selected($trimestre === 4)>T4 (Oct – Dic)</option>
                    </select>
                </label>
                <label>&nbsp;
                    <button type="submit">Consultar</button>
                </label>
            </div>
        </form>

        @if (auth()->user()->tieneRol('administrador'))
            <form method="POST" action="{{ route('balances.generar') }}">
                @csrf
                <input type="hidden" name="anio" value="{{ $anio }}">
                <input type="hidden" name="trimestre" value="{{ $trimestre }}">
                <label>&nbsp;
                    <button type="submit" class="secondary">Generar / Recalcular T{{ $trimestre }}-{{ $anio }}</button>
                </label>
            </form>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Medicamento Controlado</th>
                <th>Lista</th>
                <th>Saldo Inicial</th>
                <th>Ingresos (+)</th>
                <th>Salidas (-)</th>
                <th>Ajustes (+/-)</th>
                <th>Saldo Final</th>
                <th>Generado por</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($balances as $bal)
                <tr>
                    <td>
                        <strong>{{ $bal->medicamento->nombre_comercial }}</strong><br>
                        <small>{{ $bal->medicamento->principio_activo }}</small>
                    </td>
                    <td>{{ $bal->medicamento->listaControl?->codigo ?? 'Controlado' }}</td>
                    <td>{{ $bal->saldo_inicial }}</td>
                    <td>{{ $bal->ingresos }}</td>
                    <td>{{ $bal->salidas }}</td>
                    <td>{{ $bal->ajustes }}</td>
                    <td><strong>{{ $bal->saldo_final }}</strong></td>
                    <td>
                        <small>{{ $bal->generador->name }}<br>{{ $bal->fecha_generacion->format('d/m/Y H:i') }}</small>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No hay balance generado para T{{ $trimestre }} - {{ $anio }}. Usa "Generar / Recalcular" para consolidarlo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection