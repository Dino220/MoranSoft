@php
    $totCot = round($cierres->sum('cotizado'), 2);
    $totFin = round($cierres->sum('final'), 2);
    $totCosto = round($cierres->sum('costo'), 2);
    $tasa = $respondidas > 0 ? round($aceptadas / $respondidas * 100) : null;
    $consulta = ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'sucursal' => $sucursalId];
@endphp
<x-app-layout titulo="Reportes">
    <x-slot name="header">Reportes</x-slot>
    <x-slot name="acciones">
        <a href="{{ route('reportes.cierres-csv', $consulta) }}" class="btn-secundario">Descargar cierres (CSV)</a>
    </x-slot>
    <div class="mb-4 flex justify-end"><x-filtro-sucursal :sucursales="$sucursales" :actual="$sucursalId" /></div>


    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <input type="hidden" name="sucursal" value="{{ $sucursalId }}">
        <div><label for="desde" class="etiqueta">Desde</label><input id="desde" type="date" name="desde" value="{{ $desde->toDateString() }}" class="campo w-44"></div>
        <div><label for="hasta" class="etiqueta">Hasta</label><input id="hasta" type="date" name="hasta" value="{{ $hasta->toDateString() }}" class="campo w-44"></div>
        <button class="btn-marca">Ver reporte</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="panel tarjeta border-t-4 border-t-acento p-5"><p class="text-sm font-semibold text-plomo-600">Órdenes ingresadas</p><p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">{{ $ingresadas }}</p></div>
        <div class="panel tarjeta border-t-4 border-t-exito p-5"><p class="text-sm font-semibold text-plomo-600">Órdenes entregadas</p><p class="mt-2 font-display text-3xl font-semibold text-exito tabular-nums">{{ $entregadas }}</p></div>
        <div class="panel tarjeta border-t-4 border-t-marca p-5"><p class="text-sm font-semibold text-plomo-600">Cobrado</p><p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">${{ number_format($cobrado, 2) }}</p></div>
        <div class="panel tarjeta border-t-4 border-t-alerta p-5"><p class="text-sm font-semibold text-plomo-600">Cotizaciones aceptadas</p><p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">{{ $tasa !== null ? $tasa.'%' : '—' }}</p><p class="mt-1 text-sm text-plomo-600">{{ $aceptadas }} de {{ $respondidas }} respondidas</p></div>
    </div>

    <section class="panel mt-6">
        <h2 class="border-b border-borde px-5 py-3 font-semibold">Cotizado frente al cierre real</h2>
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th scope="col">Orden</th><th scope="col" class="num">Cotizado</th><th scope="col" class="num">Cobrado</th><th scope="col" class="num">Diferencia</th><th scope="col" class="num">Costo real</th><th scope="col" class="num">Margen</th></tr></thead>
                <tbody>
                    @forelse ($cierres as $c)
                        @php $dif = round($c['final'] - $c['cotizado'], 2); $margen = round($c['final'] - $c['costo'], 2); @endphp
                        <tr>
                            <td><a href="{{ route('ordenes.show', $c['orden']->id) }}" class="font-mono text-sm font-medium text-acento-oscuro hover:underline">{{ $c['orden']->numero }}</a></td>
                            <td class="num">${{ number_format($c['cotizado'], 2) }}</td>
                            <td class="num">${{ number_format($c['final'], 2) }}</td>
                            <td @class(['num font-semibold', 'text-exito' => $dif <= 0, 'text-[#8a5a00]' => $dif > 0])>{{ $dif > 0 ? '▲ +' : ($dif < 0 ? '▼ ' : '') }}${{ number_format($dif, 2) }}</td>
                            <td class="num">${{ number_format($c['costo'], 2) }}</td>
                            <td @class(['num font-semibold', 'text-exito' => $margen >= 0, 'text-peligro' => $margen < 0])>${{ number_format($margen, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-tinta-suave">No hay trabajos entregados con cotización en estas fechas.</td></tr>
                    @endforelse
                </tbody>
                @if ($cierres->isNotEmpty())
                    <tfoot><tr class="bg-plomo-100 font-semibold"><td class="px-4 py-3">Total</td><td class="num px-4">${{ number_format($totCot, 2) }}</td><td class="num px-4">${{ number_format($totFin, 2) }}</td><td class="num px-4">${{ number_format($totFin - $totCot, 2) }}</td><td class="num px-4">${{ number_format($totCosto, 2) }}</td><td class="num px-4">${{ number_format($totFin - $totCosto, 2) }}</td></tr></tfoot>
                @endif
            </table>
        </div>
    </section>

    <section class="panel mt-6">
        <h2 class="border-b border-borde px-5 py-3 font-semibold">Tiempo trabajado por técnico</h2>
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th scope="col">Técnico</th><th scope="col" class="num">Sesiones</th><th scope="col" class="num">Horas</th><th scope="col" class="num">Costo de mano de obra</th></tr></thead>
                <tbody>
                    @forelse ($tecnicos as $t)
                        <tr><td>{{ $t['nombre'] }}</td><td class="num">{{ $t['sesiones'] }}</td><td class="num">{{ intdiv($t['minutos'], 60) }} h {{ $t['minutos'] % 60 }} min</td><td class="num">${{ number_format($t['costo'], 2) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="py-10 text-center text-tinta-suave">No hay tiempo registrado en estas fechas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
