@csrf
<div class="grid">
    <label>Nombre completo
        <input type="text" name="name" value="{{ old('name', $usuario->name ?? '') }}"
               @error('name') aria-invalid="true" @enderror>
        @error('name') <small>{{ $message }}</small> @enderror
    </label>

    <label>DNI (8 dígitos)
        <input type="text" name="dni" maxlength="8" value="{{ old('dni', $usuario->dni ?? '') }}"
               @error('dni') aria-invalid="true" @enderror>
        @error('dni') <small>{{ $message }}</small> @enderror
    </label>
</div>

<div class="grid">
    <label>Correo electrónico
        <input type="email" name="email" value="{{ old('email', $usuario->email ?? '') }}"
               @error('email') aria-invalid="true" @enderror>
        @error('email') <small>{{ $message }}</small> @enderror
    </label>

    <label>Rol en el sistema
        @php $esMismoUsuario = isset($usuario) && $usuario->id === auth()->id(); @endphp
        <select name="rol" @disabled($esMismoUsuario)>
            @foreach (\App\Models\User::ROLES as $clave => $etiqueta)
                <option value="{{ $clave }}"
                    @selected(old('rol', $usuario->rol ?? 'tecnico_farmacia') === $clave)>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
        @if ($esMismoUsuario)
            <input type="hidden" name="rol" value="{{ $usuario->rol }}">
            <small>No puedes cambiar tu propio rol.</small>
        @endif
        @error('rol') <small>{{ $message }}</small> @enderror
    </label>
</div>

<div class="grid">
    <label>Contraseña @isset($usuario)<small>(déjala en blanco para conservarla)</small>@endisset
        <input type="password" name="password"
               @error('password') aria-invalid="true" @enderror>
        @error('password') <small>{{ $message }}</small> @enderror
    </label>

    <label>Confirmar contraseña
        <input type="password" name="password_confirmation">
    </label>
</div>

<fieldset>
    <label>
        <input type="checkbox" name="permiso_regente" value="1"
               @checked(old('permiso_regente', $usuario->permiso_regente ?? false))>
        <strong>Permiso de Químico Farmacéutico Regente</strong> (autoriza medicamentos controlados — solo aplica si el rol es Administrador)
    </label>

    <label>
        <input type="checkbox" name="activo" value="1"
               @checked(old('activo', $usuario->activo ?? true))
               @disabled($esMismoUsuario)>
        Cuenta activa (puede iniciar sesión)
    </label>
</fieldset>