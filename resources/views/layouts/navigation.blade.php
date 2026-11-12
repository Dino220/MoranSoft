@php
    $usuario = Auth::user();
    $tallerMenu = \App\Models\Taller::query()->find($usuario->taller_id);
    $enlaces = [
        ['ruta' => 'dashboard', 'patron' => 'dashboard', 'texto' => 'Panel', 'permisos' => null, 'icono' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
        ['ruta' => 'mesa.index', 'patron' => 'mesa.*', 'texto' => 'Mesa de trabajo', 'permisos' => ['mesa.operar'], 'icono' => 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63M2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26'],
        ['ruta' => 'ordenes.index', 'patron' => 'ordenes.*', 'texto' => 'Órdenes de servicio', 'permisos' => ['ordenes.crear', 'ordenes.cambiar_estado', 'ordenes.asignar', 'mesa.operar'], 'icono' => 'M9 5h10M9 12h10M9 19h10M5 5h.01M5 12h.01M5 19h.01'],
        ['ruta' => 'avisos.index', 'patron' => 'avisos.*', 'texto' => 'Avisos al cliente', 'permisos' => ['ordenes.crear', 'ordenes.cambiar_estado', 'cotizacion.emitir'], 'icono' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0'],
        ['ruta' => 'cotizaciones.index', 'patron' => 'cotizaciones.*', 'texto' => 'Cotizaciones', 'permisos' => ['cotizacion.emitir'], 'icono' => 'M7 3h8l4 4v14H7zM15 3v4h4M10 12h6M10 16h6'],
        ['ruta' => 'productos.index', 'patron' => 'productos.*', 'texto' => 'Productos', 'permisos' => ['compras.registrar', 'inventario.ajustar'], 'icono' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['ruta' => 'casos.index', 'patron' => 'casos.*', 'texto' => 'Casos de cotización', 'permisos' => ['reglas.gestionar', 'servicios.gestionar'], 'icono' => 'M8 9h8M8 13h5M5 4h14a1 1 0 011 1v11a1 1 0 01-1 1h-7l-4 4v-4H5a1 1 0 01-1-1V5a1 1 0 011-1z'],
        ['ruta' => 'costeo.index', 'patron' => 'costeo.*', 'texto' => 'Costeo', 'permisos' => ['servicios.gestionar'], 'icono' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        ['ruta' => 'proveedores.index', 'patron' => 'proveedores.*', 'texto' => 'Proveedores', 'permisos' => ['compras.registrar'], 'icono' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-6.13a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z'],
        ['ruta' => 'compras.index', 'patron' => 'compras.*', 'texto' => 'Compras', 'permisos' => ['compras.registrar'], 'icono' => 'M3 3h2l.4 2M7 13h10l3-8H5.4M7 13L5.4 5M7 13l-2 4h13M9 21a1 1 0 100-2 1 1 0 000 2zM17 21a1 1 0 100-2 1 1 0 000 2z'],
        ['ruta' => 'sucursales.index', 'patron' => 'sucursales.*', 'texto' => 'Sucursales', 'permisos' => ['parametros.editar'], 'icono' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 10h.01M15 10h.01'],
        ['ruta' => 'empresa.edit', 'patron' => 'empresa.*', 'texto' => 'Empresa y logo', 'permisos' => ['parametros.editar'], 'icono' => 'M3 21h18M6 21V10l6-4 6 4v11M10 21v-5h4v5'],
        ['ruta' => 'roles.index', 'patron' => 'roles.*', 'texto' => 'Roles y permisos', 'permisos' => ['roles.gestionar'], 'icono' => 'M9 12l2 2 4-4m5.6-4A11.96 11.96 0 0112 2.9 11.96 11.96 0 013.4 6 12 12 0 003 9c0 5.6 3.8 10.3 9 11.6 5.2-1.3 9-6 9-11.6 0-1-.1-2-.4-3z'],
        ['ruta' => 'parametros.edit', 'patron' => 'parametros.*', 'texto' => 'Parámetros', 'permisos' => ['parametros.editar'], 'icono' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4'],
        ['ruta' => 'usuarios.index', 'patron' => 'usuarios.*', 'texto' => 'Usuarios', 'permisos' => ['usuarios.gestionar'], 'icono' => 'M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-5.13a3 3 0 11-6 0 3 3 0 016 0zm6 2a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
        ['ruta' => 'equilibrio.index', 'patron' => 'equilibrio.*', 'texto' => 'Punto de equilibrio', 'permisos' => ['reportes.ver'], 'icono' => 'M12 3v18M5 8l-2 6a3 3 0 006 0L7 8m10 0l-2 6a3 3 0 006 0l-2-6M5 8h14'],
        ['ruta' => 'reportes.index', 'patron' => 'reportes.*', 'texto' => 'Reportes', 'permisos' => ['reportes.ver'], 'icono' => 'M4 20h16M7 16V9M12 16V5M17 16v-4'],
        ['ruta' => 'abandonos.index', 'patron' => 'abandonos.*', 'texto' => 'Equipos no retirados', 'permisos' => ['inventario.ajustar', 'ordenes.entregar'], 'icono' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['ruta' => 'reabastecimiento.index', 'patron' => 'reabastecimiento.*', 'texto' => 'Qué falta comprar', 'permisos' => ['inventario.ver'], 'icono' => 'M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'],
        ['ruta' => 'inventario.index', 'patron' => 'inventario.*', 'texto' => 'Inventario', 'permisos' => ['inventario.ver'], 'icono' => 'M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10'],
    ];
    $visibles = array_filter($enlaces, function ($e) use ($usuario) {
        if ($e['permisos'] === null) {
            return true;
        }
        foreach ($e['permisos'] as $codigo) {
            if ($usuario->tienePermiso($codigo)) {
                return true;
            }
        }

        return false;
    });
@endphp

<div x-show="menu" x-cloak class="fixed inset-0 z-30 bg-plomo-900/60 lg:hidden" @click="menu = false" @keydown.escape.window="menu = false"></div>

<aside
    id="menu-principal"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-borde bg-white transition-transform lg:static lg:translate-x-0"
    :class="{ 'translate-x-0': menu }"
    aria-label="Navegación principal">
    <div class="flex items-center gap-3 px-5 py-5">
        <x-logo class="h-10 w-10" />
        <div class="leading-tight">
            <p class="font-display text-lg font-semibold text-marca">{{ $tallerMenu?->nombre ?? 'MORANSOFT' }}</p>
            <p class="text-sm text-plomo-600">Taller de televisores</p>
        </div>
    </div>
    <div class="barras-prueba h-1.5" aria-hidden="true"></div>

    <nav class="flex-1 space-y-1 px-3 py-4">
        @foreach ($visibles as $e)
            @php $activo = request()->routeIs($e['patron']); @endphp
            <a href="{{ route($e['ruta']) }}"
               @class([
                   'nav-item group flex min-h-[2.75rem] items-center gap-3 rounded-md border-l-4 px-3 py-2 text-sm font-semibold transition-colors',
                   'border-cielo bg-marca text-white' => $activo,
                   'border-transparent text-plomo-600 hover:bg-plomo-100 hover:text-marca' => ! $activo,
               ])
               @if ($activo) aria-current="page" @endif>
                <svg class="h-5 w-5 shrink-0 transition-transform duration-200 group-hover:scale-125 group-hover:-rotate-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $e['icono'] }}"/></svg>
                {{ $e['texto'] }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-borde bg-plomo-50 px-5 py-4">
        <p class="truncate text-sm font-semibold text-marca">{{ trim($usuario->nombres.' '.$usuario->apellidos) }}</p>
        <p class="truncate text-sm text-plomo-600">{{ $usuario->email }}</p>
        <div class="mt-3 flex gap-2">
            <a href="{{ route('profile.edit') }}" class="btn-secundario px-3">Mi perfil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-secundario px-3">Cerrar sesión</button>
            </form>
        </div>
    </div>
</aside>
