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
        @php
            $perdidas = $cierres->filter(fn ($c) => $c['final'] - $c['costo'] < 0);
            $absorbido = $perdidas->sum(fn ($c) => $c['costo'] - $c['final']);
        @endphp
        @if ($perdidas->isNotEmpty())
            <p class="border-b border-borde bg-peligro/5 px-5 py-3 text-sm text-peligro">
                <b>Absorbido por el taller:</b> ${{ number_format($absorbido, 2) }} en {{ $perdidas->count() }} {{ $perdidas->count() === 1 ? 'trabajo que costó' : 'trabajos que costaron' }} más de lo cobrado. Revise el precio de esos servicios en Costeo.
            </p>
        @endif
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

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="panel p-5">
            <h2 class="font-semibold">Tiempo promedio de reparación</h2>
            @if ($tiempoPromedio['dias'] !== null)
                <p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">{{ rtrim(rtrim(number_format($tiempoPromedio['dias'], 1), '0'), '.') }} días</p>
                <p class="text-sm text-plomo-600">de ingreso a entrega, en {{ $tiempoPromedio['ordenes'] }} orden(es) entregada(s).</p>
            @else
                <p class="mt-2 text-sm text-tinta-suave">Aún no hay órdenes entregadas en estas fechas.</p>
            @endif
        </section>
        <section class="panel p-5">
            <h2 class="font-semibold">Servicios más frecuentes</h2>
            <ul class="mt-2 space-y-1 text-sm">
                @forelse ($serviciosFrecuentes as $f)<li class="flex justify-between gap-2"><span>{{ $f->descripcion }}</span><span class="font-mono">{{ $f->veces }}×</span></li>
                @empty<li class="text-tinta-suave">Sin servicios cobrados en estas fechas.</li>@endforelse
            </ul>
        </section>
        <section class="panel p-5">
            <h2 class="font-semibold">Repuestos más usados</h2>
            <ul class="mt-2 space-y-1 text-sm">
                @forelse ($repuestosUsados as $r)<li class="flex justify-between gap-2"><span>{{ $r->nombre }}</span><span class="font-mono">{{ rtrim(rtrim(number_format((float) $r->total, 2), '0'), '.') }} {{ $r->unidad }}</span></li>
                @empty<li class="text-tinta-suave">Sin repuestos despachados en estas fechas.</li>@endforelse
            </ul>
        </section>
    </div>

    <section class="panel mt-6">
        <h2 class="border-b border-borde px-5 py-3 font-semibold">Tiempo muerto de los técnicos</h2>
        <p class="px-5 pt-3 text-sm text-tinta-suave">Jornada de {{ $tiempoMuerto['jornada'] }} h × {{ $tiempoMuerto['dias'] }} día(s) hábiles. Las horas cargadas a órdenes son <strong>costo</strong> de mano de obra; las horas sin cargar son <strong>gasto</strong> del taller.</p>
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th scope="col">Técnico</th><th scope="col" class="num">Horas de jornada</th><th scope="col" class="num">Cargadas a órdenes</th><th scope="col" class="num">Tiempo muerto</th><th scope="col" class="num">Gasto por tiempo muerto</th></tr></thead>
                <tbody>
                    @forelse ($tiempoMuerto['filas'] as $f)
                        <tr><td>{{ $f['nombre'] }}</td><td class="num">{{ $f['disponibles'] }} h</td><td class="num">{{ $f['trabajadas'] }} h</td><td class="num">{{ $f['muertas'] }} h</td><td class="num">${{ number_format($f['gasto'], 2) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-tinta-suave">No hay técnicos activos.</td></tr>
                    @endforelse
                </tbody>
                @if ($tiempoMuerto['filas']->isNotEmpty())<tfoot><tr><td colspan="4" class="num px-4 py-2 font-semibold">Total gasto por tiempo muerto</td><td class="num px-4 py-2 font-semibold">${{ number_format($tiempoMuerto['gasto'], 2) }}</td></tr></tfoot>@endif
            </table>
        </div>
    </section>
</x-app-layout>
