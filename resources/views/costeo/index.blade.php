@php
    $d = fn ($v) => '$'.number_format((float) $v, 2);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp
<x-app-layout titulo="Costeo de servicios">
    <x-slot name="header">Costeo de servicios</x-slot>
    <x-slot name="acciones"><a href="{{ route('insumos-base.index') }}" class="btn-secundario">Insumos base</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Así se arma el precio de cada servicio: <strong>repuestos e insumos al último costo de compra</strong> de la sucursal, más los <strong>insumos base</strong> (estaño, flux…), más la <strong>mano de obra</strong>, más el <strong>margen</strong>. Esto es solo para uso interno; el cliente nunca ve costos ni margen.</p>

    <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
        <div>
            <label for="sucursal" class="etiqueta">Costos de la sucursal</label>
            <select id="sucursal" name="sucursal" class="campo" onchange="this.form.submit()">
                @foreach ($sucursales as $s)<option value="{{ $s->id }}" @selected($sucursal && $sucursal->id === $s->id)>{{ $s->nombre }}</option>@endforeach
            </select>
        </div>
        <noscript><button class="btn-marca">Ver</button></noscript>
    </form>

    <div class="space-y-5">
        @foreach ($servicios as $fila)
            @php($s = $fila['servicio'])
            @php($c = $fila['costeo'])
            <section class="panel p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $s->nombre }} <span class="font-mono text-xs text-plomo-600">{{ $s->codigo }}</span></h2>
                    </div>
                    @if ($c)
                        <p class="text-right"><span class="block text-xs text-plomo-600">Precio sugerido (sin IVA)</span><span class="font-mono text-xl font-semibold text-marca">{{ $d($c['precio_sugerido']) }}</span></p>
                    @endif
                </div>

                @if ($c)
                    <div class="mt-3 overflow-x-auto">
                        <table class="tabla">
                            <thead><tr><th scope="col">Concepto</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Costo unitario (última compra)</th><th scope="col" class="num">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($fila['insumos'] as $i)
                                    <tr>
                                        <td>{{ $i['nombre'] }}</td>
                                        <td class="num">{{ $n($i['cantidad']) }} {{ $i['unidad'] }}</td>
                                        <td class="num">{!! $i['costo'] === null ? '<span class="text-[#8a5a00]">⚠ sin compras</span>' : $d($i['costo']) !!}</td>
                                        <td class="num">{{ $i['subtotal'] === null ? '—' : $d($i['subtotal']) }}</td>
                                    </tr>
                                @endforeach
                                @foreach ($fila['base']['filas'] as $i)
                                    <tr class="text-tinta-suave">
                                        <td>{{ $i['nombre'] }} <span class="insignia border-plomo-400 bg-plomo-100 text-plomo-700">Insumo base</span></td>
                                        <td class="num">{{ $n($i['cantidad']) }} {{ $i['unidad'] }}</td>
                                        <td class="num">{!! $i['costo'] === null ? '<span class="text-[#8a5a00]">⚠ sin compras</span>' : $d($i['costo']) !!}</td>
                                        <td class="num">{{ $i['subtotal'] === null ? '—' : $d($i['subtotal']) }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td>Mano de obra</td>
                                    <td class="num">{{ $n($s->horas_estandar) }} h</td>
                                    <td class="num">{{ $d($s->tarifa_hora) }} / h</td>
                                    <td class="num">{{ $d($c['costo_mano_obra']) }}</td>
                                </tr>
                            </tbody>
                            <tfoot class="text-sm">
                                <tr><td colspan="3" class="num px-4 py-1.5 text-tinta-suave">Costo total</td><td class="num px-4 py-1.5 font-semibold">{{ $d($c['costo_total']) }}</td></tr>
                                <tr><td colspan="3" class="num px-4 py-1.5 text-tinta-suave">Margen {{ $n($c['margen_porcentaje']) }}%</td><td class="num px-4 py-1.5">+ {{ $d($c['precio_sugerido'] - $c['costo_total']) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    @if ($c['insumos_sin_costo'])
                        <p class="mt-2 text-sm text-[#8a5a00]">⚠ Falta registrar la compra de: {{ implode(', ', $c['insumos_sin_costo']) }}. Mientras tanto no suman al costo.</p>
                    @endif
                @endif

                <form method="POST" action="{{ route('costeo.update', $s->id) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-borde pt-4">
                    @csrf @method('PATCH')
                    <div><label class="etiqueta" for="h{{ $s->id }}">Horas</label><input id="h{{ $s->id }}" name="horas_estandar" type="number" step="0.25" min="0" class="campo w-24" value="{{ $n($s->horas_estandar) }}" required></div>
                    <div><label class="etiqueta" for="t{{ $s->id }}">Tarifa por hora ($)</label><input id="t{{ $s->id }}" name="tarifa_hora" type="number" step="0.01" min="0" class="campo w-28" value="{{ $n($s->tarifa_hora) }}" required></div>
                    <div><label class="etiqueta" for="m{{ $s->id }}">Margen (%)</label><input id="m{{ $s->id }}" name="margen_porcentaje" type="number" step="0.01" min="0" class="campo w-24" value="{{ $n($s->margen_porcentaje) }}" required></div>
                    <button class="btn-marca">Guardar</button>
                </form>
            </section>
        @endforeach
        @if ($servicios->isEmpty())
            <p class="panel p-8 text-center text-tinta-suave">Aún no hay servicios registrados.</p>
        @endif
    </div>
</x-app-layout>
