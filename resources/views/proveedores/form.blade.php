<x-app-layout :titulo="$proveedor ? 'Editar proveedor' : 'Nuevo proveedor'">
    <x-slot name="header">{{ $proveedor ? 'Editar proveedor' : 'Nuevo proveedor' }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('proveedores.index') }}" class="btn-secundario">Volver</a></x-slot>

    <form method="POST" action="{{ $proveedor ? route('proveedores.update', $proveedor->id) : route('proveedores.store') }}" class="panel max-w-3xl space-y-4 p-6">
        @csrf
        @if ($proveedor) @method('PUT') @endif

        <div>
            <label for="nombre" class="etiqueta">Nombre o razón social</label>
            <input id="nombre" name="nombre" value="{{ old('nombre', $proveedor->nombre ?? '') }}" required maxlength="150" class="campo">
            @error('nombre')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="ruc" class="etiqueta">RUC</label>
                <input id="ruc" name="ruc" value="{{ old('ruc', $proveedor->ruc ?? '') }}" maxlength="13" inputmode="numeric" class="campo font-mono">
                @error('ruc')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="telefono" class="etiqueta">Teléfono</label>
                <input id="telefono" name="telefono" value="{{ old('telefono', $proveedor->telefono ?? '') }}" maxlength="20" class="campo">
            </div>
            <div>
                <label for="email" class="etiqueta">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email', $proveedor->email ?? '') }}" maxlength="100" class="campo">
                @error('email')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="direccion" class="etiqueta">Dirección</label>
            <input id="direccion" name="direccion" value="{{ old('direccion', $proveedor->direccion ?? '') }}" maxlength="255" class="campo">
        </div>

        <fieldset class="space-y-3 border-t border-plomo-200 pt-4">
            <legend class="font-display font-semibold text-marca">Sucursales que le compran</legend>
            @foreach ($sucursales as $s)
                @php($a = $asignadas[$s->id] ?? null)
                <div class="grid items-end gap-3 rounded-lg border border-plomo-200 p-3 sm:grid-cols-[1fr_8rem_1fr_auto]">
                    <label class="flex min-h-[2.75rem] items-center gap-2">
                        <input type="checkbox" name="sucursales[{{ $s->id }}][activa]" value="1" @checked(old("sucursales.{$s->id}.activa", $a !== null)) class="h-5 w-5 rounded border-borde text-marca">
                        <span><b class="font-mono">{{ $s->codigo }}</b> {{ $s->nombre }}</span>
                    </label>
                    <div>
                        <label class="etiqueta">Plazo (días)</label>
                        <input type="number" min="0" max="365" name="sucursales[{{ $s->id }}][plazo_entrega_dias]" value="{{ old("sucursales.{$s->id}.plazo_entrega_dias", $a?->pivot->plazo_entrega_dias) }}" class="campo">
                    </div>
                    <div>
                        <label class="etiqueta">Condiciones de pago</label>
                        <input name="sucursales[{{ $s->id }}][condiciones_pago]" maxlength="100" value="{{ old("sucursales.{$s->id}.condiciones_pago", $a?->pivot->condiciones_pago) }}" class="campo" placeholder="Contado, 15 días…">
                    </div>
                    <label class="flex min-h-[2.75rem] items-center gap-2 text-sm">
                        <input type="checkbox" name="sucursales[{{ $s->id }}][es_principal]" value="1" @checked(old("sucursales.{$s->id}.es_principal", (bool) ($a?->pivot->es_principal))) class="h-5 w-5 rounded border-borde text-marca"> Principal
                    </label>
                </div>
            @endforeach
        </fieldset>

        <div class="flex gap-3 border-t border-plomo-200 pt-4">
            <button class="btn-primario brilla">{{ $proveedor ? 'Guardar cambios' : 'Crear proveedor' }}</button>
            <a href="{{ route('proveedores.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>
</x-app-layout>
