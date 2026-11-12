@php
    $cerradaA = in_array($orden->estado, ['ENTREGADO', 'CANCELADO'], true);
    $puedeProponer = ! $cerradaA && ! ($precioCerrado ?? false) && (auth()->user()->tienePermiso('mesa.operar') || auth()->user()->tienePermiso('ordenes.cambiar_estado'));
    $esDuenoA = auth()->user()->tienePermiso('servicios.gestionar');
@endphp
@if ($puedeProponer || $ampliaciones->isNotEmpty())
<section class="panel panel-quieto p-5" x-data="{ abrir: false }">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="font-semibold">Trabajos adicionales</h2>
            <p class="mt-1 text-sm text-tinta-suave">Si al abrir el equipo aparece otra falla, proponga el trabajo extra: el propietario lo aprueba y se suma al valor de la orden.</p>
        </div>
        @if ($puedeProponer)
            <button type="button" class="btn-secundario" @click="abrir = !abrir" :aria-expanded="abrir">Proponer trabajo adicional</button>
        @endif
    </div>

    @if ($puedeProponer)
        <form x-show="abrir" x-cloak method="POST" action="{{ route('ampliaciones.store', $orden->id) }}" class="mt-4 space-y-3 rounded-lg border border-borde bg-plomo-50 p-4">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="am_servicio" class="etiqueta">Servicio del catálogo</label>
                    <select id="am_servicio" name="servicio_id" class="campo">
                        <option value="">Otro (lo describo)</option>
                        @foreach ($serviciosCatalogo as $sv)<option value="{{ $sv->id }}">{{ $sv->nombre }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="am_precio" class="etiqueta">Precio sugerido (solo si es otro)</label>
                    <input id="am_precio" name="precio" type="number" step="0.01" min="0" class="campo">
                </div>
            </div>
            <div><label for="am_desc" class="etiqueta">Descripción (si es otro)</label><input id="am_desc" name="descripcion" class="campo" maxlength="255" placeholder="Ej.: cambio de ventilador"></div>
            <div><label for="am_motivo" class="etiqueta">¿Qué encontró y por qué hace falta?</label><textarea id="am_motivo" name="motivo" rows="2" maxlength="500" class="campo" required></textarea></div>
            <button class="btn-marca">Enviar al propietario</button>
        </form>
    @endif

    @if ($ampliaciones->isNotEmpty())
        <div class="mt-4 space-y-2">
            @foreach ($ampliaciones as $a)
                <div class="rounded-lg border border-borde p-3 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p><strong>{{ $a->descripcion }}</strong>@if ($a->precio !== null) · ${{ number_format((float) $a->precio, 2) }}@endif <span class="text-plomo-600">· {{ $a->solicitante->nombres ?? '' }}</span></p>
                        @if ($a->estado === 'PENDIENTE')<span class="insignia border-alerta/50 bg-alerta/10 text-[#8a5a00]">⏳ Esperando al propietario</span>
                        @elseif ($a->estado === 'APROBADA')<span class="insignia border-exito/40 bg-exito/10 text-exito">✓ Aprobado y agregado</span>
                        @else<span class="insignia border-peligro/40 bg-peligro/10 text-peligro">✕ Rechazado</span>@endif
                    </div>
                    <p class="mt-1 text-tinta-suave">“{{ $a->motivo }}”</p>
                    @if ($a->nota_resolucion)<p class="mt-1">Respuesta: {{ $a->nota_resolucion }}</p>@endif
                    @if ($a->estado === 'PENDIENTE' && $esDuenoA)
                        <form method="POST" class="mt-2 flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="precio" type="number" step="0.01" min="0" class="campo w-32" placeholder="Precio $" aria-label="Precio a cobrar" value="{{ $a->precio }}">
                            <input name="nota_resolucion" class="campo w-56" maxlength="500" placeholder="Nota (opcional)" aria-label="Nota para el técnico">
                            <button class="btn-marca" formaction="{{ route('ampliaciones.aprobar', $a->id) }}">Aprobar</button>
                            <button class="btn-secundario" formaction="{{ route('ampliaciones.rechazar', $a->id) }}">Rechazar</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>
@endif
