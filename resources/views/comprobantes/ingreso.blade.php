@php
    $cliente = $orden->cliente;
    $equipo = $orden->equipo;
    $modelo = $equipo?->modelo;
    $descripcion = trim(implode(' ', array_filter([$modelo?->tipoEquipo?->nombre, $modelo?->marca?->nombre, $modelo?->nombre])));
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante de ingreso {{ $orden->numero }}</title>
    <style>
        @page { size: A5; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #000; font: 14px/1.4 system-ui, 'Segoe UI', Arial, sans-serif; }
        .hoja { max-width: 148mm; margin: 0 auto; padding: 8mm; }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px; }
        h1 { margin: 0; font: 600 20px/1.2 Georgia, 'Times New Roman', serif; letter-spacing: .02em; }
        h2 { margin: 0 0 4px; font-size: 13px; text-transform: uppercase; letter-spacing: .06em; }
        .chico { font-size: 12px; color: #333; }
        .num { font: 600 16px/1.2 ui-monospace, Consolas, monospace; text-align: right; }
        section { margin-bottom: 12px; }
        dl { margin: 0; display: grid; grid-template-columns: 34mm 1fr; gap: 2px 8px; }
        dt { color: #333; } dd { margin: 0; }
        .qr { display: flex; gap: 16px; align-items: center; border: 1px solid #000; border-radius: 8px; padding: 10px; }
        .qr svg { width: 38mm; height: 38mm; flex: none; display: block; background: #fff; }
        .qr strong { display: block; font-size: 15px; margin-bottom: 4px; }
        .corto { font: 600 20px/1.2 ui-monospace, Consolas, monospace; letter-spacing: .1em; margin: 6px 0; }
        .firmas { display: flex; gap: 24px; margin-top: 28px; }
        .firmas div { flex: 1; border-top: 1px solid #000; padding-top: 4px; text-align: center; font-size: 12px; }
        .nota { margin-top: 16px; font-size: 11px; color: #333; }
        .acciones { max-width: 148mm; margin: 12px auto; padding: 0 8mm; }
        .acciones button { font: inherit; padding: 8px 16px; cursor: pointer; }
        @media print { .acciones { display: none; } .hoja { padding: 0; } }
    </style>
</head>
<body>
<div class="acciones"><button type="button" onclick="window.print()">Imprimir</button></div>
<div class="hoja">
    <header>
        <div>
            <h1>{{ $taller?->nombre ?? 'MORANSOFT' }}</h1>
            <div class="chico">{{ $orden->sucursal?->nombre }}@if ($orden->sucursal?->direccion) · {{ $orden->sucursal->direccion }}@endif</div>
            @if ($orden->sucursal?->telefono)<div class="chico">Tel. {{ $orden->sucursal->telefono }}</div>@endif
        </div>
        <div>
            <div class="chico" style="text-align:right">Comprobante de ingreso</div>
            <div class="num">{{ $orden->numero }}</div>
            <div class="chico" style="text-align:right">{{ $orden->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</div>
        </div>
    </header>

    <section>
        <h2>Cliente</h2>
        <dl>
            <dt>Nombre</dt><dd>{{ trim($cliente?->nombres.' '.$cliente?->apellidos) }}</dd>
            <dt>Identificación</dt><dd>{{ $cliente?->identificacion }}</dd>
            <dt>Contacto</dt><dd>{{ $cliente?->celular ?? $cliente?->telefono }}</dd>
        </dl>
    </section>

    <section>
        <h2>Equipo</h2>
        <dl>
            <dt>Equipo</dt><dd>{{ $descripcion !== '' ? $descripcion : 'Sin detalle' }}</dd>
            @if ($equipo?->serie)<dt>Serie</dt><dd>{{ $equipo->serie }}</dd>@endif
            @if ($equipo?->pulgadas)<dt>Pulgadas</dt><dd>{{ $equipo->pulgadas }}"</dd>@endif
            <dt>Falla reportada</dt><dd>{{ $orden->falla_reportada }}</dd>
            @if ($orden->observaciones_recepcion)<dt>Estado al recibir</dt><dd>{{ $orden->observaciones_recepcion }}</dd>@endif
        </dl>
    </section>

    <section class="qr">
        {!! $qr !!}
        <div>
            <strong>Escanee para seguir su reparación</strong>
            <div class="chico">Con la cámara del teléfono o con la app de MORANSOFT.</div>
            <div class="corto">{{ $orden->codigoCortoLegible() }}</div>
            <div class="chico">Si no puede escanear, escriba este código en la app.</div>
        </div>
    </section>

    <div class="firmas">
        <div>Recibido por (taller)</div>
        <div>Cliente</div>
    </div>

    <p class="nota">Documento interno del taller. No es una factura ni un comprobante tributario. Conserve este comprobante.</p>
</div>
</body>
</html>
