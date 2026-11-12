<x-app-layout :titulo="$compra->numero">
    <x-slot name="header">Compra {{ $compra->numero }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('compras.index') }}" class="btn-secundario">Volver</a></x-slot>

    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <section class="panel">
            <h2 class="border-b border-borde px-5 py-3 font-semibold">Líneas</h2>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th scope="col">Producto</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Costo</th><th scope="col" class="num">Total</th></tr></thead>
                    <tbody>
                        @forelse ($compra->detalles as $d)
                            <tr>
                                <td>{{ \App\Models\Producto::withoutGlobalScopes()->find($d->producto_id)?->nombre ?? 'Producto' }}</td>
                                <td class="num">{{ rtrim(rtrim(number_format((float) $d->cantidad, 2), '0'), '.') }}</td>
                                <td class="num">${{ number_format((float) $d->precio_unitario, 2) }}</td>
                                <td class="num">${{ number_format((float) $d->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-tinta-suave">Esta compra no tiene líneas.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr class="bg-plomo-100 font-semibold"><td colspan="3" class="px-4 py-3 text-right">Total</td><td class="num px-4">${{ number_format((float) $compra->total, 2) }}</td></tr></tfoot>
                </table>
            </div>
        </section>

        <div class="space-y-6">
            <section class="panel p-5">
                <h2 class="font-semibold">Datos</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-plomo-600">Proveedor</dt><dd class="font-medium">{{ $compra->proveedor->nombre ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-plomo-600">Sucursal</dt><dd class="font-medium">{{ $compra->sucursal->nombre ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-plomo-600">Factura</dt><dd class="font-medium">{{ $compra->referencia_factura ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-plomo-600">Estado</dt><dd class="font-semibold">{{ ['BORRADOR' => 'Borrador', 'RECIBIDA' => 'Recibida', 'ANULADA' => 'Anulada'][$compra->estado] ?? $compra->estado }}</dd></div>
                </dl>
            </section>

            @if ($compra->estado === 'BORRADOR')
                <section class="panel p-5">
                    <h2 class="font-semibold">Acciones</h2>
                    <form method="POST" action="{{ route('compras.recibir', $compra->id) }}" class="mt-3">
                        @csrf
                        <button class="btn-primario brilla w-full">Recibir compra</button>
                        <p class="mt-2 text-sm text-plomo-600">Cada línea entra al inventario como un lote con su costo.</p>
                    </form>
                    <form method="POST" action="{{ route('compras.anular', $compra->id) }}" class="mt-5 space-y-2 border-t border-plomo-200 pt-4">
                        @csrf
                        <label for="motivo" class="etiqueta">Motivo para anular</label>
                        <input id="motivo" name="motivo" required maxlength="255" class="campo">
                        <button class="btn-peligro w-full">Anular compra</button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
