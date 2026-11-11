@php
    $dinero = fn ($v) => '$'.number_format((float) $v, 2);
    $equipo = $cotizacion->equipo;
    $descripcion = trim(($equipo?->modelo?->marca?->nombre ?? '').' '.($equipo?->modelo?->nombre ?? '').($equipo?->pulgadas ? ' '.$equipo->pulgadas.'"' : ''));
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cotización {{ $cotizacion->numero }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #111; font: 14px/1.45 system-ui, 'Segoe UI', Arial, sans-serif; }
        .hoja { max-width: 190mm; margin: 0 auto; padding: 8mm; }
        header { display: flex; justify-content: space-between; gap: 16px; border-bottom: 3px solid #0C4A6E; padding-bottom: 10px; margin-bottom: 16px; }
        h1 { margin: 0; font: 700 22px/1.2 Georgia, serif; color: #0C4A6E; }
        .chico { font-size: 12px; color: #444; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .cod { font: 600 17px/1.2 ui-monospace, Consolas, monospace; }
        dl { margin: 0 0 16px; display: grid; grid-template-columns: 32mm 1fr; gap: 3px 10px; }
        dt { color: #444; } dd { margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { padding: 7px 8px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #F1F5F9; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; }
        th.num, td.num { text-align: right; }
        .totales { margin-left: auto; width: 70mm; }
        .totales div { display: flex; justify-content: space-between; padding: 3px 0; }
        .totales .total { border-top: 2px solid #0C4A6E; margin-top: 4px; padding-top: 6px; font-size: 17px; font-weight: 700; }
        .nota { margin-top: 22px; font-size: 12px; color: #444; }
        .firmas { display: flex; gap: 30px; margin-top: 40px; }
        .firmas div { flex: 1; border-top: 1px solid #111; padding-top: 4px; text-align: center; font-size: 12px; }
        .acciones { max-width: 190mm; margin: 12px auto; padding: 0 8mm; display: flex; gap: 8px; }
        .acciones button, .acciones a { font: inherit; padding: 8px 16px; cursor: pointer; }
        @media print { .acciones { display: none; } .hoja { padding: 0; } }
    </style>
</head>
<body>
<div class="acciones">
    <button type="button" onclick="window.print()">Imprimir o guardar como PDF</button>
    <a href="{{ route('cotizaciones.show', $cotizacion->id) }}">Volver</a>
</div>
<div class="hoja">
    <header>
        <div>
            <h1>{{ $taller->nombre }}</h1>
            <p class="chico">
                {{ $cotizacion->sucursal->nombre ?? '' }}@if ($taller->telefono) · Tel. {{ $taller->telefono }}@endif<br>
                @if ($taller->direccion){{ $taller->direccion }}@endif
            </p>
        </div>
        <div class="num">
            <div class="chico">COTIZACIÓN</div>
            <div class="cod">{{ $cotizacion->numero }}</div>
            <div class="chico">{{ $cotizacion->created_at?->format('d/m/Y') }}</div>
        </div>
    </header>

    <dl>
        <dt>Cliente</dt><dd>{{ trim(($cotizacion->cliente->nombres ?? '').' '.($cotizacion->cliente->apellidos ?? '')) }}</dd>
        @if ($descripcion)<dt>Equipo</dt><dd>{{ $descripcion }}</dd>@endif
        @if ($cotizacion->validez_hasta)<dt>Válida hasta</dt><dd>{{ $cotizacion->validez_hasta->format('d/m/Y') }}</dd>@endif
    </dl>

    <table>
        <thead><tr><th>Descripción</th><th class="num">Cant.</th><th class="num">P. unitario</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
            @foreach ($lineas as $l)
                <tr>
                    <td>{{ $l['descripcion'] }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format($l['cantidad'], 2), '0'), '.') }}</td>
                    <td class="num">{{ $dinero($l['unitario']) }}</td>
                    <td class="num">{{ $dinero($l['subtotal']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totales">
        <div><span>Subtotal</span><span>{{ $dinero($cotizacion->subtotal) }}</span></div>
        <div><span>IVA</span><span>{{ $dinero($cotizacion->iva) }}</span></div>
        <div class="total"><span>Total</span><span>{{ $dinero($cotizacion->total) }}</span></div>
    </div>

    @php $condicionesCliente = $cotizacion->condiciones ?? ($taller->configuracion['cotizacion_condiciones'] ?? null); @endphp
    @if ($cotizacion->referencia)<p class="nota"><strong>Referencia:</strong> {{ $cotizacion->referencia }}</p>@endif
    @if ($condicionesCliente)<p class="nota"><strong>Condiciones:</strong><br>{!! nl2br(e($condicionesCliente)) !!}</p>@endif
    @if ($cotizacion->garantia_dias !== null || $cotizacion->forma_pago)
        <p class="nota">@if ($cotizacion->garantia_dias !== null)<strong>Garantía:</strong> {{ $cotizacion->garantia_dias }} días @endif @if ($cotizacion->forma_pago)<strong>Forma de pago:</strong> {{ $cotizacion->forma_pago }}@endif</p>
    @endif

    @if ($cotizacion->observaciones)
        <p class="nota"><strong>Observaciones:</strong> {!! nl2br(e($cotizacion->observaciones)) !!}</p>
    @endif

    <p class="nota">Esta cotización es un presupuesto informativo y no constituye factura. El valor final puede variar si durante la reparación se encuentran fallas adicionales, que se consultarán con usted antes de continuar.</p>

    <div class="firmas"><div>Aprobado por el cliente</div><div>{{ $taller->nombre }}</div></div>
</div>
</body>
</html>
