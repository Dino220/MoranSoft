@php
    $nombre = trim(auth()->user()->nombres);
    $segmentos = [
        'RECIBIDO' => '#94A3B8', 'EN_DIAGNOSTICO' => '#38BDF8', 'ESPERANDO_APROBACION' => '#F2A900',
        'EN_REPARACION' => '#0C4A6E', 'LISTO' => '#2E7D32',
    ];
    $totalSegmentos = max(1, collect($segmentos)->keys()->sum(fn ($k) => (int) ($porEstado[$k] ?? 0)));
@endphp
<x-app-layout titulo="Panel">
    <x-slot name="header">Panel</x-slot>
    <div class="mb-4 flex justify-end"><x-filtro-sucursal :sucursales="$sucursales" :actual="$sucursalId" /></div>


    <section class="relative overflow-hidden rounded-lg bg-marca-oscuro p-6 text-white sm:p-8">
        <div class="fondo-rejilla absolute inset-0" aria-hidden="true"></div>
        <div class="anillo -right-10 top-1/2 h-64 w-64 -translate-y-1/2" aria-hidden="true"></div>
        <div class="relative z-10 max-w-xl">
            <h2 class="font-display text-2xl font-semibold sm:text-3xl">Hola, {{ $nombre }}</h2>
            <p class="mt-2 text-lg text-cielo-suave">
                @if ($activas > 0)
                    Hay {{ $activas }} {{ $activas === 1 ? 'orden' : 'órdenes' }} en el taller{{ ($porEstado['LISTO'] ?? 0) > 0 ? ' y '.($porEstado['LISTO']).' lista(s) para retirar' : '' }}.
                @else
                    No hay órdenes activas en este momento.
                @endif
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('ordenes.index') }}" class="btn-cielo">Ver órdenes</a>
                <a href="{{ route('cotizaciones.index') }}" class="btn border border-white/50 text-white hover:bg-white/10">Ver cotizaciones</a>
            </div>
        </div>
        <div class="barras-prueba barras-vivas absolute inset-x-0 bottom-0 h-2" aria-hidden="true"></div>
    </section>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="panel tarjeta border-t-4 border-t-acento p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-plomo-600">Órdenes en el taller</p>
                <span class="icono flex h-10 w-10 items-center justify-center rounded-full bg-cielo-suave text-acento"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25A2.25 2.25 0 015.25 3h13.5A2.25 2.25 0 0121 5.25z"/></svg></span>
            </div>
            <p class="mt-2 font-display text-4xl font-semibold text-marca tabular-nums">{{ $activas }}</p>
        </div>
        <div class="panel tarjeta border-t-4 border-t-exito p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-plomo-600">Listas para retirar</p>
                <span class="icono flex h-10 w-10 items-center justify-center rounded-full bg-exito/10 text-exito"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
            </div>
            <p class="mt-2 font-display text-4xl font-semibold text-exito tabular-nums">{{ $porEstado['LISTO'] ?? 0 }}</p>
        </div>
        <div class="panel tarjeta border-t-4 border-t-alerta p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-plomo-600">Esperando aprobación</p>
                <span class="icono flex h-10 w-10 items-center justify-center rounded-full bg-alerta/15 text-[#8a5a00]"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
            </div>
            <p class="mt-2 font-display text-4xl font-semibold text-marca tabular-nums">{{ $porEstado['ESPERANDO_APROBACION'] ?? 0 }}</p>
        </div>
        <a href="{{ route('cotizaciones.index', ['estado' => 'BORRADOR']) }}" class="panel tarjeta block border-t-4 border-t-plomo-600 p-5 transition-colors hover:border-acento">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold text-plomo-600">Cotizaciones en borrador</p>
                <span class="icono flex h-10 w-10 items-center justify-center rounded-full bg-plomo-100 text-plomo-700"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg></span>
            </div>
            <p class="mt-2 font-display text-4xl font-semibold text-marca tabular-nums">{{ $cotizacionesBorrador }}</p>
            @if ($cotizacionesPorAutorizar > 0)
                <p class="mt-2 text-sm font-semibold text-[#8a5a00]">{{ $cotizacionesPorAutorizar }} con precio bajo el mínimo</p>
            @endif
        </a>
    </div>

    <section class="panel mt-6 overflow-hidden" aria-labelledby="t-presupuesto">
        <div class="relative overflow-hidden bg-plomo-900 px-5 py-4 text-white">
            <div class="fondo-rejilla absolute inset-0 opacity-30" aria-hidden="true"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="t-presupuesto" class="font-display text-lg font-semibold">Presupuesto vs. cierre real</h2>
                    <p class="text-sm text-plomo-300">Lo que se cotizó, lo que se cobró al cerrar y lo que costó hacerlo (repuestos y mano de obra).</p>
                </div>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-white/50 bg-marca"></span>Cotizado</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-exito"></span><span class="h-3 w-3 -ml-1 rounded-sm bg-alerta"></span>Cierre: dentro / sobre lo cotizado</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-plomo-400"></span>Costo real</li>
                </ul>
            </div>
        </div>

        @if ($cierres->isEmpty())
            <div class="flex flex-col items-center gap-3 px-5 py-12 text-center">
                <div class="flex h-20 items-end gap-2" aria-hidden="true">
                    <span class="w-6 rounded-t bg-marca/80" style="height: 100%"></span><span class="w-6 rounded-t bg-cielo" style="height: 80%"></span><span class="w-6 rounded-t bg-plomo-400" style="height: 45%"></span>
                </div>
                <p class="font-semibold text-marca">Aún no hay trabajos cerrados con cotización</p>
                <p class="max-w-md text-sm text-plomo-600">Cuando se entregue una orden que nació de una cotización aprobada, aquí verá cuánto se presupuestó y cómo terminó.</p>
            </div>
        @else
            <div class="grid lg:grid-cols-[1fr_18rem]">
                <div class="space-y-6 p-5">
                    @foreach ($cierres as $c)
                        @php
                            $dentro = $c['final'] <= $c['cotizado'] + 0.01;
                            $dif = round($c['final'] - $c['cotizado'], 2);
                            $max = $resumen['maximo'];
                            $barras = [['Cotizado', $c['cotizado'], 'bg-marca'], ['Cierre', $c['final'], $dentro ? 'bg-exito' : 'bg-alerta'], ['Costo real', $c['costo'], 'bg-plomo-400']];
                        @endphp
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <a href="{{ route('ordenes.show', $c['orden']->id) }}" class="font-mono font-semibold text-acento-oscuro hover:underline">{{ $c['orden']->numero }}</a>
                                <span @class(['insignia', 'border-exito/40 bg-exito/10 text-exito' => $dentro, 'border-alerta/50 bg-alerta/15 text-[#8a5a00]' => ! $dentro])>
                                    {{ $dentro ? '✓ Dentro del presupuesto' : '▲ Sobre lo cotizado' }}
                                    <span class="tabular-nums">({{ $dif > 0 ? '+' : '' }}${{ number_format($dif, 2) }})</span>
                                </span>
                            </div>
                            @foreach ($barras as $k => $b)
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="w-20 shrink-0 text-xs text-plomo-600">{{ $b[0] }}</span>
                                    <div class="h-4 flex-1 overflow-hidden rounded bg-plomo-100">
                                        <div class="crece h-4 rounded {{ $b[2] }}" style="width: {{ max(2, round($b[1] / $max * 100, 1)) }}%; animation-delay: {{ $loop->parent->index * 0.12 + $k * 0.08 }}s"></div>
                                    </div>
                                    <span class="w-24 shrink-0 text-right text-sm font-semibold tabular-nums">${{ number_format($b[1], 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <aside class="border-t border-borde bg-plomo-50 p-5 lg:border-l lg:border-t-0">
                    <p class="text-sm font-semibold text-plomo-600">Cerrados dentro del presupuesto</p>
                    <div class="relative mx-auto mt-3 h-36 w-36">
                        <svg viewBox="0 0 36 36" class="h-full w-full -rotate-90" role="img" aria-label="{{ $resumen['dentro'] }} de {{ $resumen['trabajos'] }} trabajos dentro del presupuesto">
                            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#E2E8F0" stroke-width="4"/>
                            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#2E7D32" stroke-width="4" stroke-linecap="round" stroke-dasharray="{{ $resumen['porcentaje_dentro'] }} 100" class="crece-aro"/>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="font-display text-3xl font-semibold text-marca tabular-nums">{{ $resumen['porcentaje_dentro'] }}%</span>
                            <span class="text-xs text-plomo-600">{{ $resumen['dentro'] }} de {{ $resumen['trabajos'] }}</span>
                        </div>
                    </div>
                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between gap-2"><dt class="text-plomo-600">Total cotizado</dt><dd class="font-semibold tabular-nums">${{ number_format($resumen['cotizado'], 2) }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-plomo-600">Total cobrado</dt><dd class="font-semibold tabular-nums">${{ number_format($resumen['final'], 2) }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-plomo-600">Costo real</dt><dd class="font-semibold tabular-nums">${{ number_format($resumen['costo'], 2) }}</dd></div>
                        <div class="flex justify-between gap-2 border-t border-borde pt-3"><dt class="font-semibold">Margen</dt><dd class="font-display text-lg font-semibold tabular-nums {{ $resumen['margen'] >= 0 ? 'text-exito' : 'text-peligro' }}">${{ number_format($resumen['margen'], 2) }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-plomo-600">Diferencia con lo cotizado</dt><dd class="font-semibold tabular-nums {{ $resumen['desvio'] <= 0 ? 'text-exito' : 'text-[#8a5a00]' }}">{{ $resumen['desvio'] > 0 ? '+' : '' }}${{ number_format($resumen['desvio'], 2) }}</dd></div>
                    </dl>
                </aside>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="panel tarjeta border-t-4 border-t-exito p-5">
            <p class="text-sm font-semibold text-plomo-600">Cobrado este mes</p>
            <p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">${{ number_format($semanas['mes'], 2) }}</p>
        </div>
        <div class="panel tarjeta border-t-4 border-t-acento p-5">
            <p class="text-sm font-semibold text-plomo-600">Cotizaciones aceptadas</p>
            <p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">{{ $aprobacion['tasa'] !== null ? $aprobacion['tasa'].'%' : '—' }}</p>
            <p class="mt-1 text-sm text-plomo-600">{{ $aprobacion['aceptadas'] }} de {{ $aprobacion['emitidas'] }} respondidas · {{ $aprobacion['pendientes'] }} sin respuesta</p>
        </div>
        <div class="panel tarjeta border-t-4 border-t-alerta p-5">
            <p class="text-sm font-semibold text-plomo-600">Por autorizar</p>
            <p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">{{ $cotizacionesPorAutorizar }}</p>
            <p class="mt-1 text-sm text-plomo-600">cotizaciones con precio bajo el mínimo</p>
        </div>
        @if ($stockBajo !== null)
            <a href="{{ route('inventario.index', ['semaforo' => 'amarillo']) }}" class="panel tarjeta block border-t-4 border-t-peligro p-5">
                <p class="text-sm font-semibold text-plomo-600">Repuestos con stock bajo</p>
                <p class="mt-2 font-display text-3xl font-semibold text-marca tabular-nums">{{ $stockBajo }}</p>
                <p class="mt-1 text-sm font-semibold text-acento-oscuro">Ver inventario →</p>
            </a>
        @endif
    </div>

    @if ($porAprobar !== null && ($porAprobar['insumos'] + $porAprobar['ampliaciones']) > 0)
        <section class="panel panel-quieto mb-6 border-alerta p-5">
            <h2 class="font-semibold text-[#8a5a00]">⏳ Esperan su aprobación</h2>
            <ul class="mt-2 space-y-1 text-sm">
                @if ($porAprobar['insumos'] > 0)<li>{{ $porAprobar['insumos'] }} cambio(s) de insumos pedidos por técnicos — <a href="{{ route('insumos-base.index') }}" class="font-semibold text-acento-oscuro hover:underline">revisar</a></li>@endif
                @if ($porAprobar['ampliaciones'] > 0)<li>{{ $porAprobar['ampliaciones'] }} trabajo(s) adicional(es) propuestos — ábralos desde la orden correspondiente en <a href="{{ route('ordenes.index') }}" class="font-semibold text-acento-oscuro hover:underline">Órdenes</a></li>@endif
            </ul>
        </section>
    @endif

    @if ($sinActualizar !== null && $sinActualizar['ordenes']->isNotEmpty())
        <section class="panel panel-quieto mb-6 border-alerta p-5">
            <h2 class="font-semibold text-[#8a5a00]">⚠ Órdenes sin actualizar hace más de {{ $sinActualizar['horas'] }} horas</h2>
            <p class="text-sm text-plomo-600">Su estado no cambia desde entonces. Hable con el técnico para saber qué pasó.</p>
            <ul class="mt-3 divide-y divide-borde text-sm">
                @foreach ($sinActualizar['ordenes'] as $o)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><a href="{{ route('ordenes.show', $o->id) }}" class="font-mono font-medium text-acento-oscuro hover:underline">{{ $o->numero }}</a>
                            · {{ trim(($o->equipo->modelo->marca->nombre ?? '').' '.($o->equipo->modelo->nombre ?? '')) ?: 'Equipo' }}</span>
                        <span class="text-tinta-suave">{{ $o->nombre_tecnico ?? 'Sin técnico asignado' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="panel p-5">
            <h2 class="font-semibold">Cobros por semana</h2>
            <p class="text-sm text-plomo-600">Últimas seis semanas, desde el lunes indicado.</p>
            <div class="mt-4 flex h-40 items-end gap-3" role="img" aria-label="Cobros semanales">
                @foreach ($semanas['items'] as $sem)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                        <span class="text-xs font-semibold tabular-nums text-plomo-700">${{ number_format($sem['total'], 0) }}</span>
                        <div class="crece-v w-full rounded-t bg-gradient-to-t from-marca to-cielo" style="height: {{ max(3, round($sem['total'] / $semanas['maximo'] * 100)) }}%; animation-delay: {{ $loop->index * 0.1 }}s"></div>
                        <span class="text-xs text-plomo-600">{{ $sem['etiqueta'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="panel p-5">
            <h2 class="font-semibold">Carga por técnico</h2>
            <p class="text-sm text-plomo-600">Órdenes activas asignadas.</p>
            @forelse ($carga as $t)
                <div class="mt-3">
                    <div class="flex justify-between text-sm"><span class="font-medium">{{ $t['nombre'] }}</span><span class="font-semibold tabular-nums">{{ $t['total'] }}</span></div>
                    <div class="mt-1 h-3 overflow-hidden rounded-full bg-plomo-100"><div class="crece h-3 rounded-full bg-gradient-to-r from-marca to-cielo" style="width: {{ round($t['total'] / max(1, $carga->max('total')) * 100) }}%"></div></div>
                </div>
            @empty
                <p class="mt-6 text-sm text-plomo-600">No hay órdenes activas con técnico asignado.</p>
            @endforelse
        </section>
    </div>

    <section class="panel mt-6 p-5">
        <h2 class="font-semibold">Órdenes por estado</h2>
        <div class="mt-4 flex h-5 overflow-hidden rounded-full bg-plomo-200" role="img" aria-label="Distribución de las órdenes activas por estado">
            @foreach ($segmentos as $estado => $color)
                @php $n = (int) ($porEstado[$estado] ?? 0); @endphp
                @if ($n > 0)
                    <div style="width: {{ round($n / $totalSegmentos * 100, 2) }}%; background: {{ $color }}" title="{{ \App\Models\OrdenServicio::ESTADOS_TEXTO[$estado] }}: {{ $n }}"></div>
                @endif
            @endforeach
        </div>
        <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
            @foreach ($segmentos as $estado => $color)
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background: {{ $color }}"></span>{{ \App\Models\OrdenServicio::ESTADOS_TEXTO[$estado] }} <b class="tabular-nums">{{ (int) ($porEstado[$estado] ?? 0) }}</b></li>
            @endforeach
        </ul>
    </section>

    <section class="panel mt-6">
        <div class="flex items-center justify-between border-b border-borde px-5 py-3">
            <h2 class="font-semibold">Últimas órdenes</h2>
            <a href="{{ route('ordenes.index') }}" class="text-sm font-semibold text-acento-oscuro hover:underline">Ver todas</a>
        </div>
        @include('ordenes.partials.tabla', ['ordenes' => $recientes])
    </section>
</x-app-layout>
