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
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm" style="background: {{ $color }}"></span>{{ \App\Models\OrdenServicio::ESTADOS_TEXTO[$estado] }} <b class="tabular-nums">{{ $porEstado[$estado] ?? 0 }}</b></li>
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
