<x-app-layout titulo="Casos de cotización">
    <x-slot name="header">Casos de cotización</x-slot>
    <x-slot name="acciones"><a href="{{ route('casos.create') }}" class="btn-marca">Nuevo caso</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Cada caso es una falla frecuente: sus síntomas, la causa probable y <strong>cómo se arma el precio</strong>. El asistente los usa al cotizar y al diagnosticar. Puede cambiar cualquiera: los casos base se copian para su taller y el original no se toca.</p>

    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Caso</th><th scope="col">Síntomas</th><th scope="col">Cómo se cobra</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($casos as $c)
                    @php
                        $modo = $c->modo_precio ?: 'servicio';
                        $detalle = match ($modo) {
                            'repuesto' => ($productos[$c->producto_sugerido_id] ?? 'Repuesto sin elegir').($c->mano_obra_incluida !== null ? ' + $'.number_format((float) $c->mano_obra_incluida, 2).' de mano de obra' : ' + mano de obra del producto o categoría'),
                            'fijo' => '$'.number_format((float) $c->precio_fijo, 2),
                            default => $servicios[$c->servicio_codigo] ?? 'Servicio sin elegir',
                        };
                    @endphp
                    <tr @class(['opacity-60' => ! $c->activo])>
                        <td class="font-medium">{{ $c->nombre }}<br>
                            <span class="text-xs text-plomo-600">{{ $c->taller_id === null ? 'Caso base' : ($c->reemplaza_id ? 'Personalizado' : 'Propio') }}</span></td>
                        <td class="max-w-xs text-sm">{{ implode(', ', (array) $c->sintomas) }}</td>
                        <td class="text-sm"><span class="insignia">{{ \App\Models\ReglaAgente::MODOS[$modo] ?? $modo }}</span><br>{{ $detalle }}</td>
                        <td>{{ $c->activo ? 'Activo' : 'Desactivado' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('casos.edit', $c->id) }}" class="btn-secundario px-3">Editar</a>
                            <form method="POST" action="{{ route('casos.activo', $c->id) }}" class="inline">@csrf<button class="btn-secundario px-3">{{ $c->activo ? 'Desactivar' : 'Activar' }}</button></form>
                            @if ($c->taller_id !== null)
                                <form method="POST" action="{{ route('casos.destroy', $c->id) }}" class="inline" onsubmit="return confirm('{{ $c->reemplaza_id ? '¿Restaurar el caso base?' : '¿Quitar este caso?' }}')">@csrf @method('DELETE')<button class="btn-secundario px-3">{{ $c->reemplaza_id ? 'Restaurar base' : 'Quitar' }}</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-tinta-suave">Aún no hay casos. Cree el primero con “Nuevo caso”.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
