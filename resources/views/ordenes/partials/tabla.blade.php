<div class="overflow-x-auto">
    <table class="tabla">
        <thead>
            <tr><th scope="col">Orden</th><th scope="col">Cliente</th><th scope="col">Equipo</th><th scope="col">Sucursal</th><th scope="col">Estado</th><th scope="col">Ingreso</th></tr>
        </thead>
        <tbody>
            @forelse ($ordenes as $o)
                <tr>
                    <td><a href="{{ route('ordenes.show', $o->id) }}" class="font-mono text-sm font-medium text-acento-oscuro hover:underline">{{ $o->numero }}</a></td>
                    <td>{{ trim(($o->cliente->nombres ?? '').' '.($o->cliente->apellidos ?? '')) ?: '—' }}</td>
                    <td>{{ trim(($o->equipo->modelo->marca->nombre ?? '').' '.($o->equipo->modelo->nombre ?? '')) ?: '—' }}</td>
                    <td>{{ $o->sucursal->nombre ?? '—' }}</td>
                    <td><x-estado :valor="$o->estado" /></td>
                    <td class="whitespace-nowrap text-tinta-suave">{{ $o->created_at?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-tinta-suave">Todavía no hay órdenes con estos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
