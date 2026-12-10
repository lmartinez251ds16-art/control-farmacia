@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <hgroup>
        <h1>Panel de Control — {{ \App\Models\Configuracion::obtener('nombre_farmacia', 'Sistema de Farmacia') }}</h1>
        <p>Bienvenido(a), {{ auth()->user()->name }} ({{ ucfirst(str_replace('_', ' ', auth()->user()->rol)) }})</p>
    </hgroup>

    <div class="grid">
        <article>
            <strong>Dispensaciones hoy</strong>
            <h2>{{ $dispensacionesHoy }}</h2>
            <a href="{{ route('dispensaciones.index') }}">Ver historial →</a>
        </article>
        <article>
            <strong>Lotes por vencer (≤ {{ $diasAlerta }} días)</strong>
            <h2>{{ $lotesPorVencer->count() }}</h2>
            <a href="{{ route('lotes.index') }}">Revisar lotes →</a>
        </article>
        <article>
            <strong>Medicamentos con stock bajo</strong>
            <h2>{{ $medicamentosStockBajo->count() }}</h2>
            <a href="{{ route('medicamentos.index') }}">Ver catálogo →</a>
        </article>
    </div>

    @if ($lotesPorVencer->isNotEmpty())
        <h2>Alertas de Vencimiento Próximo (≤ {{ $diasAlerta }} días)</h2>
        <table>
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>Lote</th>
                    <th>Vencimiento</th>
                    <th>Stock Actual</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lotesPorVencer as $lote)
                    <tr>
                        <td>{{ $lote->medicamento->nombre_comercial }}</td>
                        <td><strong>{{ $lote->numero_lote }}</strong></td>
                        <td><mark>{{ $lote->fecha_vencimiento->format('d/m/Y') }}</mark></td>
                        <td>{{ $lote->cantidad_actual }} und.</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($medicamentosStockBajo->isNotEmpty())
        <h2>Alertas de Stock Mínimo</h2>
        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Medicamento</th>
                    <th>Stock Vigente</th>
                    <th>Stock Mínimo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($medicamentosStockBajo as $med)
                    <tr>
                        <td>{{ $med->codigo_interno }}</td>
                        <td>{{ $med->nombre_comercial }}</td>
                        <td><mark>{{ (int) ($med->stock_vigente ?? 0) }} und.</mark></td>
                        <td>{{ $med->stock_minimo }} und.</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection