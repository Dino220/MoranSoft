@php
    $dinero = fn ($v) => '$'.number_format((float) $v, 2);
    $cliente = $cotizacion->cliente;
    $equipo = $cotizacion->equipo;
    $descripcionEquipo = trim(($equipo?->modelo?->marca?->nombre ?? '').' '.($equipo?->modelo?->nombre ?? '').($equipo?->pulgadas ? ' '.$equipo->pulgadas.'"' : ''));
    $fecha = $cotizacion->created_at?->timezone(config('app.timezone'))->format('d/m/Y');
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $cotizacion->numero }}</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #222; }
        table { border-collapse: collapse; width: 100%; }
        .gris { background: #ececec; }
        .claro { background: #f6f6f6; }
        .tit { font-size: 15px; font-weight: bold; }
        .negrita { font-weight: bold; }
        .der { text-align: right; }
        .centro { text-align: center; }
        .caja td { padding: 3px 8px; }
        .items th { background: #ececec; padding: 5px 6px; font-size: 9.5px; }
        .items td { padding: 6px; border-bottom: 1px solid #ddd; vertical-align: top; }
        .tot td { padding: 5px 8px; }
        .tot .e { background: #ececec; }
        .peq { font-size: 9px; color: #444; }
    </style>
</head>
<body>
<table>
    <tr>
        <td style="width:50%; vertical-align:top;">
            @if ($logo)
                <img src="{{ $logo }}" alt="Logo" style="max-height:90px; max-width:230px;">
            @else
                <div class="tit">{{ $taller->nombre }}</div>
            @endif
            <table class="gris caja" style="margin-top:10px;">
                <tr><td><span class="negrita">Nombre comercial:</span> {{ $taller->nombre }}</td></tr>
                @if ($taller->razon_social)
                    <tr><td><span class="negrita">Razón social:</span> {{ $taller->razon_social }}</td></tr>
                @endif
                @if ($taller->ruc)
                    <tr><td><span class="negrita">RUC/CI:</span> {{ $taller->ruc }}</td></tr>
                @endif
                @if ($taller->direccion)
                    <tr><td><span class="negrita">Dirección:</span> {{ $taller->direccion }}</td></tr>
                @endif
                @if ($taller->email)
                    <tr><td><span class="negrita">Correo:</span> {{ $taller->email }}</td></tr>
                @endif
                @if ($taller->telefono)
                    <tr><td><span class="negrita">Teléfono:</span> {{ $taller->telefono }}</td></tr>
                @endif
            </table>
        </td>
        <td style="width:50%; vertical-align:top; padding-left:14px;">
            <table class="gris" style="margin-bottom:0;">
                <tr>
                    <td class="tit" style="padding:8px;">COTIZACIÓN:</td>
                    <td class="tit der" style="padding:8px;">No. {{ $cotizacion->numero }}</td>
                </tr>
            </table>
            <table class="gris caja">
                <tr><td><span class="negrita">Cliente:</span><br>{{ trim(($cliente->nombres ?? '').' '.($cliente->apellidos ?? '')) }}</td></tr>
                <tr><td><span class="negrita">CI/RUC:</span><br>{{ $cliente->identificacion ?? '' }}</td></tr>
                @if ($cliente?->direccion)
                    <tr><td><span class="negrita">Dirección:</span><br>{{ $cliente->direccion }}</td></tr>
                @endif
                <tr><td><span class="negrita">Teléfono:</span><br>{{ $cliente->celular ?? $cliente->telefono ?? '' }}</td></tr>
                @if ($descripcionEquipo !== '')
                    <tr><td><span class="negrita">Equipo:</span><br>{{ $descripcionEquipo }}</td></tr>
                @endif
                <tr><td><span class="negrita">Fecha emisión:</span><br>{{ $fecha }}
                    @if ($cotizacion->validez_hasta)
                        &nbsp;·&nbsp; <span class="negrita">Válida hasta:</span> {{ $cotizacion->validez_hasta->format('d/m/Y') }}
                    @endif
                </td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="items" style="margin-top:22px;">
    <thead>
        <tr>
            <th style="width:4%; text-align:left;">#</th>
            <th style="text-align:left;">Descripción</th>
            <th style="width:11%;" class="der">Cantidad</th>
            <th style="width:14%;" class="der">Precio</th>
            <th style="width:14%;" class="der">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($lineas as $i => $l)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $l['descripcion'] }}</td>
                <td class="der">{{ rtrim(rtrim(number_format($l['cantidad'], 2), '0'), '.') }}</td>
                <td class="der">{{ $dinero($l['unitario']) }}</td>
                <td class="der">{{ $dinero($l['subtotal']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table style="margin-top:22px;">
    <tr>
        <td style="width:58%; vertical-align:top;">
            <table class="claro caja">
                <tr><td colspan="2" class="negrita" style="padding:6px 8px;">Información adicional</td></tr>
                @if ($condiciones)
                    <tr><td class="negrita" style="width:24%; vertical-align:top;">Condiciones:</td><td>{!! nl2br(e($condiciones)) !!}</td></tr>
                @endif
                @if ($cotizacion->referencia)
                    <tr><td class="negrita">Referencia:</td><td>{{ $cotizacion->referencia }}</td></tr>
                @endif
                @if ($cotizacion->garantia_dias !== null)
                    <tr><td class="negrita">Garantía:</td><td>{{ $cotizacion->garantia_dias }} días</td></tr>
                @endif
                @if ($cotizacion->forma_pago)
                    <tr><td class="negrita">Forma de pago:</td><td>{{ $cotizacion->forma_pago }}</td></tr>
                @endif
                @if ($cotizacion->observaciones)
                    <tr><td class="negrita" style="vertical-align:top;">Observaciones:</td><td>{!! nl2br(e($cotizacion->observaciones)) !!}</td></tr>
                @endif
            </table>
        </td>
        <td style="width:4%;"></td>
        <td style="vertical-align:top;">
            <table class="tot">
                <tr><td class="e">Descuento:</td><td class="der claro">{{ $dinero($descuento) }}</td></tr>
                @foreach ($totales['subtotales'] as $tarifa => $monto)
                    <tr><td class="e">Subtotal {{ $tarifa }}%:</td><td class="der claro">{{ $dinero($monto) }}</td></tr>
                @endforeach
                @foreach ($totales['ivas'] as $tarifa => $monto)
                    <tr><td class="e">IVA {{ $tarifa }}%:</td><td class="der claro">{{ $dinero($monto) }}</td></tr>
                @endforeach
                <tr><td class="e negrita">Total:</td><td class="der claro negrita">{{ $dinero($totales['total']) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<p class="peq" style="margin-top:20px;">Esta cotización es un presupuesto y no constituye factura. El valor final puede variar si durante la reparación se encuentran fallas adicionales, que se consultarán con usted antes de continuar.</p>
<p style="margin-top:30px;">Atentamente,<br><span class="negrita">{{ $taller->nombre }}</span></p>
</body>
</html>
