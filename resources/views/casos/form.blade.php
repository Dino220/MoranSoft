@php
    $sintomasTexto = old('sintomas', $caso ? implode("\n", (array) $caso->sintomas) : '');
    $modoActual = old('modo_precio', $caso->modo_precio ?? 'repuesto');
@endphp
<x-app-layout :titulo="$caso ? 'Editar caso' : 'Nuevo caso'">
    <x-slot name="header">{{ $caso ? 'Editar caso' : 'Nuevo caso de cotización' }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('casos.index') }}" class="btn-secundario">Volver</a></x-slot>

    <form method="POST" action="{{ $caso ? route('casos.update', $caso->id) : route('casos.store') }}" class="panel max-w-3xl space-y-5 p-6" x-data="{ modo: @js($modoActual) }">
        @csrf
        @if ($caso) @method('PUT') @endif

        @if ($caso && $caso->taller_id === null)
            <p class="rounded-md border border-borde bg-plomo-50 px-3 py-2 text-sm">Este es un caso base. Al guardar se crea una copia solo para su taller; el original no cambia.</p>
        @endif

        <div>
            <label for="nombre" class="etiqueta">Nombre de la falla</label>
            <input id="nombre" name="nombre" value="{{ old('nombre', $caso->nombre ?? '') }}" required maxlength="150" class="campo" placeholder="Ej.: TV no enciende">
            @error('nombre')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="sintomas" class="etiqueta">Síntomas que dice el cliente (uno por línea)</label>
            <textarea id="sintomas" name="sintomas" rows="4" class="campo" required placeholder="no enciende&#10;no prende&#10;luz roja parpadea">{{ $sintomasTexto }}</textarea>
            <p class="mt-1 text-sm text-plomo-600">Si el cliente o el técnico escriben alguna de estas frases, el asistente sugiere este caso.</p>
            @error('sintomas')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="causa_probable" class="etiqueta">Causa probable</label>
                <textarea id="causa_probable" name="causa_probable" rows="2" class="campo" required>{{ old('causa_probable', $caso->causa_probable ?? '') }}</textarea>
                @error('causa_probable')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="accion_sugerida" class="etiqueta">Qué se hace</label>
                <textarea id="accion_sugerida" name="accion_sugerida" rows="2" class="campo" required>{{ old('accion_sugerida', $caso->accion_sugerida ?? '') }}</textarea>
                @error('accion_sugerida')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset class="space-y-3 rounded-lg border border-borde p-4">
            <legend class="px-1 text-sm font-semibold">¿Cómo se arma el precio?</legend>
            <label class="flex items-start gap-2"><input type="radio" name="modo_precio" value="repuesto" x-model="modo" class="mt-1"><span><b>Repuesto con mano de obra incluida</b> <span class="text-sm text-plomo-600">— como lo cotiza hoy el taller: el cliente ve un solo valor.</span></span></label>
            <label class="flex items-start gap-2"><input type="radio" name="modo_precio" value="servicio" x-model="modo" class="mt-1"><span><b>Servicio calculado por costeo</b> <span class="text-sm text-plomo-600">— insumos + insumos base + mano de obra + margen.</span></span></label>
            <label class="flex items-start gap-2"><input type="radio" name="modo_precio" value="fijo" x-model="modo" class="mt-1"><span><b>Tarifa fija</b> <span class="text-sm text-plomo-600">— un valor que usted define (revisión, reballing…).</span></span></label>
            @error('modo_precio')<p class="text-sm text-peligro">{{ $message }}</p>@enderror

            <div x-show="modo === 'repuesto'" x-cloak class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="producto_sugerido_id" class="etiqueta">Repuesto</label>
                    <select id="producto_sugerido_id" name="producto_sugerido_id" class="campo">
                        <option value="">— elegir —</option>
                        @foreach ($productos as $p)<option value="{{ $p->id }}" @selected((string) old('producto_sugerido_id', $caso->producto_sugerido_id ?? '') === (string) $p->id)>{{ $p->nombre }} ({{ $p->codigo }})</option>@endforeach
                    </select>
                    @error('producto_sugerido_id')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mano_obra_incluida" class="etiqueta">Mano de obra incluida ($)</label>
                    <input id="mano_obra_incluida" name="mano_obra_incluida" type="number" step="0.01" min="0" class="campo" value="{{ old('mano_obra_incluida', $caso->mano_obra_incluida ?? '') }}" placeholder="Vacío = la del producto o categoría">
                </div>
            </div>
            <div x-show="modo === 'servicio' || modo === 'fijo'" x-cloak>
                <label for="servicio_codigo" class="etiqueta"><span x-text="modo === 'fijo' ? 'Servicio (opcional, solo para el nombre de la línea)' : 'Servicio'"></span></label>
                <select id="servicio_codigo" name="servicio_codigo" class="campo">
                    <option value="">— ninguno —</option>
                    @foreach ($servicios as $s)<option value="{{ $s->codigo }}" @selected(old('servicio_codigo', $caso->servicio_codigo ?? '') === $s->codigo)>{{ $s->nombre }}</option>@endforeach
                </select>
                @error('servicio_codigo')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div x-show="modo === 'fijo'" x-cloak>
                <label for="precio_fijo" class="etiqueta">Tarifa fija ($, sin IVA)</label>
                <input id="precio_fijo" name="precio_fijo" type="number" step="0.01" min="0" class="campo sm:max-w-xs" value="{{ old('precio_fijo', $caso->precio_fijo ?? '') }}">
                @error('precio_fijo')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="tipo_equipo_id" class="etiqueta">Solo para equipos tipo</label>
                <select id="tipo_equipo_id" name="tipo_equipo_id" class="campo">
                    <option value="">Todos</option>
                    @foreach ($tipos as $t)<option value="{{ $t->id }}" @selected((string) old('tipo_equipo_id', $caso->tipo_equipo_id ?? '') === (string) $t->id)>{{ $t->nombre }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="prioridad" class="etiqueta">Prioridad (1 = primero)</label>
                <input id="prioridad" name="prioridad" type="number" min="1" max="10" class="campo" required value="{{ old('prioridad', $caso->prioridad ?? 5) }}">
            </div>
            <label class="flex items-end gap-2 pb-2"><input type="checkbox" name="activo" value="1" @checked(old('activo', $caso->activo ?? true)) class="h-5 w-5 rounded border-borde text-marca focus:ring-cielo"> Activo</label>
        </div>
        <div class="flex gap-3 border-t border-plomo-200 pt-4">
            <button class="btn-primario brilla">Guardar caso</button>
            <a href="{{ route('casos.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>
</x-app-layout>
