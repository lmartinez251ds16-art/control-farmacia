<!-- resources/views/layouts/app.blade.php -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Inicio') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <style>
        .aviso-ok       { border-left: 6px solid #2f7d52; }
        .aviso-error    { border-left: 6px solid #b3261e; }
        .acciones       { display: flex; gap: 1rem; align-items: center; }
        .estado-activo   { background: #e6f2ea; color: #2f7d52; }
        .estado-inactivo { background: #f6e3e3; color: #b3261e; }
        nav form   { margin: 0; }
        nav button { margin: 0; padding: .35rem .9rem; }
    </style>
</head>
<body>
    <header class="container">
        <nav>
            <ul><li><strong>{{ config('app.name') }}</strong></li></ul>

            @auth
                <ul>
            <li><a href="{{ route('inicio') }}">Inicio</a></li>
            <li><a href="{{ route('medicamentos.index') }}">Medicamentos</a></li>
            <li><a href="{{ route('lotes.index') }}">Lotes</a></li>
            <li><a href="{{ route('lotes.index') }}">Lotes</a></li>
<li><a href="{{ route('libro-control.index') }}">Libro de Control</a></li>
            <li><a href="{{ route('clientes.index') }}">Clientes</a></li>
            <li><a href="{{ route('dispensaciones.index') }}">Dispensaciones</a></li>
            @if (auth()->user()->tieneRol('administrador'))
                <li><a href="{{ route('categorias.index') }}">Categorías</a></li>
                <li><a href="{{ route('proveedores.index') }}">Proveedores</a></li>
                <li><a href="{{ route('usuarios.index') }}">Usuarios</a></li>
            @endif
            <li><a href="{{ route('balances.index') }}">Balances</a></li>
            @if (auth()->user()->tieneRol('administrador'))
                <li><a href="{{ route('configuracion.edit') }}">Configuración</a></li>
                <li><a href="{{ route('auditoria.index') }}">Auditoría</a></li>
            @endif
        </ul>
                <ul>
                    <li>
                        <small>
                            {{ auth()->user()->name }} · {{ auth()->user()->nombreRol() }}
                            @if (auth()->user()->esRegente()) (Regente) @endif
                        </small>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="secondary outline">Salir</button>
                        </form>
                    </li>
                </ul>
            @endauth
        </nav>
    </header>

    <main class="container">
        @if (session('ok'))
            <article class="aviso-ok">{{ session('ok') }}</article>
        @endif
        @if (session('error'))
            <article class="aviso-error">{{ session('error') }}</article>
        @endif

        @yield('contenido')
    </main>
    <footer class="container">
        <small>DSI406 · Tecnología Backend · IES Túpac Amaru</small>
    </footer>
</body>
</html>