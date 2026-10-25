@php
    $fecha = fn (?string $valor, bool $conHora = false) => $valor ? \Carbon\Carbon::parse($valor)->timezone(config('app.timezone'))->format($conHora ? 'd/m/Y H:i' : 'd/m/Y') : '—';
    $equipo = $datos ? trim(implode(' ', array_filter([$datos['equipo']['tipo'] ?? null, $datos['equipo']['marca'] ?? null, $datos['equipo']['modelo'] ?? null]))) : '';
    $historial = $datos['historial'] ?? [];
    $ultimo = count($historial) - 1;
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $datos ? 'Orden '.$datos['numero'].' · MORANSOFT' : 'Seguimiento · MORANSOFT' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500&family=IBM+Plex+Sans:wght@400;600&family=Source+Serif+4:wght@600&display=swap">
    <style>
        :root {
            --bg: #090a0c; --surface: #121418; --border: #2a2e36; --border-strong: #646b77;
            --ink: #f4f5f7; --ink-muted: #a3a9b3; --accent: #2898d8; --accent-soft: #0f2b3d;
            --violet: #a599c7; --ok: #4cc38a; --warn: #e3a92f; --danger: #f0736b;
            color-scheme: dark;
        }
        @media (prefers-color-scheme: light) {
            :root {
                --bg: #f4f6f8; --surface: #ffffff; --border: #d3d9e0; --border-strong: #6b7480;
                --ink: #0e1116; --ink-muted: #4a525d; --accent: #0a6ea6; --accent-soft: #e3f1fa;
                --violet: #5b4f7a; --ok: #12704a; --warn: #8a5a00; --danger: #b3261e;
                color-scheme: light;
            }
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 400 16px/24px 'IBM Plex Sans', system-ui, sans-serif; }
        main { max-width: 480px; margin: 0 auto; padding: 24px 16px 48px; }
        .marca { display: flex; flex-direction: column; align-items: center; gap: 12px; margin-bottom: 24px; }
        .marca .logo { background: #090a0c; border-radius: 20px; padding: 16px 24px; }
        .marca img { display: block; height: 72px; width: auto; max-width: 100%; }
        .marca span { font: 600 28px/32px 'Source Serif 4', Georgia, serif; letter-spacing: .01em; }
        .tarjeta { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 16px; margin-bottom: 16px; }
        .codigo { font: 500 14px/20px 'IBM Plex Mono', ui-monospace, monospace; color: var(--ink-muted); }
        h1 { font: 600 22px/28px 'Source Serif 4', Georgia, serif; margin: 4px 0 12px; }
        h2 { font: 600 18px/24px 'IBM Plex Sans', system-ui, sans-serif; margin: 24px 0 16px; }
        .equipo { font-weight: 600; font-size: 18px; margin: 0 0 12px; }
        .insignia { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; border: 1px solid currentColor; background: var(--surface); font: 600 13px/16px 'IBM Plex Sans', system-ui, sans-serif; letter-spacing: .04em; }
        .insignia::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
        .e-RECIBIDO { color: var(--ink-muted); } .e-EN_DIAGNOSTICO { color: var(--accent); } .e-ESPERANDO_APROBACION { color: var(--warn); }
        .e-EN_REPARACION { color: var(--violet); } .e-LISTO, .e-ENTREGADO { color: var(--ok); } .e-CANCELADO { color: var(--danger); }
        .datos { display: flex; justify-content: space-between; gap: 16px; padding: 4px 0; font-size: 14px; line-height: 20px; }
        .datos dt { color: var(--ink-muted); } .datos dd { margin: 0; }
        ol { list-style: none; margin: 0; padding: 0; }
        li { display: grid; grid-template-columns: 24px 1fr; gap: 12px; position: relative; padding-bottom: 16px; }
        li::before { content: ""; position: absolute; left: 11px; top: 24px; bottom: 0; width: 2px; background: var(--border-strong); }
        li:last-child { padding-bottom: 0; } li:last-child::before { display: none; }
        .p { width: 24px; height: 24px; border-radius: 50%; border: 2px solid var(--accent); background: var(--accent); }
        li.actual .p { background: var(--accent-soft); box-shadow: 0 0 0 4px var(--accent-soft); }
        li .t { font-weight: 600; } li .c { font-size: 12px; line-height: 16px; color: var(--ink-muted); }
        .vacio { text-align: center; padding: 48px 0; }
        .app { font-size: 14px; line-height: 20px; color: var(--ink-muted); text-align: center; margin-top: 24px; }
    </style>
</head>
<body>
<main>
    <div class="marca">
        <div class="logo"><img src="{{ asset('img/moransoft-simbolo.png') }}" alt="Logo de MORANSOFT"></div>
        <span>MORANSOFT</span>
    </div>

    @if ($datos)
        <div class="tarjeta">
            <div class="codigo">{{ $datos['numero'] }}</div>
            <p class="equipo">{{ $equipo !== '' ? $equipo : 'Equipo' }}</p>
            <h1>{{ $datos['estado_texto'] }}</h1>
            <span class="insignia e-{{ $datos['estado'] }}">{{ $datos['estado_texto'] }}</span>
        </div>

        <dl class="tarjeta" style="margin-top:0">
            <div class="datos"><dt>Recibido el</dt><dd>{{ $fecha($datos['recibido_el']) }}</dd></div>
            @if (! in_array($datos['estado'], ['ENTREGADO', 'CANCELADO'], true))
                <div class="datos"><dt>Fecha estimada</dt><dd>{{ $fecha($datos['fecha_estimada']) }}</dd></div>
            @endif
            @if ($datos['entregado_el'])
                <div class="datos"><dt>Entregado el</dt><dd>{{ $fecha($datos['entregado_el']) }}</dd></div>
            @endif
            @if ($datos['garantia_hasta'])
                <div class="datos"><dt>Garantía hasta</dt><dd>{{ $fecha($datos['garantia_hasta']) }}</dd></div>
            @endif
        </dl>

        <h2>Avance</h2>
        <ol>
            @foreach ($historial as $i => $cambio)
                <li class="{{ $i === $ultimo ? 'actual' : '' }}">
                    <span class="p"></span>
                    <div><div class="t">{{ $cambio['estado_texto'] }}</div><div class="c">{{ $fecha($cambio['fecha'], true) }}</div></div>
                </li>
            @endforeach
        </ol>

        <p class="app">Con la app de MORANSOFT puede ver todas sus reparaciones en un solo lugar.</p>
    @else
        <div class="vacio">
            <h1>No encontramos esa orden</h1>
            <p class="codigo" style="font-family: 'IBM Plex Sans', system-ui, sans-serif">Revise que el código esté completo o escanee otra vez el QR de su comprobante.</p>
        </div>
    @endif
</main>
</body>
</html>
