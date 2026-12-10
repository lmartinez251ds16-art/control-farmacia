@extends('layouts.app')

@section('titulo', 'Configuración del Establecimiento')

@section('contenido')
    <h1>Configuración del Establecimiento Farmacéutico</h1>

    <form method="POST" action="{{ route('configuracion.update') }}" novalidate>
        @csrf
        @method('PUT')

        <div class="grid">
            <label>Nombre comercial de la farmacia / botica
                <input type="text" name="nombre_farmacia" maxlength="150"
                       value="{{ old('nombre_farmacia', $config['nombre_farmacia']) }}" required>
                @error('nombre_farmacia') <small>{{ $message }}</small> @enderror
            </label>
            <label>RUC (11 dígitos)
                <input type="text" name="ruc_farmacia" maxlength="11"
                       value="{{ old('ruc_farmacia', $config['ruc_farmacia']) }}" required>
                @error('ruc_farmacia') <small>{{ $message }}</small> @enderror
            </label>
        </div>

        <label>Dirección del establecimiento
            <input type="text" name="direccion_farmacia" maxlength="200"
                   value="{{ old('direccion_farmacia', $config['direccion_farmacia']) }}" required>
            @error('direccion_farmacia') <small>{{ $message }}</small> @enderror
        </label>

        <div class="grid">
            <label>Químico Farmacéutico Regente
                <input type="text" name="quimico_regente" maxlength="120"
                       value="{{ old('quimico_regente', $config['quimico_regente']) }}" required>
                @error('quimico_regente') <small>{{ $message }}</small> @enderror
            </label>
            <label>N° Colegiatura CQFP
                <input type="text" name="cqfp_regente" maxlength="30"
                       value="{{ old('cqfp_regente', $config['cqfp_regente']) }}" required>
                @error('cqfp_regente') <small>{{ $message }}</small> @enderror
            </label>
            <label>Días de anticipación para alerta de vencimiento
                <input type="number" name="dias_alerta_vencimiento" min="1" max="365"
                       value="{{ old('dias_alerta_vencimiento', $config['dias_alerta_vencimiento']) }}" required>
                @error('dias_alerta_vencimiento') <small>{{ $message }}</small> @enderror
            </label>
        </div>

        <button type="submit">Guardar configuración</button>
    </form>
@endsection