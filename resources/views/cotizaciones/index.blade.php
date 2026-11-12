<x-app-layout titulo="Cotizaciones">
    <x-slot name="header">Cotizaciones</x-slot>
    <x-slot name="acciones">
        <a href="{{ route('cotizaciones.crear') }}" class="btn-primario">Nueva cotización</a>
    </x-slot>
    <div class="mb-4 flex justify-end"><x-filtro-sucursal :sucursales="$sucursales" :actual="$sucursalId" /></div>


    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="sucursal" value="{{ $sucursalId }}">
        <div>
            <label for="estado" class="etiqueta">Estado</label>
            <select id="estado" name="estado" class="campo w-56">
                <option value="">Todas</option>
                @foreach (['BORRADOR' => 'Borrador', 'ENVIADA' => 'Enviada', 'APROBADA' => 'Aprobada', 'RECHAZADA' => 'Rechazada', 'CONVERTIDA' => 'Convertida en orden'] as $clave => $texto)
                    <option value="{{ $clave }}" @selected($estado === $clave)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-marca">Filtrar</button>
    </form>

    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead><tr><th scope="col">Cotización</th><th scope="col">Cliente</th><th scope="col">Estado</th><th scope="col" class="num">Total</th><th scope="col">Validez</th></tr></thead>
            <tbody>
                @forelse ($cotizaciones as $c)
                    <tr>
                        <td>
                            <a href="{{ route('cotizaciones.show', $c->id) }}" class="font-mono text-sm font-medium text-acento-oscuro hover:underline">{{ $c->numero }}</a>
                            <span class="ml-2 inline-flex items-center rounded-full bg-cielo/15 px-2 py-0.5 text-xs font-medium text-acento-oscuro">{{ $c->sucursal->nombre ?? '—' }}</span>
                            @if ($c->requiere_autorizacion && ! $c->autorizada_por_usuario_id && $c->estado === 'BORRADOR')
                                <span class="ml-2 text-xs font-semibold text-[#8a5a00]">Precio bajo el mínimo</span>
                            @endif
                        </td>
                        <td>{{ trim(($c->cliente->nombres ?? '').' '.($c->cliente->apellidos ?? '')) ?: '—' }}</td>
                        <td><x-estado :valor="$c->estado" /></td>
                        <td class="num">${{ number_format((float) $c->total, 2) }}</td>
                        <td class="whitespace-nowrap text-tinta-suave">{{ $c->validez_hasta?->format('d/m/Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-tinta-suave">No hay cotizaciones con este filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $cotizaciones->links() }}</div>
</x-app-layout>
