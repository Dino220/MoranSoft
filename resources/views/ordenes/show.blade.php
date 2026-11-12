<x-app-layout :titulo="'Orden '.$orden->numero">
    <x-slot name="header">Orden {{ $orden->numero }}</x-slot>
    <x-slot name="acciones">
        @if (auth()->user()->tienePermiso('ordenes.crear') || auth()->user()->tienePermiso('ordenes.cambiar_estado'))
            <a href="{{ route('avisos.index', ['orden' => $orden->id]) }}" class="btn-secundario">Enviar aviso al cliente</a>
        @endif
        <a href="{{ route('ordenes.comprobante', $orden->id) }}" target="_blank" class="btn-secundario">Comprobante de ingreso</a>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <section class="panel p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-xl font-semibold text-marca">
                        {{ trim(($orden->equipo->modelo->marca->nombre ?? '').' '.($orden->equipo->modelo->nombre ?? '')) ?: 'Equipo sin modelo' }}
                    </h2>
                    <x-estado :valor="$orden->estado" />
                </div>
                <dl class="mt-4 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-tinta-suave">Cliente</dt><dd class="font-medium">{{ trim(($orden->cliente->nombres ?? '').' '.($orden->cliente->apellidos ?? '')) }}</dd></div>
                    <div><dt class="text-tinta-suave">Teléfono</dt><dd class="font-medium">{{ $orden->cliente->celular ?? $orden->cliente->telefono ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-tinta-suave">Falla reportada</dt><dd class="max-w-prose">{{ $orden->falla_reportada }}</dd></div>
                    @if ($orden->diagnostico)
                        <div class="sm:col-span-2"><dt class="text-tinta-suave">Diagnóstico</dt><dd class="max-w-prose">{{ $orden->diagnostico }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="panel">
                <h2 class="border-b border-borde px-5 py-3 font-semibold">Repuestos y mano de obra</h2>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th scope="col">Descripción</th><th scope="col" class="num">Cant.</th><th scope="col" class="num">P. unit.</th><th scope="col" class="num">Subtotal</th></tr></thead>
                        <tbody>
                            @forelse ($orden->detalles as $d)
                                <tr>
                                    <td>{{ $d->descripcion }}</td>
                                    <td class="num">{{ rtrim(rtrim(number_format((float) $d->cantidad, 2), '0'), '.') }}</td>
                                    <td class="num">${{ number_format((float) $d->precio_unitario, 2) }}</td>
                                    <td class="num">${{ number_format((float) $d->subtotal, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-tinta-suave">Aún no se agregan líneas a esta orden.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="num px-4 py-2 font-semibold">Total con IVA</td><td class="num px-4 py-2 font-semibold">${{ number_format((float) $orden->total, 2) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            @include('ordenes.partials.insumos')
            @include('ordenes.partials.ampliacion')
            @include('ordenes.partials.fotos')

            @if (count($siguientes) > 0 && auth()->user()->tienePermiso('ordenes.cambiar_estado'))
                <section class="panel p-5">
                    <h2 class="font-semibold">Cambiar estado</h2>
                    <form method="POST" action="{{ route('ordenes.estado', $orden->id) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="estado" class="etiqueta">Nuevo estado</label>
                            <select id="estado" name="estado" class="campo" required>
                                @foreach ($siguientes as $s)
                                    <option value="{{ $s }}">{{ \App\Models\OrdenServicio::ESTADOS_TEXTO[$s] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="comentario" class="etiqueta">Comentario (opcional)</label>
                            <textarea id="comentario" name="comentario" rows="2" class="campo"></textarea>
                        </div>
                        <button class="btn-primario w-full">Guardar estado</button>
                    </form>
                </section>
            @endif

            <section class="panel p-5">
                <h2 class="font-semibold">Técnico y tiempo de trabajo</h2>
                <p class="mt-2 text-sm">
                    @if ($tecnico)
                        Asignado a <b>{{ trim($tecnico->nombres.' '.$tecnico->apellidos) }}</b>
                    @else
                        <span class="text-plomo-600">Todavía no tiene técnico asignado.</span>
                    @endif
                </p>

                @if ($tecnicos->isNotEmpty())
                    <form method="POST" action="{{ route('ordenes.asignar', $orden->id) }}" class="mt-3 space-y-2">
                        @csrf
                        <label for="tecnico_id" class="etiqueta">{{ $tecnico ? 'Cambiar de técnico' : 'Asignar técnico' }}</label>
                        <select id="tecnico_id" name="tecnico_id" class="campo" required>
                            @foreach ($tecnicos as $t)
                                <option value="{{ $t->id }}" @selected($tecnico && $tecnico->id === $t->id)>{{ trim($t->nombres.' '.$t->apellidos) }}</option>
                            @endforeach
                        </select>
                        <button class="btn-secundario w-full">Guardar técnico</button>
                    </form>
                @endif

                @if (auth()->user()->tienePermiso('mesa.operar'))
                    <div class="mt-4 border-t border-plomo-200 pt-4">
                        @if ($sesionEnEstaOrden)
                            <p class="rounded-md border border-cielo bg-cielo-suave px-3 py-2 text-sm font-semibold text-marca">Trabajando desde las {{ $sesionAbierta->inicio->timezone(config('app.timezone'))->format('H:i') }}</p>
                            <form method="POST" action="{{ route('sesion.finalizar') }}" class="mt-3">
                                @csrf
                                <button class="btn-peligro w-full">Terminar de trabajar</button>
                            </form>
                        @elseif ($sesionAbierta)
                            <p class="text-sm text-plomo-600">Tiene un trabajo en curso en otra orden. Termínelo para empezar este.</p>
                        @elseif ($puedeTrabajar)
                            <form method="POST" action="{{ route('ordenes.sesion.iniciar', $orden->id) }}">
                                @csrf
                                <button class="btn-primario w-full">Empezar a trabajar</button>
                            </form>
                        @else
                            <p class="text-sm text-plomo-600">Se puede trabajar cuando la orden está en diagnóstico o en reparación.</p>
                        @endif

                        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div><dt class="text-plomo-600">Tiempo registrado</dt><dd class="font-display font-semibold tabular-nums">{{ intdiv($minutosTrabajados, 60) }} h {{ $minutosTrabajados % 60 }} min</dd></div>
                            <div><dt class="text-plomo-600">Mano de obra</dt><dd class="font-display font-semibold tabular-nums">${{ number_format($manoDeObra, 2) }}</dd></div>
                        </dl>
                    </div>
                @endif
            </section>

            <section class="panel p-5">
                <h2 class="font-semibold">Notas</h2>
                @if (auth()->user()->tienePermiso('mesa.operar'))
                    <form method="POST" action="{{ route('ordenes.notas', $orden->id) }}" class="mt-3 space-y-2">
                        @csrf
                        <div>
                            <label for="tipo" class="etiqueta">Tipo de nota</label>
                            <select id="tipo" name="tipo" class="campo">
                                @foreach ($tiposNota as $clave => $texto)
                                    <option value="{{ $clave }}">{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="texto" class="etiqueta">Nota</label>
                            <textarea id="texto" name="texto" rows="3" required maxlength="2000" class="campo"></textarea>
                        </div>
                        <button class="btn-marca w-full">Guardar nota</button>
                    </form>
                @endif

                <ul class="mt-4 space-y-3">
                    @forelse ($orden->notas->sortByDesc('id') as $n)
                        <li class="rounded-md border border-plomo-200 bg-plomo-50 p-3 text-sm">
                            <p class="text-xs font-semibold text-plomo-600">{{ $tiposNota[$n->tipo] ?? $n->tipo }} · {{ trim(($n->usuario->nombres ?? '').' '.($n->usuario->apellidos ?? '')) }} · {{ $n->created_at?->format('d/m/Y H:i') }}</p>
                            <p class="mt-1 whitespace-pre-line">{{ $n->texto }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-plomo-600">Aún no hay notas en esta orden.</li>
                    @endforelse
                </ul>
            </section>

            <section class="panel p-5">
                <h2 class="font-semibold">Historial</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ($orden->historial->sortByDesc('fecha') as $h)
                        <li class="relative border-l-2 border-borde pl-4">
                            <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-acento"></span>
                            <p class="text-sm font-semibold">{{ \App\Models\OrdenServicio::ESTADOS_TEXTO[$h->estado_nuevo] ?? $h->estado_nuevo }}</p>
                            <p class="text-xs text-tinta-suave">{{ $h->fecha?->format('d/m/Y H:i') }} · {{ trim(($h->usuario->nombres ?? '').' '.($h->usuario->apellidos ?? '')) ?: 'Sistema' }}</p>
                            @if ($h->comentario)<p class="mt-1 text-sm">{{ $h->comentario }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>
