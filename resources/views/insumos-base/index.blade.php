<x-app-layout titulo="Insumos base">
    <x-slot name="header">Insumos base de cada trabajo</x-slot>
    <x-slot name="acciones"><a href="{{ route('productos.index') }}" class="btn-secundario">Ver productos</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Lo que se gasta en <strong>cualquier</strong> reparación: estaño, flux, alcohol… Su costo se suma automáticamente al precio sugerido de cada servicio, así la cotización nunca sale sin ellos. Se valoran al último costo de compra de la sucursal.</p>

    @if ($pendientes->isNotEmpty())
        <section class="panel panel-quieto mb-6 border-alerta p-5">
            <h2 class="font-semibold text-[#8a5a00]">Cambios pedidos por los técnicos ({{ $pendientes->count() }})</h2>
            <div class="mt-3 space-y-3">
                @foreach ($pendientes as $s)
                    <div class="rounded-lg border border-borde p-3 text-sm">
                        <p><a href="{{ route('ordenes.show', $s->orden_servicio_id) }}" class="font-mono text-acento-oscuro hover:underline">{{ $s->orden->numero ?? 'Orden' }}</a>
                            · {{ $s->solicitante->nombres ?? '' }} pide <strong>{{ $s->producto->nombre ?? '' }}</strong>: de {{ rtrim(rtrim(number_format((float) $s->cantidad_prevista, 2), '0'), '.') }} a <strong>{{ rtrim(rtrim(number_format((float) $s->cantidad_solicitada, 2), '0'), '.') }}</strong> {{ $s->producto->unidad ?? '' }}</p>
                        <p class="mt-1 text-tinta-suave">“{{ $s->motivo }}”</p>
                        <form method="POST" class="mt-2 flex flex-wrap items-end gap-2">
                            @csrf
                            <input name="nota_resolucion" class="campo w-64" maxlength="500" placeholder="Nota (opcional)" aria-label="Nota para el técnico">
                            <button class="btn-marca" formaction="{{ route('solicitudes-insumo.aprobar', $s->id) }}">Aprobar solo para esta orden</button>
                            <button class="btn-secundario" formaction="{{ route('solicitudes-insumo.rechazar', $s->id) }}">Rechazar</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="panel overflow-x-auto">
            <table class="tabla">
                <thead><tr><th scope="col">Insumo</th><th scope="col" class="num">Cantidad por trabajo</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                    @forelse ($base as $i)
                        <tr>
                            <td class="font-medium">{{ $i->producto->nombre ?? '—' }}<br><span class="font-mono text-xs text-plomo-600">{{ $i->producto->codigo ?? '' }}</span></td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $i->cantidad, 2), '0'), '.') }} {{ $i->producto->unidad ?? '' }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('insumos-base.destroy', $i->id) }}">@csrf @method('DELETE')<button class="btn-secundario px-3">Quitar</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-10 text-center text-tinta-suave">Aún no hay insumos base. Agregue estaño, flux o alcohol desde el formulario.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('insumos-base.store') }}" class="panel panel-quieto space-y-3 p-5">
            @csrf
            <h2 class="font-semibold">Agregar insumo</h2>
            <div>
                <label for="producto_id" class="etiqueta">Producto</label>
                <select id="producto_id" name="producto_id" class="campo" required>
                    <option value="">Elija un producto</option>
                    @foreach ($productos as $p)
                        <option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->unidad }})</option>
                    @endforeach
                </select>
                <p class="mt-1 text-sm text-plomo-600">Si no está, créelo primero en Productos (ej.: unidad "g") y cómprelo para que tenga costo.</p>
            </div>
            <div>
                <label for="cantidad" class="etiqueta">Cantidad por trabajo</label>
                <input id="cantidad" name="cantidad" type="number" step="0.01" min="0.01" class="campo" required>
            </div>
            <button class="btn-marca w-full">Guardar</button>
        </form>
    </div>
</x-app-layout>
