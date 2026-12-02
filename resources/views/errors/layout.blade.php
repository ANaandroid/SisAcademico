<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('codigo') · Académico IESTP-ESPINAR</title>
    <style>
        :root { --azul: #1565C0; --texto: #222; --suave: #667; --fondo: #F4F6F9; --tarjeta: #fff; --borde: #DDE2E8; }
        @media (prefers-color-scheme: dark) { :root { --texto: #E6E8EB; --suave: #A0A8B4; --fondo: #15181D; --tarjeta: #1F242B; --borde: #343B45; } }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--fondo); color: var(--texto); }
        main { max-width: 480px; margin: 12vh auto 0; padding: 0 16px; }
        .tarjeta { background: var(--tarjeta); border: 1px solid var(--borde); border-radius: 10px; overflow: hidden; }
        header { background: var(--azul); color: #fff; padding: 12px 18px; font-weight: 600; }
        .cuerpo { padding: 22px 18px; }
        .codigo { font-size: 2.6rem; font-weight: 700; color: var(--azul); margin: 0; line-height: 1; }
        h1 { font-size: 1.2rem; margin: 10px 0 6px; }
        p { color: var(--suave); margin: 0 0 18px; }
        a.boton { display: inline-block; background: var(--azul); color: #fff; text-decoration: none; padding: 8px 16px; border-radius: 6px; }
    </style>
</head>
<body>
<main>
    <div class="tarjeta">
        <header>IESTP «ESPINAR» · Sistema académico</header>
        <div class="cuerpo">
            <p class="codigo">@yield('codigo')</p>
            <h1>@yield('titulo')</h1>
            <p>@yield('mensaje')</p>
            <a class="boton" href="{{ url('/dashboard') }}">Volver al inicio</a>
        </div>
    </div>
</main>
</body>
</html>
