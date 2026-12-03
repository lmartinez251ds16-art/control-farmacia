@csrf
<label>Nombre de la categoría
    <input type="text" name="nombre" value="{{ old('nombre', $categoria->nombre ?? '') }}"
           @error('nombre') aria-invalid="true" @enderror>
    @error('nombre') <small>{{ $message }}</small> @enderror
</label>

<label>
    <input type="checkbox" name="activo" value="1"
           @checked(old('activo', $categoria->activo ?? true))>
    Categoría activa
</label>