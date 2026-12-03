@csrf
<div class="grid">
    <label>RUC (11 dígitos)
        <input type="text" name="ruc" maxlength="11" value="{{ old('ruc', $proveedor->ruc ?? '') }}"
               @error('ruc') aria-invalid="true" @enderror>
        @error('ruc') <small>{{ $message }}</small> @enderror
    </label>

    <label>Razón social
        <input type="text" name="razon_social" value="{{ old('razon_social', $proveedor->razon_social ?? '') }}"
               @error('razon_social') aria-invalid="true" @enderror>
        @error('razon_social') <small>{{ $message }}</small> @enderror
    </label>
</div>

<div class="grid">
    <label>Teléfono
        <input type="text" name="telefono" maxlength="15" value="{{ old('telefono', $proveedor->telefono ?? '') }}">
    </label>

    <label>Dirección
        <input type="text" name="direccion" maxlength="200" value="{{ old('direccion', $proveedor->direccion ?? '') }}">
    </label>
</div>

<label>
    <input type="checkbox" name="activo" value="1"
           @checked(old('activo', $proveedor->activo ?? true))>
    Proveedor activo
</label>