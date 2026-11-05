<x-app-layout :titulo="$sucursal ? 'Editar sucursal' : 'Nueva sucursal'">
    <x-slot name="header">{{ $sucursal ? 'Editar sucursal' : 'Nueva sucursal' }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('sucursales.index') }}" class="btn-secundario">Volver</a></x-slot>

    <form method="POST" action="{{ $sucursal ? route('sucursales.update', $sucursal->id) : route('sucursales.store') }}" class="panel max-w-2xl space-y-4 p-6">
        @csrf
        @if ($sucursal) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-[10rem_1fr]">
            <div>
                <label for="codigo" class="etiqueta">Código</label>
                <input id="codigo" name="codigo" value="{{ old('codigo', $sucursal->codigo ?? '') }}" required maxlength="10" class="campo font-mono uppercase" placeholder="Ej. SUR">
                @error('codigo')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nombre" class="etiqueta">Nombre</label>
                <input id="nombre" name="nombre" value="{{ old('nombre', $sucursal->nombre ?? '') }}" required maxlength="100" class="campo" placeholder="Ej. Sucursal Sur">
                @error('nombre')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="direccion" class="etiqueta">Dirección</label>
            <input id="direccion" name="direccion" value="{{ old('direccion', $sucursal->direccion ?? '') }}" required maxlength="255" class="campo">
            @error('direccion')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="telefono" class="etiqueta">Teléfono</label>
                <input id="telefono" name="telefono" value="{{ old('telefono', $sucursal->telefono ?? '') }}" maxlength="15" class="campo">
                @error('telefono')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="etiqueta">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email', $sucursal->email ?? '') }}" maxlength="100" class="campo">
                @error('email')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </div>
        <label class="flex min-h-[2.75rem] items-center gap-3">
            <input type="checkbox" name="es_matriz" value="1" @checked(old('es_matriz', $sucursal->es_matriz ?? false)) class="h-5 w-5 rounded border-borde text-marca focus:ring-cielo">
            <span>Es la matriz <span class="text-sm text-plomo-600">(solo una; si marca esta, la anterior deja de serlo)</span></span>
        </label>
        <div class="flex gap-3 border-t border-plomo-200 pt-4">
            <button class="btn-primario brilla">{{ $sucursal ? 'Guardar cambios' : 'Crear sucursal' }}</button>
            <a href="{{ route('sucursales.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>
</x-app-layout>
