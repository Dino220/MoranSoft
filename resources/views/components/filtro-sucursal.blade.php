@props(['sucursales', 'actual' => null])
@if ($sucursales->count() > 1)
    <form method="GET" class="flex items-center gap-2">
        @foreach (request()->except(['sucursal', 'page']) as $clave => $valor)
            @if (is_scalar($valor))
                <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
            @endif
        @endforeach
        <label for="filtro-sucursal" class="text-sm font-semibold text-plomo-600">Sucursal</label>
        <select id="filtro-sucursal" name="sucursal" class="campo w-52" onchange="this.form.submit()">
            <option value="">Todas las sucursales</option>
            @foreach ($sucursales as $s)
                <option value="{{ $s->id }}" @selected((int) $actual === $s->id)>{{ $s->nombre }}</option>
            @endforeach
        </select>
        <noscript><button class="btn-secundario">Aplicar</button></noscript>
    </form>
@endif
