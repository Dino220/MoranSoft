@php
    $estados = [
        'rojo' => ['Sin stock', 'border-t-peligro', 'text-peligro', 'bg-peligro/10 text-peligro border-peligro/40', 'M6 6l12 12M18 6L6 18'],
        'amarillo' => ['Stock bajo', 'border-t-alerta', 'text-[#8a5a00]', 'bg-alerta/15 text-[#8a5a00] border-alerta/50', 'M12 8v5m0 3h.01'],
        'verde' => ['Stock normal', 'border-t-exito', 'text-exito', 'bg-exito/10 text-exito border-exito/40', 'M5 13l4 4L19 7'],
    ];
@endphp
<x-app-layout titulo="Inventario">
    <x-slot name="header">Inventario</x-slot>
    @if (auth()->user()->tienePermiso('compras.registrar'))
        <x-slot name="acciones">
            <a href="{{ route('inventario.movimientos') }}" class="btn-secundario">Movimientos</a>
            <a href="{{ route('productos.create') }}" class="btn-secundario">Nuevo producto</a>
            <a href="{{ route('compras.create') }}" class="btn-primario brilla">Registrar compra</a>
        </x-slot>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ($estados as $clave => $e)
            <a href="{{ route('inventario.index', array_filter(['semaforo' => $semaforo === $clave ? null : $clave, 'sucursal' => $sucursalId, 'q' => $busqueda])) }}"
               @class(['panel tarjeta block border-t-4 p-5', $e[1], 'ring-2 ring-marca' => $semaforo === $clave])
               @if ($semaforo === $clave) aria-current="true" @endif>
                <div class="flex items-center gap-3">
                    <span class="icono flex h-10 w-10 items-center justify-center rounded-full border {{ $e[3] }}"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $e[4] }}"/></svg></span>
                    <div>
                        <p class="text-sm text-tinta-suave">{{ $e[0] }}</p>
                        <p class="font-display text-3xl font-semibold {{ $e[2] }}">{{ $conteo[$clave] }}</p>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-4 mt-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="q" class="etiqueta">Buscar</label>
            <input id="q" name="q" value="{{ $busqueda }}" class="campo w-64" placeholder="Código o nombre">
        </div>
        <div>
            <label for="sucursal" class="etiqueta">Sucursal</label>
            <select id="sucursal" name="sucursal" class="campo w-56">
                <option value="">Todas</option>
                @foreach ($sucursales as $s)
                    <option value="{{ $s->id }}" @selected($sucursalId === $s->id)>{{ $s->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="semaforo" class="etiqueta">Estado del stock</label>
            <select id="semaforo" name="semaforo" class="campo w-48">
                <option value="">Todos</option>
                @foreach ($estados as $clave => $e)
                    <option value="{{ $clave }}" @selected($semaforo === $clave)>{{ $e[0] }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-marca">Filtrar</button>
    </form>

    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead><tr><th scope="col">Repuesto</th><th scope="col">Sucursal</th><th scope="col">Ubicación</th><th scope="col" class="num">Stock</th><th scope="col" class="num">Mínimo</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Corregir</span></th></tr></thead>
            <tbody>
                @forelse ($items as $i)
                    @php $e = $estados[$i->semaforo()]; @endphp
                    <tr>
                        <td><span class="font-mono text-sm text-acento-oscuro">{{ $i->producto->codigo }}</span><br>{{ $i->producto->nombre }}</td>
                        <td>{{ $sucursalNombres[$i->sucursal_id] ?? '—' }}</td>
                        <td>{{ $i->ubicacion ?: '—' }}</td>
                        <td class="num font-semibold">{{ rtrim(rtrim(number_format((float) $i->stock, 2), '0'), '.') }}</td>
                        <td class="num text-tinta-suave">{{ rtrim(rtrim(number_format((float) $i->stock_minimo, 2), '0'), '.') }}</td>
                        <td><span class="insignia {{ $e[3] }}"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $e[4] }}"/></svg>{{ $e[0] }}</span></td>
                        <td class="min-w-[9rem]">
                            @if (auth()->user()->tienePermiso('inventario.ajustar'))
                                <details class="group">
                                    <summary class="btn-secundario cursor-pointer list-none px-3">Ajustar</summary>
                                    <div class="mt-2 space-y-3 rounded-lg border border-borde bg-plomo-50 p-3 text-left">
                                        <form method="POST" action="{{ route('inventario.ajustar', $i->id) }}" class="space-y-2">
                                            @csrf
                                            <p class="text-xs font-semibold text-plomo-600">Conteo físico</p>
                                            <label class="etiqueta" for="real-{{ $i->id }}">Cantidad real contada</label>
                                            <input id="real-{{ $i->id }}" type="number" step="0.01" min="0" name="cantidad_real" value="{{ rtrim(rtrim(number_format((float) $i->stock, 2, '.', ''), '0'), '.') }}" class="campo" required>
                                            <label class="etiqueta" for="mot-{{ $i->id }}">Motivo</label>
                                            <input id="mot-{{ $i->id }}" name="motivo" maxlength="255" class="campo" placeholder="Ej. conteo físico" required>
                                            <label class="etiqueta" for="cos-{{ $i->id }}">Costo c/u (solo si sobra y no hay compras)</label>
                                            <input id="cos-{{ $i->id }}" type="number" step="0.01" min="0" name="costo_unitario" class="campo">
                                            <button class="btn-marca w-full">Guardar ajuste</button>
                                        </form>
                                        <form method="POST" action="{{ route('inventario.minimo', $i->id) }}" class="space-y-2 border-t border-plomo-200 pt-3">
                                            @csrf
                                            <label class="etiqueta" for="min-{{ $i->id }}">Avisar cuando baje de</label>
                                            <input id="min-{{ $i->id }}" type="number" step="0.01" min="0" name="stock_minimo" value="{{ rtrim(rtrim(number_format((float) $i->stock_minimo, 2, '.', ''), '0'), '.') }}" class="campo" required>
                                            <button class="btn-secundario w-full">Guardar mínimo</button>
                                        </form>
                                    </div>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-tinta-suave">No hay repuestos con este filtro. Si todavía no ha comprado nada: cree el producto, registre la compra y recíbala; así aparece aquí con su stock.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-app-layout>
