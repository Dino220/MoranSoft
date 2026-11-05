<x-app-layout titulo="Insumos base">
    <x-slot name="header">Insumos base de cada trabajo</x-slot>
    <x-slot name="acciones"><a href="{{ route('productos.index') }}" class="btn-secundario">Ver productos</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Lo que se gasta en <strong>cualquier</strong> reparación: estaño, flux, alcohol… Su costo se suma automáticamente al precio sugerido de cada servicio, así la cotización nunca sale sin ellos. Se valoran al último costo de compra de la sucursal.</p>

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
