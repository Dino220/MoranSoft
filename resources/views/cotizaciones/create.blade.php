<x-app-layout titulo="Nueva cotización">
    <x-slot name="header">Nueva cotización</x-slot>

    <form method="POST" action="{{ route('cotizaciones.guardar') }}" class="panel max-w-2xl space-y-5 p-6">
        @csrf

        <div>
            <label for="equipo_id" class="etiqueta">Equipo del cliente</label>
            <select id="equipo_id" name="equipo_id" class="campo" required>
                <option value="">Elija un equipo</option>
                @foreach ($equipos as $grupo)
                    <optgroup label="{{ trim(($grupo->first()->cliente->nombres ?? '').' '.($grupo->first()->cliente->apellidos ?? '')) ?: 'Sin cliente' }}">
                        @foreach ($grupo as $e)
                            <option value="{{ $e->id }}" @selected((int) old('equipo_id') === $e->id)>
                                {{ trim(($e->modelo->marca->nombre ?? '').' '.($e->modelo->nombre ?? '')) ?: 'Equipo' }}{{ $e->serie ? ' · serie '.$e->serie : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <p class="mt-1 text-sm text-plomo-600">El cliente se toma del equipo. Si no aparece, primero hay que registrarlo.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="sucursal_id" class="etiqueta">Sucursal</label>
                <select id="sucursal_id" name="sucursal_id" class="campo" required>
                    @foreach ($sucursales as $s)
                        <option value="{{ $s->id }}" @selected((int) old('sucursal_id') === $s->id)>{{ $s->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="validez_hasta" class="etiqueta">Válida hasta</label>
                <input id="validez_hasta" name="validez_hasta" type="date" class="campo" value="{{ old('validez_hasta', $validezPorDefecto) }}">
            </div>
        </div>

        <div>
            <label for="observaciones" class="etiqueta">Observaciones (opcional)</label>
            <textarea id="observaciones" name="observaciones" rows="3" maxlength="1000" class="campo">{{ old('observaciones') }}</textarea>
        </div>

        <div class="flex gap-3">
            <button class="btn-primario">Crear cotización</button>
            <a href="{{ route('cotizaciones.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>
</x-app-layout>
