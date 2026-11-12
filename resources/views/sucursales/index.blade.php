<x-app-layout titulo="Sucursales">
    <x-slot name="header">Sucursales</x-slot>
    <x-slot name="acciones"><a href="{{ route('sucursales.create') }}" class="btn-primario brilla">Nueva sucursal</a></x-slot>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($sucursales as $s)
            <article @class(['panel tarjeta border-t-4 p-5', 'border-t-acento' => $s->activo, 'border-t-plomo-400 opacity-80' => ! $s->activo])>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-mono text-sm font-semibold text-acento-oscuro">{{ $s->codigo }}</p>
                        <h2 class="font-display text-lg font-semibold text-marca">{{ $s->nombre }}</h2>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        @if ($s->es_matriz)<span class="insignia border-marca/40 bg-marca text-white">Matriz</span>@endif
                        @if ($s->activo)
                            <span class="insignia border-exito/40 bg-exito/10 text-exito">✓ Activa</span>
                        @else
                            <span class="insignia border-plomo-400 bg-plomo-100 text-plomo-700">Desactivada</span>
                        @endif
                    </div>
                </div>
                <p class="mt-3 text-sm text-plomo-600">{{ $s->direccion }}</p>
                <p class="mt-1 text-sm text-plomo-600">{{ $s->telefono ?: 'Sin teléfono' }} · {{ $s->email ?: 'Sin correo' }}</p>
                <p class="mt-2 text-sm"><b class="tabular-nums">{{ $s->usuarios_count }}</b> {{ $s->usuarios_count === 1 ? 'persona asignada' : 'personas asignadas' }}</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('sucursales.edit', $s->id) }}" class="btn-secundario px-3">Editar</a>
                    <form method="POST" action="{{ route('sucursales.activo', $s->id) }}">@csrf<button class="btn-secundario px-3">{{ $s->activo ? 'Desactivar' : 'Activar' }}</button></form>
                </div>
            </article>
        @endforeach
    </div>
</x-app-layout>
