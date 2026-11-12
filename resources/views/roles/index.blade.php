<x-app-layout titulo="Roles y permisos">
    <x-slot name="header">Roles y permisos</x-slot>
    <x-slot name="acciones"><a href="{{ route('roles.create') }}" class="btn-primario brilla">Nuevo rol</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-plomo-600">Los roles del sistema vienen definidos y no se modifican. Cree un rol propio para dar a una persona solo los permisos que necesita. Nadie puede dar un permiso que no tiene.</p>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $r)
            <article class="panel tarjeta p-5">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="font-display text-lg font-semibold text-marca">{{ $r->nombre }}</h2>
                    @if ($r->es_sistema)<span class="insignia border-marca/40 bg-marca text-white">Sistema</span>@else<span class="insignia border-cielo/40 bg-cielo/10 text-marca">Propio</span>@endif
                </div>
                <p class="mt-1 text-sm text-plomo-600">{{ $r->descripcion ?: 'Sin descripción' }}</p>
                <p class="mt-3 text-sm">
                    <b class="tabular-nums">{{ $r->nombre === 'PROPIETARIO' && $r->es_sistema ? $totalPermisos : $r->permisos_count }}</b> permisos ·
                    <b class="tabular-nums">{{ $usuarios[$r->id] ?? 0 }}</b> personas
                </p>
                @unless ($r->es_sistema)
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('roles.edit', $r->id) }}" class="btn-secundario px-3">Editar</a>
                        <form method="POST" action="{{ route('roles.destroy', $r->id) }}" onsubmit="return confirm('¿Eliminar este rol?')">@csrf @method('DELETE')<button class="btn-secundario px-3">Eliminar</button></form>
                    </div>
                @else
                    <a href="{{ route('roles.edit', $r->id) }}" class="mt-4 inline-block text-sm text-marca underline">Ver permisos</a>
                @endunless
            </article>
        @endforeach
    </div>
</x-app-layout>
