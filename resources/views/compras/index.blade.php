<x-app-layout titulo="Compras">
    <x-slot name="header">Compras</x-slot>
    <x-slot name="acciones"><a href="{{ route('compras.create') }}" class="btn-primario brilla">Nueva compra</a></x-slot>
    <div class="mb-4 flex justify-end"><x-filtro-sucursal :sucursales="$sucursales" :actual="$sucursalId" /></div>


    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="sucursal" value="{{ $sucursalId }}">
        <div>
            <label for="estado" class="etiqueta">Estado</label>
            <select id="estado" name="estado" class="campo w-48">
                <option value="">Todas</option>
                @foreach (['BORRADOR' => 'Borrador', 'RECIBIDA' => 'Recibida', 'ANULADA' => 'Anulada'] as $k => $t)
                    <option value="{{ $k }}" @selected($estado === $k)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-marca">Filtrar</button>
    </form>

    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead><tr><th scope="col">Compra</th><th scope="col">Proveedor</th><th scope="col">Sucursal</th><th scope="col">Estado</th><th scope="col" class="num">Total</th><th scope="col">Fecha</th></tr></thead>
            <tbody>
                @forelse ($compras as $c)
                    <tr>
                        <td><a href="{{ route('compras.show', $c->id) }}" class="font-mono text-sm font-medium text-acento-oscuro hover:underline">{{ $c->numero }}</a></td>
                        <td>{{ $c->proveedor->nombre ?? '—' }}</td>
                        <td>{{ $c->sucursal->nombre ?? '—' }}</td>
                        <td><span @class(['insignia', 'border-alerta/50 bg-alerta/15 text-[#8a5a00]' => $c->estado === 'BORRADOR', 'border-exito/40 bg-exito/10 text-exito' => $c->estado === 'RECIBIDA', 'border-plomo-400 bg-plomo-100 text-plomo-700' => $c->estado === 'ANULADA'])>{{ ['BORRADOR' => 'Borrador', 'RECIBIDA' => 'Recibida', 'ANULADA' => 'Anulada'][$c->estado] ?? $c->estado }}</span></td>
                        <td class="num">${{ number_format((float) $c->total, 2) }}</td>
                        <td class="whitespace-nowrap text-tinta-suave">{{ $c->fecha_compra?->format('d/m/Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-tinta-suave">No hay compras con este filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $compras->links() }}</div>
</x-app-layout>
