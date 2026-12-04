@extends('layouts.app')

@section('titulo', 'Ingreso de Lote')

@section('contenido')
    <h1>Registrar ingreso de lote</h1>

    <form method="POST" action="{{ route('lotes.store') }}" novalidate>
        @csrf

        <div class="grid">
            <label>Medicamento
                <select name="medicamento_id" @error('medicamento_id') aria-invalid="true" @enderror>
                    <option value="">Selecciona un medicamento...</option>
                    @foreach ($medicamentos as $med)
                        <option value="{{ $med->id }}" @selected(old('medicamento_id') == $med->id)>
                            {{ $med->codigo_interno }} — {{ $med->nombre_comercial }} ({{ $med->presentacion }})
                            @if ($med->esControlado()) [CONTROLADO] @endif
                        </option>
                    @endforeach
                </select>
                @error('medicamento_id') <small>{{ $message }}</small> @enderror
            </label>

            <label>Proveedor
                <select name="proveedor_id" @error('proveedor_id') aria-invalid="true" @enderror>
                    <option value="">Selecciona un proveedor...</option>
                    @foreach ($proveedores as $prov)
                        <option value="{{ $prov->id }}" @selected(old('proveedor_id') == $prov->id)>
                            {{ $prov->ruc }} — {{ $prov->razon_social }}
                        </option>
                    @endforeach
                </select>
                @error('proveedor_id') <small>{{ $message }}</small> @enderror
            </label>
        </div>

        <div class="grid">
            <label>Número de lote
                <input type="text" name="numero_lote" maxlength="50" value="{{ old('numero_lote') }}"
                       @error('numero_lote') aria-invalid="true" @enderror>
                @error('numero_lote') <small>{{ $message }}</small> @enderror
            </label>

            <label>Fecha de vencimiento
                <input type="date" name="fecha_vencimiento" min="{{ now()->addDay()->format('Y-m-d') }}"
                       value="{{ old('fecha_vencimiento') }}"
                       @error('fecha_vencimiento') aria-invalid="true" @enderror>
                @error('fecha_vencimiento') <small>{{ $message }}</small> @enderror
            </label>
        </div>

        <div class="grid">
            <label>Cantidad inicial (unidades)
                <input type="number" name="cantidad_inicial" min="1" value="{{ old('cantidad_inicial') }}"
                       @error('cantidad_inicial') aria-invalid="true" @enderror>
                @error('cantidad_inicial') <small>{{ $message }}</small> @enderror
            </label>

            <label>Precio de compra unitario (S/)
                <input type="number" name="precio_compra" step="0.01" min="0" value="{{ old('precio_compra') }}"
                       @error('precio_compra') aria-invalid="true" @enderror>
                @error('precio_compra') <small>{{ $message }}</small> @enderror
            </label>

            <label>Comprobante del proveedor (Factura / Guía)
                <input type="text" name="comprobante_proveedor" maxlength="50" value="{{ old('comprobante_proveedor') }}"
                       placeholder="Ej. F001-00452"
                       @error('comprobante_proveedor') aria-invalid="true" @enderror>
                @error('comprobante_proveedor') <small>{{ $message }}</small> @enderror
            </label>
        </div>

        <button type="submit">Registrar ingreso</button>
        <a href="{{ route('lotes.index') }}" role="button" class="secondary">Cancelar</a>
    </form>
@endsection