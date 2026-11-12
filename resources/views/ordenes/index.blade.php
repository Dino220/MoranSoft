<x-app-layout titulo="Órdenes de servicio">
    <x-slot name="header">Órdenes de servicio</x-slot>
    <div class="mb-4 flex justify-end"><x-filtro-sucursal :sucursales="$sucursales" :actual="$sucursalId" /></div>


    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="sucursal" value="{{ $sucursalId }}">
        <div>
            <label for="q" class="etiqueta">Número de orden</label>
            <input id="q" name="q" value="{{ $buscar }}" class="campo w-48" placeholder="Ej. OS-0001">
        </div>
        <div>
            <label for="estado" class="etiqueta">Estado</label>
            <select id="estado" name="estado" class="campo w-56">
                <option value="">Todos</option>
                @foreach (\App\Models\OrdenServicio::ESTADOS_TEXTO as $clave => $texto)
                    <option value="{{ $clave }}" @selected($estado === $clave)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <label for="mias" class="flex min-h-[2.75rem] items-center gap-2 text-sm font-semibold">
            <input id="mias" type="checkbox" name="mias" value="1" @checked($mias) @disabled($obligadoAMias) class="rounded border-borde text-acento focus:ring-acento">
            Solo mis órdenes
        </label>
        <button class="btn-marca">Filtrar</button>
        @if ($estado || $buscar !== '' || ($mias && ! $obligadoAMias))
            <a href="{{ route('ordenes.index') }}" class="btn-secundario">Quitar filtros</a>
        @endif
    </form>

    <div class="panel">
        @include('ordenes.partials.tabla')
    </div>
    <div class="mt-4">{{ $ordenes->links() }}</div>
</x-app-layout>
