@php
    $tarjetas = [
        'agotado' => ['Agotado', 'border-t-peligro', 'text-peligro', 'Sin existencias'],
        'alerta' => ['En alerta', 'border-t-alerta', 'text-[#8a5a00]', 'En o bajo el mínimo'],
        'pronto' => ['Pronto a reabastecer', 'border-t-cielo', 'text-marca', 'Cerca del mínimo'],
    ];
    $etiquetas = ['agotado' => 'Agotado', 'alerta' => 'Alerta', 'pronto' => 'Pronto'];
    $clases = [
        'agotado' => 'border-peligro/40 bg-peligro/10 text-peligro',
        'alerta' => 'border-alerta/50 bg-alerta/15 text-[#8a5a00]',
        'pronto' => 'border-cielo/40 bg-cielo/10 text-marca',
    ];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp
<x-app-layout titulo="Qué falta comprar">
    <x-slot name="header">Qué falta comprar</x-slot>
    @if (auth()->user()->tienePermiso('compras.registrar'))
        <x-slot name="acciones"><a href="{{ route('compras.create') }}" class="btn-primario brilla">Registrar compra</a></x-slot>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ($tarjetas as $clave => $t)
            <a href="{{ route('reabastecimiento.index', array_filter(['estado' => $estado === $clave ? null : $clave, 'sucursal' => $sucursalId])) }}"
               @class(['panel tarjeta block border-t-4 p-5', $t[1], 'ring-2 ring-marca' => $estado === $clave])>
                <p class="text-sm text-tinta-suave">{{ $t[0] }}</p>
                <p class="font-display text-3xl font-semibold {{ $t[2] }}">{{ $resumen[$clave] }}</p>
                <p class="text-xs text-tinta-suave">{{ $t[3] }}</p>
            </a>
        @endforeach
    </div>

    <p class="mt-4 text-sm text-plomo-600">Inversión estimada para reponer lo agotado y en alerta: <b class="tabular-nums text-marca">${{ number_format($resumen['valor'], 2) }}</b> <span class="text-xs">(según el último costo de compra)</span></p>

    <form method="GET" class="mb-4 mt-4 flex flex-wrap items-end gap-3">
        @if ($estado)<input type="hidden" name="estado" value="{{ $estado }}">@endif
        <div>
            <label for="sucursal" class="etiqueta">Sucursal</label>
            <select id="sucursal" name="sucursal" class="campo" onchange="this.form.submit()">
                <option value="">Todas</option>
                @foreach ($sucursales as $s)<option value="{{ $s->id }}" @selected($sucursalId === $s->id)>{{ $s->nombre }}</option>@endforeach
            </select>
        </div>
        @if ($estado || $sucursalId)<a href="{{ route('reabastecimiento.index') }}" class="btn-secundario">Quitar filtros</a>@endif
    </form>

    @forelse ($grupos as $grupo)
        <section class="panel mb-5 overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-plomo-200 bg-plomo-50 px-4 py-3">
                <h2 class="font-display text-lg font-semibold text-marca">{{ $grupo['proveedor'] ?? 'Sin proveedor definido' }}</h2>
                <p class="text-sm text-plomo-600">{{ $grupo['filas']->count() }} productos · pedido estimado <b class="tabular-nums">${{ number_format($grupo['valor'], 2) }}</b></p>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase text-plomo-600">
                        <tr><th class="px-4 py-2">Producto</th><th class="px-2">Sucursal</th><th class="px-2">Estado</th><th class="px-2 text-right">Stock</th><th class="px-2 text-right">Mínimo</th><th class="px-2 text-right">Pedir</th><th class="px-2 text-right">Costo</th><th class="px-4 text-right">Valor</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($grupo['filas'] as $f)
                            <tr class="border-t border-plomo-100">
                                <td class="px-4 py-2"><span class="font-mono text-xs text-plomo-600">{{ $f['codigo'] }}</span> {{ $f['producto'] }}</td>
                                <td class="px-2">{{ $f['sucursal'] }}</td>
                                <td class="px-2"><span class="insignia {{ $clases[$f['estado']] }}">{{ $etiquetas[$f['estado']] }}</span></td>
                                <td class="px-2 text-right tabular-nums">{{ $num($f['stock']) }}</td>
                                <td class="px-2 text-right tabular-nums">{{ $num($f['minimo']) }}</td>
                                <td class="px-2 text-right font-semibold tabular-nums">{{ $num($f['sugerida']) }}</td>
                                <td class="px-2 text-right tabular-nums">{{ $f['costo'] === null ? '—' : '$'.number_format($f['costo'], 2) }}</td>
                                <td class="px-4 text-right tabular-nums">{{ $f['valor'] === null ? '—' : '$'.number_format($f['valor'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <div class="panel p-8 text-center text-exito">✓ Todo el inventario está sobre su mínimo. No hay nada por comprar.</div>
    @endforelse
</x-app-layout>
