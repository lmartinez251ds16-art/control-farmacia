@extends('layouts.app')

@section('titulo', 'Nueva Dispensación')

@section('contenido')
    <h1>Registrar dispensación</h1>

    @if ($errors->any())
        <article>
            <strong>Corrige los siguientes errores antes de registrar:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </article>
    @endif

    <form method="POST" action="{{ route('dispensaciones.store') }}" novalidate>
        @csrf

        <label>Cliente (opcional para venta libre)
            <select name="cliente_id">
                <option value="">-- Público general / Sin cliente registrado --</option>
                @foreach ($clientes as $cli)
                    <option value="{{ $cli->id }}" @selected(old('cliente_id') == $cli->id)>
                        {{ $cli->tipo_documento }} {{ $cli->numero_documento }} — {{ $cli->apellidos }}, {{ $cli->nombres }}
                    </option>
                @endforeach
            </select>
        </label>

        <h3>Medicamentos a dispensar (Asignación automática FEFO)</h3>
        <table>
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>Stock Disp.</th>
                    <th>Precio Unit.</th>
                    <th>Cantidad</th>
                    <th>Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="tabla-items">
                @php
                    $itemsAntiguos = old('items', [['medicamento_id' => '', 'cantidad' => 1]]);
                @endphp
                @foreach ($itemsAntiguos as $i => $item)
                    <tr class="fila-item">
                        <td>
                            <select name="items[{{ $i }}][medicamento_id]" class="select-med" required>
                                <option value="" data-precio="0" data-stock="0" data-condicion="libre">Selecciona...</option>
                                @foreach ($medicamentos as $med)
                                    <option value="{{ $med->id }}"
                                            data-precio="{{ $med->precio_venta }}"
                                            data-stock="{{ (int) ($med->stock_disponible ?? 0) }}"
                                            data-condicion="{{ $med->esControlado() ? 'controlado' : $med->condicion_venta }}"
                                            @selected(($item['medicamento_id'] ?? '') == $med->id)>
                                        {{ $med->codigo_interno }} — {{ $med->nombre_comercial }} ({{ $med->presentacion }})
                                        @if ($med->esControlado()) [CONTROLADO]
                                        @elseif ($med->condicion_venta === 'receta') [RECETA]
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="celda-stock">0</td>
                        <td class="celda-precio">S/ 0.00</td>
                        <td>
                            <input type="number" name="items[{{ $i }}][cantidad]" class="input-cant"
                                   min="1" value="{{ $item['cantidad'] ?? 1 }}" required>
                        </td>
                        <td class="celda-subtotal">S/ 0.00</td>
                        <td><button type="button" class="secondary outline btn-quitar">✕</button></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">
                        <button type="button" id="btn-agregar-fila" class="secondary">+ Agregar otro medicamento</button>
                    </td>
                    <td colspan="2"><strong>Total: S/ <span id="total-general">0.00</span></strong></td>
                </tr>
            </tfoot>
        </table>

        <details open>
            <summary><strong>Datos de Receta Médica</strong> (obligatorio si incluye medicamentos con receta o controlados)</summary>
            <div class="grid">
                <label>Número de receta
                    <input type="text" name="numero_receta" maxlength="50" value="{{ old('numero_receta') }}">
                </label>
                <label>Fecha de emisión
                    <input type="date" name="fecha_receta" max="{{ now()->format('Y-m-d') }}" value="{{ old('fecha_receta') }}">
                </label>
            </div>
            <div class="grid">
                <label>Nombre del médico prescriptor
                    <input type="text" name="medico_nombre" maxlength="120" value="{{ old('medico_nombre') }}">
                </label>
                <label>Código CMP
                    <input type="text" name="medico_cmp" maxlength="20" value="{{ old('medico_cmp') }}">
                </label>
            </div>
        </details>

        <details open>
            <summary><strong>Datos de Receta Especial</strong> (obligatorio para estupefacientes / psicotrópicos controlados)</summary>
            <div class="grid">
                <label>N° Receta Especial
                    <input type="text" name="receta_especial_numero" maxlength="50" value="{{ old('receta_especial_numero') }}">
                </label>
                <label>DNI del paciente (8 dígitos)
                    <input type="text" name="paciente_dni" maxlength="8" value="{{ old('paciente_dni') }}">
                </label>
                <label>Nombres completos del paciente
                    <input type="text" name="paciente_nombres" maxlength="150" value="{{ old('paciente_nombres') }}">
                </label>
            </div>
            <div class="grid">
                <label>
                    <input type="checkbox" name="receta_retenida" value="1" @checked(old('receta_retenida'))>
                    Receta especial retenida en farmacia
                </label>
                <label>Referencia de archivo físico
                    <input type="text" name="referencia_archivo_receta" maxlength="100"
                           placeholder="Ej. Archivador Controlados 2026 - Folio 14"
                           value="{{ old('referencia_archivo_receta') }}">
                </label>
            </div>
        </details>

        <button type="submit">Confirmar y registrar dispensación</button>
        <a href="{{ route('dispensaciones.index') }}" role="button" class="secondary">Cancelar</a>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tbody = document.getElementById('tabla-items');
            const btnAgregar = document.getElementById('btn-agregar-fila');
            const totalSpan = document.getElementById('total-general');

            function recalcular() {
                let total = 0;
                tbody.querySelectorAll('.fila-item').forEach((fila, index) => {
                    const select = fila.querySelector('.select-med');
                    const inputCant = fila.querySelector('.input-cant');
                    select.name = `items[${index}][medicamento_id]`;
                    inputCant.name = `items[${index}][cantidad]`;

                    const opt = select.options[select.selectedIndex];
                    const precio = parseFloat(opt?.dataset.precio || 0);
                    const stock = parseInt(opt?.dataset.stock || 0, 10);
                    const cant = parseInt(inputCant.value || 0, 10);
                    const sub = precio * (cant > 0 ? cant : 0);

                    fila.querySelector('.celda-stock').textContent = stock;
                    fila.querySelector('.celda-precio').textContent = `S/ ${precio.toFixed(2)}`;
                    fila.querySelector('.celda-subtotal').textContent = `S/ ${sub.toFixed(2)}`;
                    total += sub;
                });
                totalSpan.textContent = total.toFixed(2);
            }

            btnAgregar.addEventListener('click', () => {
                const primera = tbody.querySelector('.fila-item');
                const nueva = primera.cloneNode(true);
                nueva.querySelector('.select-med').value = '';
                nueva.querySelector('.input-cant').value = 1;
                tbody.appendChild(nueva);
                recalcular();
            });

            tbody.addEventListener('click', (e) => {
                if (e.target.classList.contains('btn-quitar')) {
                    const filas = tbody.querySelectorAll('.fila-item');
                    if (filas.length > 1) {
                        e.target.closest('.fila-item').remove();
                        recalcular();
                    }
                }
            });

            tbody.addEventListener('change', recalcular);
            tbody.addEventListener('input', recalcular);
            recalcular();
        });
    </script>
@endsection