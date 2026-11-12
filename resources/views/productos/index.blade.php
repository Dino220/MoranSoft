<x-app-layout titulo="Productos">
    <x-slot name="header">Productos</x-slot>
    <x-slot name="acciones">
        @if (auth()->user()->tienePermiso('servicios.gestionar'))<a href="{{ route('insumos-base.index') }}" class="btn-secundario">Insumos base</a>@endif
        <a href="{{ route('categorias.index') }}" class="btn-secundario">Categorías</a>
        <a href="{{ route('productos.create') }}" class="btn-primario brilla">Nuevo producto</a>
    </x-slot>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div><label for="q" class="etiqueta">Buscar</label><input id="q" name="q" value="{{ $buscar }}" class="campo w-64" placeholder="Código o nombre"></div>
        <button class="btn-marca">Buscar</button>
    </form>

    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead><tr><th scope="col">Código</th><th scope="col">Producto</th><th scope="col" class="num">Costo (última compra)</th><th scope="col" class="num">Precio venta</th><th scope="col" class="num">IVA</th><th scope="col" class="num">Stock total</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @forelse ($productos as $p)
                    <tr>
                        <td class="font-mono text-sm text-acento-oscuro">{{ $p->codigo }}</td>
                        <td class="font-medium">{{ $p->nombre }}<br><span class="text-xs text-plomo-600">{{ $p->unidad }}</span></td>
                        <td class="num">{!! isset($costos[$p->id]) ? '$'.number_format((float) $costos[$p->id], 2) : '<span class="text-[#8a5a00]">sin compras</span>' !!}</td>
                        <td class="num">${{ number_format((float) $p->precio_venta, 2) }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $p->iva_porcentaje, 2), '0'), '.') }}%</td>
                        <td class="num font-semibold">{{ rtrim(rtrim(number_format((float) ($existencias[$p->id] ?? 0), 2), '0'), '.') }}</td>
                        <td>{!! $p->activo ? '<span class="insignia border-exito/40 bg-exito/10 text-exito">✓ Activo</span>' : '<span class="insignia border-plomo-400 bg-plomo-100 text-plomo-700">Inactivo</span>' !!}</td>
                        <td class="text-right"><a href="{{ route('productos.edit', $p->id) }}" class="btn-secundario px-3">Editar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-tinta-suave">Todavía no hay productos. Cree el primero para poder comprarlo y tenerlo en el inventario.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $productos->links() }}</div>
</x-app-layout>
