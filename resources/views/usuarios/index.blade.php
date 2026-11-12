<x-app-layout titulo="Usuarios">
    <x-slot name="header">Usuarios</x-slot>
    <x-slot name="acciones"><a href="{{ route('usuarios.create') }}" class="btn-primario brilla">Nuevo usuario</a></x-slot>

    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Sucursales</th><th scope="col">Estado</th><th scope="col">Último acceso</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($usuarios as $u)
                    <tr>
                        <td class="font-medium">{{ trim($u->nombres.' '.$u->apellidos) }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->rol->nombre ?? '—' }}</td>
                        <td>@forelse ($u->sucursales as $suc)<span class="insignia border-marca/30 bg-marca/5 text-marca">{{ $suc->codigo }}@if ($suc->pivot->es_principal) ★@endif</span> @empty<span class="text-plomo-600">—</span>@endforelse</td>
                        <td>
                            @if ($u->estaBloqueado())
                                <span class="insignia border-peligro/40 bg-peligro/10 text-peligro">✕ Bloqueada</span>
                            @elseif ($u->activo)
                                <span class="insignia border-exito/40 bg-exito/10 text-exito">✓ Activa</span>
                            @else
                                <span class="insignia border-plomo-400 bg-plomo-100 text-plomo-700">Desactivada</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-tinta-suave">{{ $u->ultimo_acceso?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('usuarios.edit', $u->id) }}" class="btn-secundario px-3">Editar</a>
                                @if ($u->estaBloqueado())
                                    <form method="POST" action="{{ route('usuarios.desbloquear', $u->id) }}">@csrf<button class="btn-marca px-3">Desbloquear</button></form>
                                @endif
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('usuarios.activo', $u->id) }}">@csrf<button class="btn-secundario px-3">{{ $u->activo ? 'Desactivar' : 'Activar' }}</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
