@php
    $cliente = $orden->cliente;
    $equipo = $orden->equipo;
    $modelo = $equipo?->modelo;
    $tipo = $modelo?->tipoEquipo?->nombre;
    $marca = $modelo?->marca?->nombre;
    $descripcion = trim(implode(' ', array_filter([$tipo, $marca, $modelo?->nombre])));
    $ivaPorcentaje = (float) ($lineas->max('iva_porcentaje') ?? 0);
    $logo = $taller->logoUrl();
    $dinero = fn ($valor) => '$'.number_format((float) $valor, 2);
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante de ingreso {{ $orden->numero }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #111; font: 12.5px/1.4 system-ui, 'Segoe UI', Arial, sans-serif; }
        .hoja { max-width: 190mm; margin: 0 auto; padding: 6mm; }
        .cabecera { display: grid; grid-template-columns: 1fr auto 1fr; gap: 12px; align-items: center; padding-bottom: 8px; border-bottom: 2px solid #111; }
        .marca img { max-height: 22mm; max-width: 60mm; object-fit: contain; display: block; }
        .marca h1 { margin: 0; font: 700 18px/1.2 Georgia, 'Times New Roman', serif; }
        .marca p { margin: 2px 0 0; color: #444; font-size: 11.5px; }
        .qr { text-align: center; }
        .qr svg { width: 30mm; height: 30mm; display: block; margin: 0 auto; background: #fff; }
        .qr small { display: block; font-size: 10px; color: #444; margin-top: 2px; }
        .sedes { text-align: right; font-size: 11.5px; }
        .sedes b { display: block; }
        .titulo { display: flex; justify-content: space-between; align-items: center; margin: 10px 0; padding: 7px 12px; background: #2b2f36; color: #fff; border-radius: 4px; }
        .titulo strong { font-size: 15px; letter-spacing: .02em; }
        h2 { margin: 12px 0 5px; font-size: 12px; text-transform: uppercase; letter-spacing: .07em; color: #333; }
        .rejilla { display: grid; grid-template-columns: 1fr 1fr; gap: 3px 18px; }
        .rejilla div { display: flex; gap: 6px; }
        .rejilla .ancho { grid-column: 1 / -1; }
        .rejilla span:first-child { color: #555; white-space: nowrap; }
        .caja { border: 1px solid #111; border-radius: 4px; padding: 7px 10px; min-height: 22mm; white-space: pre-line; }
        .aviso { margin-top: 5px; font-weight: 600; font-size: 11.5px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { background: #2b2f36; color: #fff; text-align: left; padding: 5px 8px; }
        td { padding: 5px 8px; border-bottom: 1px solid #ccc; }
        .der { text-align: right; }
        .totales { margin: 6px 0 0 auto; width: 62mm; font-size: 12.5px; }
        .totales div { display: flex; justify-content: space-between; padding: 2px 0; }
        .totales .fuerte { border-top: 1px solid #111; margin-top: 3px; padding-top: 4px; font-weight: 700; }
        .nota { margin-top: 12px; font-size: 10.5px; color: #333; line-height: 1.45; }
        .nota p { margin: 0 0 3px; }
        .firmas { display: grid; grid-template-columns: repeat(3, 1fr); gap: 26px; margin-top: 34px; }
        .firmas div { border-top: 1px solid #111; padding-top: 4px; text-align: center; font-size: 11.5px; }
        .acciones { max-width: 190mm; margin: 12px auto; padding: 0 6mm; }
        .acciones button { font: inherit; padding: 8px 16px; cursor: pointer; }
        @media print { .acciones { display: none; } .hoja { padding: 0; } }
    </style>
</head>
<body>
<div class="acciones"><button type="button" onclick="window.print()">Imprimir</button></div>
<div class="hoja">
    <div class="cabecera">
        <div class="marca">
            @if ($logo)<img src="{{ $logo }}" alt="Logo de {{ $taller->nombre }}">@endif
            <h1>{{ $taller->nombre }}</h1>
            @if ($taller->ruc)<p>RUC {{ $taller->ruc }}</p>@endif
        </div>
        <div class="qr">
            {!! $qr !!}
            <small>Escanee para seguir su reparación</small>
        </div>
        <div class="sedes">
            @foreach ($sucursales as $sede)
                <b>{{ $sede->es_matriz ? 'Matriz' : $sede->nombre }}</b>
                {{ $sede->direccion }}@if ($sede->telefono)<br>Tel: {{ $sede->telefono }}@endif
                <br>
            @endforeach
        </div>
    </div>

    <div class="titulo">
        <strong>ORDEN DE SERVICIO {{ $orden->numero }}</strong>
        <span>Fecha: {{ $orden->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
    </div>

    <h2>Información del cliente</h2>
    <div class="rejilla">
        <div><span>Nombres:</span><span>{{ $cliente?->nombres }}</span></div>
        <div><span>Apellidos:</span><span>{{ $cliente?->apellidos }}</span></div>
        <div><span>Cédula / RUC:</span><span>{{ $cliente?->identificacion }}</span></div>
        <div><span>Teléfono:</span><span>{{ $cliente?->celular ?? $cliente?->telefono }}</span></div>
        <div><span>Dirección:</span><span>{{ $cliente?->direccion }}</span></div>
        <div><span>Ciudad:</span><span>{{ $cliente?->ciudad }}</span></div>
        <div><span>Correo:</span><span>{{ $cliente?->email }}</span></div>
        <div><span>Registrado por:</span><span>{{ $registradoPor ? trim($registradoPor->nombres.' '.$registradoPor->apellidos) : '' }}</span></div>
    </div>

    <h2>Equipo</h2>
    <div class="rejilla">
        <div><span>Equipo:</span><span>{{ $tipo ?? 'Sin detalle' }}</span></div>
        <div><span>Marca:</span><span>{{ $marca }}</span></div>
        <div><span>Modelo:</span><span>{{ $modelo?->nombre }}</span></div>
        <div><span>Serie (S/N):</span><span>{{ $equipo?->serie }}</span></div>
        @if ($equipo?->pulgadas)<div><span>Pulgadas:</span><span>{{ $equipo->pulgadas }}"</span></div>@endif
        @if ($equipo?->color)<div><span>Color:</span><span>{{ $equipo->color }}</span></div>@endif
    </div>

    <h2>Observación de ingreso</h2>
    <div class="caja">{{ $orden->falla_reportada }}@if ($orden->observaciones_recepcion){{ "\n" }}Estado al recibir: {{ $orden->observaciones_recepcion }}@endif</div>
    <p class="aviso">☐ El cliente acepta el riesgo de encendido o de pérdida de información.</p>

    <h2>Detalle de la reparación</h2>
    <table>
        <thead><tr><th>Descripción</th><th class="der" style="width:18mm">Cant.</th><th class="der" style="width:26mm">Valor</th></tr></thead>
        <tbody>
            @forelse ($lineas as $linea)
                <tr><td>{{ $linea->descripcion }}</td><td class="der">{{ rtrim(rtrim(number_format((float) $linea->cantidad, 2), '0'), '.') }}</td><td class="der">{{ $dinero($linea->subtotal) }}</td></tr>
            @empty
                <tr><td colspan="3" style="height:16mm;color:#777">Por definir después de la revisión. El taller informará el valor antes de reparar.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="totales">
        <div><span>Subtotal</span><span>{{ $dinero($orden->subtotal) }}</span></div>
        <div><span>IVA {{ rtrim(rtrim(number_format($ivaPorcentaje, 2), '0'), '.') }}%</span><span>{{ $dinero($orden->iva) }}</span></div>
        <div class="fuerte"><span>Total a pagar</span><span>{{ $dinero($orden->total) }}</span></div>
        <div><span>Abono</span><span>{{ $dinero($abono) }}</span></div>
        <div><span>Saldo</span><span>{{ $dinero(max(0, (float) $orden->total - $abono)) }}</span></div>
    </div>

    <div class="nota">
        <p><b>Nota:</b> Todo chequeo o diagnóstico será cobrado, aunque el cliente decida no continuar con la reparación. Si se requieren repuestos adicionales, se le informará antes y deberán ser autorizados por usted.</p>
        <p>El equipo se revisa en su presencia antes de ser abierto. Revise que todo funcione correctamente antes de retirarlo.</p>
        <p>Garantía de {{ $condiciones['garantia_dias'] }} días sobre la falla reparada, válida solo con este comprobante. No cubre manipulación por el usuario, golpes, humedad, líquidos, descargas eléctricas ni cargadores genéricos.</p>
        <p><b>Retirar el equipo antes de {{ $condiciones['dias_retiro'] }} días</b> desde la fecha de ingreso. Pasado ese tiempo el taller no se hace responsable y se cobrará bodegaje de {{ $dinero($condiciones['bodegaje']) }} por día.</p>
        <p>Este es el único comprobante para retirar su equipo. Con el código <b>{{ $orden->codigoCortoLegible() }}</b> puede ver el avance en la app o escaneando el QR.</p>
        <p>Cliente: acepto las condiciones en que fue recibido mi equipo y me hago voluntariamente responsable de asumir los costos de reparación o revisión.</p>
        <p>Documento interno del taller. No es una factura ni un comprobante tributario.</p>
    </div>

    <div class="firmas">
        <div>Entrega (cliente)</div>
        <div>Recibe (taller)</div>
        <div>Retira</div>
    </div>
</div>
</body>
</html>
