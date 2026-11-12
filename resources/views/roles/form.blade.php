@php
    $soloLectura = $rol && ($rol->es_sistema || $rol->taller_id === null);
    $todos = $soloLectura && $rol->nombre === 'PROPIETARIO';
    $nombresModulo = ['seguridad' => 'Seguridad', 'clientes' => 'Clientes', 'ordenes' => 'Órdenes', 'costeo' => 'Costeo', 'cotizacion' => 'Cotizaciones', 'mesa' => 'Mesa de trabajo', 'bodega' => 'Bodega', 'caja' => 'Caja', 'reportes' => 'Reportes', 'agente' => 'Agente de cotización'];
@endphp
<x-app-layout :titulo="$rol ? ($soloLectura ? 'Permisos del rol' : 'Editar rol') : 'Nuevo rol'">
    <x-slot name="header">{{ $rol ? ($soloLectura ? 'Permisos de '.$rol->nombre : 'Editar rol') : 'Nuevo rol' }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('roles.index') }}" class="btn-secundario">Volver</a></x-slot>

    <form method="POST" action="{{ $rol ? route('roles.update', $rol->id) : route('roles.store') }}" class="panel max-w-4xl space-y-5 p-6">
        @csrf
        @if ($rol) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nombre" class="etiqueta">Nombre</label>
                <input id="nombre" name="nombre" value="{{ old('nombre', $rol->nombre ?? '') }}" required maxlength="50" class="campo uppercase" @disabled($soloLectura)>
                @error('nombre')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="descripcion" class="etiqueta">Descripción</label>
                <input id="descripcion" name="descripcion" value="{{ old('descripcion', $rol->descripcion ?? '') }}" maxlength="255" class="campo" @disabled($soloLectura)>
            </div>
        </div>

        <div class="space-y-4">
            @foreach ($modulos as $modulo => $permisos)
                <fieldset class="rounded-lg border border-plomo-200 p-4">
                    <legend class="px-1 font-display font-semibold text-marca">{{ $nombresModulo[$modulo] ?? ucfirst($modulo) }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($permisos as $p)
                            <label class="flex min-h-[2.5rem] items-start gap-2 text-sm">
                                <input type="checkbox" name="permisos[]" value="{{ $p->codigo }}" class="mt-0.5 h-5 w-5 rounded border-borde text-marca"
                                    @checked($todos || in_array($p->codigo, old('permisos', $marcados), true)) @disabled($soloLectura)>
                                <span>{{ $p->descripcion }} <span class="block font-mono text-xs text-plomo-600">{{ $p->codigo }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        @unless ($soloLectura)
            <div class="flex gap-3 border-t border-plomo-200 pt-4">
                <button class="btn-primario brilla">{{ $rol ? 'Guardar cambios' : 'Crear rol' }}</button>
                <a href="{{ route('roles.index') }}" class="btn-secundario">Cancelar</a>
            </div>
        @endunless
    </form>
</x-app-layout>
