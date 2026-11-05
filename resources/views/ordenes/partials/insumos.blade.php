@php
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $vigentes = $solicitudesInsumo->where('estado', 'APROBADA')->sortBy('id')->keyBy('producto_id');
    $cerrada = in_array($orden->estado, ['ENTREGADO', 'CANCELADO'], true);
    $puedePedir = ! $cerrada && (auth()->user()->tienePermiso('mesa.operar') || auth()->user()->tienePermiso('ordenes.cambiar_estado'));
    $esDueno = auth()->user()->tienePermiso('servicios.gestionar');
    $productosPedibles = $insumosBase->pluck('producto')->filter()->values();
@endphp
<section class="panel panel-quieto p-5" x-data="{ pedir: false }">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="font-semibold">Insumos definidos para esta reparación</h2>
            <p class="mt-1 text-sm text-tinta-suave">Use las cantidades que definió el taller. Si necesita más o menos, pida el cambio: el propietario lo aprueba y vale <strong>solo para esta orden</strong>.</p>
        </div>
        @if ($puedePedir && $productosPedibles->isNotEmpty())
            <button type="button" class="btn-secundario" @click="pedir = !pedir" :aria-expanded="pedir">Pedir un cambio</button>
        @endif
    </div>

    @if ($insumosBase->isEmpty())
        <p class="mt-3 text-sm text-tinta-suave">El propietario aún no definió insumos base.</p>
    @else
        <table class="tabla mt-3">
            <thead><tr><th scope="col">Insumo</th><th scope="col" class="num">Definido</th><th scope="col" class="num">Para esta orden</th></tr></thead>
            <tbody>
                @foreach ($insumosBase as $i)
                    @php($vig = $vigentes->get($i->producto_id))
                    <tr>
                        <td>{{ $i->producto->nombre ?? '—' }}</td>
                        <td class="num">{{ $fmt($i->cantidad) }} {{ $i->producto->unidad ?? '' }}</td>
                        <td class="num font-semibold">
                            @if ($vig)
                                {{ $fmt($vig->cantidad_solicitada) }} {{ $i->producto->unidad ?? '' }}
                                <span class="insignia border-acento/40 bg-cielo/10 text-acento-oscuro">✎ Ajustado</span>
                            @else
                                {{ $fmt($i->cantidad) }} {{ $i->producto->unidad ?? '' }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($insumosBase->isNotEmpty())
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-plomo-50 p-3 text-sm">
            @if ($usoBaseRegistrado)
                <span class="font-medium text-exito">✓ Uso de insumos registrado: ya se descontó del inventario y cuenta en el costo de la orden.</span>
            @else
                <span>Al terminar el trabajo, registre el uso: se descuenta del inventario y entra al costo real.</span>
                @if ($puedePedir)
                    <form method="POST" action="{{ route('ordenes.insumos-base.registrar', $orden->id) }}">@csrf<button class="btn-marca">Registrar uso de insumos</button></form>
                @endif
            @endif
        </div>
    @endif

    @if ($puedePedir && $productosPedibles->isNotEmpty())
        <form x-show="pedir" x-cloak method="POST" action="{{ route('solicitudes-insumo.store', $orden->id) }}" class="mt-4 space-y-3 rounded-lg border border-borde bg-plomo-50 p-4">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="si_producto" class="etiqueta">Insumo</label>
                    <select id="si_producto" name="producto_id" class="campo" required>
                        @foreach ($productosPedibles as $p)<option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->unidad }})</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="si_cantidad" class="etiqueta">Cantidad que necesito</label>
                    <input id="si_cantidad" name="cantidad_solicitada" type="number" step="0.01" min="0" class="campo" required>
                </div>
            </div>
            <div>
                <label for="si_motivo" class="etiqueta">¿Por qué? (lo lee el propietario)</label>
                <textarea id="si_motivo" name="motivo" rows="2" maxlength="500" class="campo" required placeholder="Ej.: la placa tiene muchos puntos de suelda frías"></textarea>
            </div>
            <button class="btn-marca">Enviar al propietario</button>
        </form>
    @endif

    @if ($solicitudesInsumo->isNotEmpty())
        <div class="mt-4 space-y-2">
            <h3 class="text-sm font-semibold">Pedidos de cambio</h3>
            @foreach ($solicitudesInsumo as $s)
                <div class="rounded-lg border border-borde p-3 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p><strong>{{ $s->producto->nombre ?? '—' }}</strong>: de {{ $fmt($s->cantidad_prevista) }} a <strong>{{ $fmt($s->cantidad_solicitada) }}</strong> {{ $s->producto->unidad ?? '' }}
                            <span class="text-plomo-600">· {{ $s->solicitante->nombres ?? '' }}</span></p>
                        @if ($s->estado === 'PENDIENTE')
                            <span class="insignia border-alerta/50 bg-alerta/10 text-[#8a5a00]">⏳ Esperando al propietario</span>
                        @elseif ($s->estado === 'APROBADA')
                            <span class="insignia border-exito/40 bg-exito/10 text-exito">✓ Aprobada</span>
                        @else
                            <span class="insignia border-peligro/40 bg-peligro/10 text-peligro">✕ Rechazada</span>
                        @endif
                    </div>
                    <p class="mt-1 text-tinta-suave">“{{ $s->motivo }}”</p>
                    @if ($s->nota_resolucion)<p class="mt-1">Respuesta: {{ $s->nota_resolucion }}</p>@endif
                    @if ($s->estado === 'PENDIENTE' && $esDueno)
                        <form method="POST" class="mt-2 flex flex-wrap items-end gap-2" x-data>
                            @csrf
                            <input name="nota_resolucion" class="campo w-64" maxlength="500" placeholder="Nota (opcional)" aria-label="Nota para el técnico">
                            <button class="btn-marca" formaction="{{ route('solicitudes-insumo.aprobar', $s->id) }}">Aprobar</button>
                            <button class="btn-secundario" formaction="{{ route('solicitudes-insumo.rechazar', $s->id) }}">Rechazar</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>
