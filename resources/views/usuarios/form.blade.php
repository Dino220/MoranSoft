@php
    $sel = collect(old('sucursales', $asignadas))->map(fn ($v) => (int) $v)->all();
@endphp
<x-app-layout :titulo="$usuario ? 'Editar usuario' : 'Nuevo usuario'">
    <x-slot name="header">{{ $usuario ? 'Editar usuario' : 'Nuevo usuario' }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('usuarios.index') }}" class="btn-secundario">Volver</a></x-slot>

    <form method="POST" action="{{ $usuario ? route('usuarios.update', $usuario->id) : route('usuarios.store') }}" class="panel max-w-3xl space-y-4 p-6">
        @csrf
        @if ($usuario) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nombres" class="etiqueta">Nombres</label>
                <input id="nombres" name="nombres" value="{{ old('nombres', $usuario->nombres ?? '') }}" required maxlength="100" class="campo">
                @error('nombres')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="apellidos" class="etiqueta">Apellidos</label>
                <input id="apellidos" name="apellidos" value="{{ old('apellidos', $usuario->apellidos ?? '') }}" required maxlength="100" class="campo">
                @error('apellidos')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cedula" class="etiqueta">Cédula</label>
                <input id="cedula" name="cedula" value="{{ old('cedula', $usuario->cedula ?? '') }}" required maxlength="10" inputmode="numeric" class="campo font-mono" @disabled($usuario)>
                @error('cedula')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="etiqueta">Correo (para ingresar)</label>
                <input id="email" type="email" name="email" value="{{ old('email', $usuario->email ?? '') }}" required maxlength="150" class="campo">
                @error('email')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="telefono" class="etiqueta">Teléfono</label>
                <input id="telefono" name="telefono" value="{{ old('telefono', $usuario->telefono ?? '') }}" maxlength="20" class="campo">
            </div>
            <div>
                <label for="rol_id" class="etiqueta">Rol</label>
                <select id="rol_id" name="rol_id" class="campo" required>
                    @foreach ($roles as $r)<option value="{{ $r->id }}" @selected((int) old('rol_id', $usuario->rol_id ?? 0) === $r->id)>{{ $r->nombre }}</option>@endforeach
                </select>
                @error('rol_id')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="especialidad" class="etiqueta">Especialidad (técnicos)</label>
                <input id="especialidad" name="especialidad" value="{{ old('especialidad', $usuario->especialidad ?? '') }}" maxlength="100" class="campo" placeholder="Ej. Pantallas y fuentes">
            </div>
            <div>
                <label for="costo_hora" class="etiqueta">Costo por hora ($)</label>
                <input id="costo_hora" type="number" step="0.01" min="0" name="costo_hora" value="{{ old('costo_hora', $usuario->costo_hora ?? '') }}" class="campo">
            </div>
            <div class="sm:col-span-2">
                <label for="password" class="etiqueta">{{ $usuario ? 'Nueva contraseña (déjela vacía para no cambiarla)' : 'Contraseña inicial' }}</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" @required(! $usuario) class="campo">
                @error('password')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset class="space-y-2 border-t border-plomo-200 pt-4">
            <legend class="font-display font-semibold text-marca">Sucursales donde trabaja</legend>
            @error('sucursales')<p class="text-sm text-peligro">{{ $message }}</p>@enderror
            @foreach ($sucursales as $s)
                <div class="flex flex-wrap items-center gap-4">
                    <label class="flex min-h-[2.5rem] items-center gap-2">
                        <input type="checkbox" name="sucursales[]" value="{{ $s->id }}" @checked(in_array($s->id, $sel, true)) class="h-5 w-5 rounded border-borde text-marca">
                        <span><b class="font-mono">{{ $s->codigo }}</b> {{ $s->nombre }}</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-plomo-600">
                        <input type="radio" name="principal" value="{{ $s->id }}" @checked((int) old('principal', $principal ?? 0) === $s->id) class="h-4 w-4 text-marca"> Principal
                    </label>
                </div>
            @endforeach
        </fieldset>

        <div class="flex gap-3 border-t border-plomo-200 pt-4">
            <button class="btn-primario brilla">{{ $usuario ? 'Guardar cambios' : 'Crear usuario' }}</button>
            <a href="{{ route('usuarios.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>
</x-app-layout>
