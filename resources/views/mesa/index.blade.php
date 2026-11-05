@php
    $textoTiempo = fn (int $m) => $m >= 60 ? intdiv($m, 60).' h '.($m % 60).' min' : $m.' min';
    $cuenta = fn (string $e) => ($ordenes[$e] ?? collect())->count();
    $puedeTrabajar = auth()->user()->tienePermiso('mesa.operar');
    $puedeEstado = auth()->user()->tienePermiso('ordenes.cambiar_estado');

    // Cada grupo dice, en palabras sencillas, qué hay que hacer con esas órdenes.
    $grupos = [
        ['clave' => 'trabajar', 'titulo' => 'Para trabajar ahora', 'ayuda' => 'Ya están en el taller y se pueden reparar. Pulse "Empezar a trabajar" para medir su tiempo.', 'color' => 'border-t-marca', 'puntito' => 'bg-marca', 'lista' => $paraTrabajar],
        ['clave' => 'recibidas', 'titulo' => 'Recién recibidas', 'ayuda' => 'Todavía nadie las ha revisado. El primer paso es pasarlas a diagnóstico.', 'color' => 'border-t-plomo-400', 'puntito' => 'bg-plomo-400', 'lista' => $ordenes['RECIBIDO'] ?? collect()],
        ['clave' => 'cliente', 'titulo' => 'Esperando al cliente', 'ayuda' => 'Ya hay diagnóstico y precio. No se toca el equipo hasta que el cliente apruebe.', 'color' => 'border-t-alerta', 'puntito' => 'bg-alerta', 'lista' => $ordenes['ESPERANDO_APROBACION'] ?? collect()],
        ['clave' => 'listas', 'titulo' => 'Listas para entregar', 'ayuda' => 'Reparación terminada. Falta cobrar y entregar al cliente.', 'color' => 'border-t-exito', 'puntito' => 'bg-exito', 'lista' => $ordenes['LISTO'] ?? collect()],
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

    {{-- 1. Lo que estoy haciendo ahora --}}
    <section class="relative overflow-hidden rounded-lg bg-plomo-900 p-5 text-white sm:p-6" aria-labelledby="t-ahora">
        <div class="fondo-rejilla absolute inset-0 opacity-40" aria-hidden="true"></div>
        <div class="relative grid items-center gap-6 lg:grid-cols-[1.5fr_1fr]">
            @if ($sesion)
                <div x-data="{ s: {{ $segundosSesion }}, init() { setInterval(() => this.s++, 1000) }, hms() { const p = n => String(n).padStart(2, '0'); return p(Math.floor(this.s / 3600)) + ':' + p(Math.floor(this.s % 3600 / 60)) + ':' + p(this.s % 60) } }">
                    <p id="t-ahora" class="flex items-center gap-2 text-sm font-semibold text-cielo-claro"><span class="latido h-2.5 w-2.5 rounded-full bg-exito"></span>Trabajando ahora</p>
                    <p class="mt-1 font-mono text-5xl font-semibold tabular-nums sm:text-6xl" x-text="hms()" aria-live="off">00:00:00</p>
                    <p class="mt-2 text-plomo-300">En la orden <a href="{{ route('ordenes.show', $sesion->orden_servicio_id) }}" class="font-mono font-semibold text-white underline">{{ $sesion->orden->numero ?? '' }}</a>, desde las {{ $sesion->inicio->timezone(config('app.timezone'))->format('H:i') }}.</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('ordenes.show', $sesion->orden_servicio_id) }}" class="btn-cielo brilla">Abrir la orden (notas y repuestos)</a>
                        <form method="POST" action="{{ route('sesion.finalizar') }}">@csrf<button class="btn-peligro">Terminar de trabajar</button></form>
                    </div>
                </div>
            @elseif ($siguiente)
                <div>
                    <p id="t-ahora" class="text-sm font-semibold text-cielo-claro">Su siguiente trabajo</p>
                    <p class="mt-1 font-display text-2xl font-semibold sm:text-3xl">{{ trim(($siguiente->equipo->modelo->marca->nombre ?? '').' '.($siguiente->equipo->modelo->nombre ?? '')) ?: 'Equipo' }} <span class="font-mono text-lg text-plomo-300">{{ $siguiente->numero }}</span></p>
                    <p class="mt-1 text-plomo-300">{{ \Illuminate\Support\Str::limit($siguiente->falla_reportada, 110) }}</p>
                    @if ($puedeTrabajar)
                        <form method="POST" action="{{ route('ordenes.sesion.iniciar', $siguiente->id) }}" class="mt-4">@csrf<button class="btn-cielo brilla text-base">▶ Empezar a trabajar</button></form>
                    @endif
                </div>
            @else
                <div>
                    <p id="t-ahora" class="text-sm font-semibold text-cielo-claro">Sin trabajo en curso</p>
                    <p class="mt-1 font-display text-2xl font-semibold">No tiene órdenes listas para trabajar</p>
                    <p class="mt-2 max-w-md text-plomo-300">Cuando le asignen una orden en diagnóstico o reparación, aparecerá aquí con un botón para empezar.</p>
                </div>
            @endif

            <dl class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-lg border border-plomo-600 bg-plomo-800 p-3"><dt class="text-xs text-plomo-300">Trabajé hoy</dt><dd class="font-display text-xl font-semibold tabular-nums">{{ $textoTiempo($minutosHoy) }}</dd></div>
                <div class="rounded-lg border border-plomo-600 bg-plomo-800 p-3"><dt class="text-xs text-plomo-300">Mis órdenes</dt><dd class="font-display text-xl font-semibold tabular-nums">{{ $mias }}</dd></div>
                <div class="rounded-lg border border-plomo-600 bg-plomo-800 p-3"><dt class="text-xs text-plomo-300">Urgentes</dt><dd class="font-display text-xl font-semibold tabular-nums {{ $urgentes > 0 ? 'text-alerta' : '' }}">{{ $urgentes }}</dd></div>
            </dl>
        </div>
    </section>

    {{-- 2. Cómo avanza una reparación --}}
    <ol class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-5" aria-label="Camino de una reparación">
        @foreach ([['RECIBIDO', 'Recibido', 'bg-plomo-400'], ['EN_DIAGNOSTICO', 'Diagnóstico', 'bg-cielo'], ['ESPERANDO_APROBACION', 'Aprobación', 'bg-alerta'], ['EN_REPARACION', 'Reparación', 'bg-marca'], ['LISTO', 'Listo', 'bg-exito']] as [$estado, $texto, $color])
            <li class="tarjeta flex items-center gap-3 rounded-lg border border-borde bg-white p-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-display text-base font-semibold tabular-nums {{ $estado === 'ESPERANDO_APROBACION' || $estado === 'EN_DIAGNOSTICO' ? 'text-marca-oscuro' : 'text-white' }} {{ $color }}">{{ $cuenta($estado) }}</span>
                <span class="text-sm font-semibold text-marca">{{ $texto }}</span>
            </li>
        @endforeach
    </ol>

    {{-- 3. Ayuda breve --}}
    <details class="panel mt-4 px-5 py-3">
        <summary class="cursor-pointer list-none font-semibold text-acento-oscuro">¿Cómo se usa la mesa de trabajo?</summary>
        <ol class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
            <li class="rounded-lg bg-plomo-50 p-3"><b>1. Elija una orden</b><br>Mire "Para trabajar ahora" y pulse <b>Empezar a trabajar</b>. Solo puede tener una a la vez.</li>
            <li class="rounded-lg bg-plomo-50 p-3"><b>2. Trabaje</b><br>El cronómetro corre. Abra la orden para escribir notas, el diagnóstico y los repuestos usados.</li>
            <li class="rounded-lg bg-plomo-50 p-3"><b>3. Termine</b><br>Pulse <b>Terminar de trabajar</b>. El tiempo se guarda y se convierte en costo de mano de obra.</li>
        </ol>
    </details>

    {{-- 4. Órdenes agrupadas por lo que hay que hacer --}}
    <div class="mt-6 space-y-8">
        @foreach ($grupos as $g)
            <section aria-labelledby="g-{{ $g['clave'] }}">
                <div class="flex items-center gap-3">
                    <span class="h-3 w-3 rounded-full {{ $g['puntito'] }}"></span>
                    <h2 id="g-{{ $g['clave'] }}" class="font-display text-lg font-semibold text-marca">{{ $g['titulo'] }} <span class="ml-1 rounded-full bg-plomo-200 px-2 py-0.5 text-sm tabular-nums text-plomo-700">{{ $g['lista']->count() }}</span></h2>
                </div>
                <p class="mt-1 text-sm text-plomo-600">{{ $g['ayuda'] }}</p>

                @if ($g['lista']->isEmpty())
                    <p class="mt-3 rounded-lg border border-dashed border-plomo-300 px-4 py-5 text-center text-sm text-plomo-600">No hay órdenes en este grupo.</p>
                @else
                    <ul class="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($g['lista'] as $o)
                            @php
                                $enCurso = $sesion && (int) $sesion->orden_servicio_id === $o->id;
                                $minutos = (int) ($minutosPorOrden[$o->id] ?? 0);
                            @endphp
                            <li @class(['tarjeta rounded-lg border border-t-4 bg-white p-4', $g['color'], 'border-borde' => ! $enCurso, 'border-exito ring-2 ring-exito/40' => $enCurso])>
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('ordenes.show', $o->id) }}" class="font-mono text-sm font-semibold text-acento-oscuro hover:underline">{{ $o->numero }}</a>
                                    <span class="flex items-center gap-2">
                                        @if ($o->prioridad === 'urgente')<span class="insignia border-peligro/40 bg-peligro/10 text-peligro">▲ Urgente</span>@endif
                                        <x-estado :valor="$o->estado" />
                                    </span>
                                </div>
                                <p class="mt-2 font-display text-lg font-semibold">{{ trim(($o->equipo->modelo->marca->nombre ?? '').' '.($o->equipo->modelo->nombre ?? '')) ?: 'Equipo' }}</p>
                                <p class="text-sm text-plomo-600">{{ \Illuminate\Support\Str::limit($o->falla_reportada, 90) }}</p>
                                <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-plomo-600">
                                    <div><dt class="inline">Cliente:</dt> <dd class="inline font-medium text-tinta">{{ trim(($o->cliente->nombres ?? '').' '.($o->cliente->apellidos ?? '')) ?: '—' }}</dd></div>
                                    <div><dt class="inline">Lleva:</dt> <dd class="inline font-medium text-tinta">{{ (int) $o->created_at->diffInDays(now()) }} días</dd></div>
                                    <div><dt class="inline">Sucursal:</dt> <dd class="inline font-medium text-tinta">{{ $o->sucursal->nombre ?? '—' }}</dd></div>
                                    <div><dt class="inline">Trabajado:</dt> <dd class="inline font-medium text-tinta">{{ $minutos > 0 ? $textoTiempo($minutos) : 'nada aún' }}</dd></div>
                                </dl>

                                <div class="mt-4">
                                    @if ($enCurso)
                                        <p class="flex items-center gap-2 text-sm font-semibold text-exito"><span class="latido h-2 w-2 rounded-full bg-exito"></span>Trabajando ahora</p>
                                    @elseif ($g['clave'] === 'trabajar' && ! $sesion && $puedeTrabajar)
                                        <form method="POST" action="{{ route('ordenes.sesion.iniciar', $o->id) }}">@csrf<button class="btn-primario brilla w-full">▶ Empezar a trabajar</button></form>
                                    @elseif ($g['clave'] === 'recibidas' && $puedeEstado)
                                        <form method="POST" action="{{ route('ordenes.estado', $o->id) }}">@csrf<input type="hidden" name="estado" value="EN_DIAGNOSTICO"><button class="btn-marca w-full">Pasar a diagnóstico</button></form>
                                    @else
                                        <a href="{{ route('ordenes.show', $o->id) }}" class="btn-secundario w-full">{{ $g['clave'] === 'listas' ? 'Abrir para entregar' : 'Abrir orden' }}</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>
</x-app-layout>
