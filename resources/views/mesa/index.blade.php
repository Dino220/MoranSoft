@php
    $estilo = [
        'RECIBIDO' => ['border-t-plomo-400', 'bg-plomo-400', 'Esperan revisión'],
        'EN_DIAGNOSTICO' => ['border-t-cielo', 'bg-cielo', 'Se está buscando la falla'],
        'ESPERANDO_APROBACION' => ['border-t-alerta', 'bg-alerta', 'El cliente debe aprobar'],
        'EN_REPARACION' => ['border-t-marca', 'bg-marca', 'Reparación en curso'],
        'LISTO' => ['border-t-exito', 'bg-exito', 'Listos para entregar'],
    ];
@endphp
<x-app-layout titulo="Mesa de trabajo">
    <x-slot name="header">Mesa de trabajo</x-slot>
    @if ($puedeElegir)
        <x-slot name="acciones">
            <a href="{{ route('mesa.index', array_filter(['mias' => $soloMias ? null : 1, 'sucursal' => $sucursalId])) }}" class="btn-secundario">{{ $soloMias ? 'Ver todo el taller' : 'Ver solo las mías' }}</a>
        </x-slot>
    @endif
    <div class="mb-4 flex justify-end"><x-filtro-sucursal :sucursales="$sucursales" :actual="$sucursalId" /></div>


    <section class="relative overflow-hidden rounded-lg bg-plomo-900 p-5 text-white sm:p-6">
        <div class="fondo-rejilla absolute inset-0 opacity-40" aria-hidden="true"></div>
        <div class="relative grid items-center gap-5 lg:grid-cols-[1.4fr_1fr]">
            @if ($sesion)
                <div x-data="{ s: {{ $segundosSesion }}, init() { setInterval(() => this.s++, 1000) }, hms() { const p = n => String(n).padStart(2, '0'); return p(Math.floor(this.s / 3600)) + ':' + p(Math.floor(this.s % 3600 / 60)) + ':' + p(this.s % 60) } }">
                    <p class="flex items-center gap-2 text-sm font-semibold text-cielo-claro"><span class="latido h-2.5 w-2.5 rounded-full bg-exito"></span>Trabajando ahora</p>
                    <p class="mt-1 font-mono text-5xl font-semibold tabular-nums sm:text-6xl" x-text="hms()" aria-live="off">00:00:00</p>
                    <p class="mt-2 text-plomo-300">En la orden <a href="{{ route('ordenes.show', $sesion->orden_servicio_id) }}" class="font-mono font-semibold text-white underline">{{ $sesion->orden->numero ?? '' }}</a>, desde las {{ $sesion->inicio->timezone(config('app.timezone'))->format('H:i') }}.</p>
                    <form method="POST" action="{{ route('sesion.finalizar') }}" class="mt-4">
                        @csrf
                        <button class="btn-peligro">Terminar de trabajar</button>
                    </form>
                </div>
            @else
                <div>
                    <p class="text-sm font-semibold text-cielo-claro">Sin trabajo en curso</p>
                    <p class="mt-1 font-display text-2xl font-semibold">Elija una orden y empiece a trabajar</p>
                    <p class="mt-2 max-w-md text-plomo-300">El tiempo se registra solo mientras trabaja, y se convierte en el costo de mano de obra de la orden.</p>
                </div>
            @endif

            <dl class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-lg border border-plomo-600 bg-plomo-800 p-3"><dt class="text-xs text-plomo-300">Hoy trabajé</dt><dd class="font-display text-2xl font-semibold tabular-nums">{{ intdiv($minutosHoy, 60) }}h {{ $minutosHoy % 60 }}m</dd></div>
                <div class="rounded-lg border border-plomo-600 bg-plomo-800 p-3"><dt class="text-xs text-plomo-300">Mis en curso</dt><dd class="font-display text-2xl font-semibold tabular-nums">{{ $mias }}</dd></div>
                <div class="rounded-lg border border-plomo-600 bg-plomo-800 p-3"><dt class="text-xs text-plomo-300">Urgentes</dt><dd class="font-display text-2xl font-semibold tabular-nums {{ $urgentes > 0 ? 'text-alerta' : '' }}">{{ $urgentes }}</dd></div>
            </dl>
        </div>
    </section>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        @foreach ($columnas as $col)
            @php $lista = $ordenes[$col] ?? collect(); @endphp
            <section class="rounded-lg border border-borde border-t-4 bg-plomo-50 {{ $estilo[$col][0] }}" aria-labelledby="col-{{ $col }}">
                <header class="flex items-start justify-between gap-2 px-3 py-3">
                    <div>
                        <h2 id="col-{{ $col }}" class="text-sm font-semibold text-marca">{{ \App\Models\OrdenServicio::ESTADOS_TEXTO[$col] }}</h2>
                        <p class="text-xs text-plomo-600">{{ $estilo[$col][2] }}</p>
                    </div>
                    <span class="flex h-7 min-w-7 items-center justify-center rounded-full px-2 text-sm font-semibold tabular-nums text-white {{ $estilo[$col][1] }}">{{ $lista->count() }}</span>
                </header>
                <ul class="space-y-3 px-3 pb-3">
                    @forelse ($lista as $o)
                        @php $enCurso = $sesion && (int) $sesion->orden_servicio_id === $o->id; @endphp
                        <li @class(['tarjeta rounded-lg border bg-white p-3', 'border-borde' => ! $enCurso, 'border-exito ring-2 ring-exito/40' => $enCurso])>
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('ordenes.show', $o->id) }}" class="font-mono text-sm font-semibold text-acento-oscuro hover:underline">{{ $o->numero }}</a>
                                @if ($o->prioridad === 'urgente')
                                    <span class="insignia border-peligro/40 bg-peligro/10 text-peligro">▲ Urgente</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs font-semibold text-plomo-600">{{ $o->sucursal->nombre ?? '' }}</p>
                            <p class="font-semibold">{{ trim(($o->equipo->modelo->marca->nombre ?? '').' '.($o->equipo->modelo->nombre ?? '')) ?: 'Equipo' }}</p>
                            <p class="text-sm text-plomo-600">{{ \Illuminate\Support\Str::limit($o->falla_reportada, 70) }}</p>
                            <p class="mt-2 flex items-center justify-between text-xs text-plomo-600">
                                <span>{{ trim(($o->cliente->nombres ?? '').' '.($o->cliente->apellidos ?? '')) ?: '—' }}</span>
                                <span class="tabular-nums">{{ (int) $o->created_at->diffInDays(now()) }} d en taller</span>
                            </p>
                            @if ($enCurso)
                                <p class="mt-2 flex items-center gap-2 text-sm font-semibold text-exito"><span class="latido h-2 w-2 rounded-full bg-exito"></span>Trabajando ahora</p>
                            @elseif (! $sesion && in_array($col, ['EN_DIAGNOSTICO', 'EN_REPARACION'], true) && auth()->user()->tienePermiso('mesa.operar'))
                                <form method="POST" action="{{ route('ordenes.sesion.iniciar', $o->id) }}" class="mt-3">
                                    @csrf
                                    <button class="btn-primario brilla w-full">Empezar a trabajar</button>
                                </form>
                            @else
                                <a href="{{ route('ordenes.show', $o->id) }}" class="btn-secundario mt-3 w-full">Abrir</a>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-lg border border-dashed border-plomo-300 px-3 py-6 text-center text-sm text-plomo-600">Sin órdenes</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
</x-app-layout>
