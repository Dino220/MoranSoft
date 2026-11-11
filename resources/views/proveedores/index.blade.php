<x-app-layout titulo="Proveedores">
    <x-slot name="header">Proveedores</x-slot>
    <x-slot name="acciones"><a href="{{ route('proveedores.create') }}" class="btn-primario brilla">Nuevo proveedor</a></x-slot>

    <form method="GET" class="mb-4 flex max-w-md gap-2">
        <input name="q" value="{{ $buscar }}" class="campo" placeholder="Buscar por nombre o RUC" aria-label="Buscar proveedor">
        <button class="btn-secundario">Buscar</button>
    </form>

    @if ($proveedores->isEmpty())
        <div class="panel p-8 text-center text-plomo-600">Todavía no hay proveedores. Cree el primero o regístrelo al hacer una compra.</div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($proveedores as $p)
                @php($c = $compras->get($p->id))
                <article @class(['panel tarjeta border-t-4 p-5', 'border-t-acento' => $p->activo, 'border-t-plomo-400 opacity-80' => ! $p->activo])>
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-display text-lg font-semibold text-marca">{{ $p->nombre }}</h2>
                        @if ($p->activo)
                            <span class="insignia border-exito/40 bg-exito/10 text-exito">✓ Activo</span>
                        @else
                            <span class="insignia border-plomo-400 bg-plomo-100 text-plomo-700">Desactivado</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm text-plomo-600">RUC: {{ $p->ruc ?: '—' }}</p>
                    <p class="text-sm text-plomo-600">{{ $p->telefono ?: 'Sin teléfono' }} · {{ $p->email ?: 'Sin correo' }}</p>
                    <p class="mt-2 text-sm">
                        @forelse ($p->sucursales as $s)
                            <span class="insignia border-marca/30 bg-marca/5 text-marca">{{ $s->codigo }}@if ($s->pivot->es_principal) ★@endif</span>
                        @empty
                            <span class="text-plomo-600">Sin sucursales asignadas</span>
                        @endforelse
                    </p>
                    <p class="mt-2 text-sm"><b class="tabular-nums">{{ $c->total ?? 0 }}</b> compras @if ($c) · última {{ \Illuminate\Support\Carbon::parse($c->ultima)->format('d/m/Y') }}@endif</p>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('proveedores.edit', $p->id) }}" class="btn-secundario px-3">Editar</a>
                        <form method="POST" action="{{ route('proveedores.activo', $p->id) }}">@csrf<button class="btn-secundario px-3">{{ $p->activo ? 'Desactivar' : 'Activar' }}</button></form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
