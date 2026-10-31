@php
    $estados = [
        'rojo' => ['Sin stock', 'border-t-peligro', 'text-peligro', 'bg-peligro/10 text-peligro border-peligro/40', 'M6 6l12 12M18 6L6 18'],
        'amarillo' => ['Stock bajo', 'border-t-alerta', 'text-[#8a5a00]', 'bg-alerta/15 text-[#8a5a00] border-alerta/50', 'M12 8v5m0 3h.01'],
        'verde' => ['Stock normal', 'border-t-exito', 'text-exito', 'bg-exito/10 text-exito border-exito/40', 'M5 13l4 4L19 7'],
    ];
@endphp
<x-app-layout titulo="Inventario">
    <x-slot name="header">Inventario</x-slot>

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
            <thead><tr><th scope="col">Repuesto</th><th scope="col">Sucursal</th><th scope="col">Ubicación</th><th scope="col" class="num">Stock</th><th scope="col" class="num">Mínimo</th><th scope="col">Estado</th></tr></thead>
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
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-tinta-suave">No hay repuestos con este filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-app-layout>
