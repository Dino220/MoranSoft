@php
    $d = fn ($v) => '$'.number_format((float) $v, 2);
    $puedeEditar = auth()->user()->tienePermiso('parametros.editar');
@endphp
<x-app-layout titulo="Punto de equilibrio">
    <x-slot name="header">Punto de equilibrio</x-slot>

    <p class="mb-5 max-w-3xl text-sm text-tinta-suave">Es lo mínimo que el taller debe facturar cada mes para <strong>no perder</strong>. Se calcula con los gastos fijos (los que se pagan aunque no se repare nada) y el margen que realmente deja cada trabajo. Un margen fijo no basta si los gastos suben.</p>

    <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
        <div class="space-y-6">
            <section class="panel p-6">
                <h2 class="font-semibold">Este mes</h2>
                @if ($equilibrio)
                    <p class="mt-3 text-sm text-tinta-suave">Debe facturar al menos</p>
                    <p class="font-mono text-3xl font-semibold text-marca">{{ $d($equilibrio) }}</p>
                    <div class="mt-4" role="img" aria-label="Avance del mes: {{ $avance }}% del punto de equilibrio">
                        <div class="h-4 overflow-hidden rounded-full bg-plomo-200">
                            <div class="h-full rounded-full {{ $avance >= 100 ? 'bg-exito' : 'bg-cielo' }} crece" style="width: {{ $avance }}%"></div>
                        </div>
                        <div class="mt-2 flex justify-between text-sm"><span>Facturado: <strong>{{ $d($facturadoMes) }}</strong></span><span>{{ $avance }}%</span></div>
                    </div>
                    <p class="mt-3 text-sm font-medium {{ $falta > 0 ? 'text-[#8a5a00]' : 'text-exito' }}">
                        @if ($falta > 0) ⚠ Faltan {{ $d($falta) }} para cubrir los gastos del mes. @else ✓ Ya cubrió los gastos del mes: lo que se facture ahora es ganancia. @endif
                    </p>
                @else
                    <p class="mt-3 text-sm text-tinta-suave">Agregue sus gastos fijos para calcular el punto de equilibrio.</p>
                @endif
            </section>

            <section class="panel p-6">
                <h2 class="font-semibold">Cómo se calculó</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Gastos fijos al mes</dt><dd class="font-mono">{{ $d($totalGastos) }}</dd></div>
                    <div class="flex justify-between"><dt>Margen de contribución</dt><dd class="font-mono">{{ $ratio !== null ? number_format($ratio * 100, 1).'%' : '—' }}</dd></div>
                    <div class="flex justify-between border-t border-borde pt-2 font-semibold"><dt>Punto de equilibrio</dt><dd class="font-mono">{{ $equilibrio ? $d($equilibrio) : '—' }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-plomo-600">
                    @if ($origen === 'real') Margen real: {{ $trabajos }} trabajo(s) entregados en los últimos 90 días (ventas sin IVA menos repuestos, insumos y mano de obra).
                    @elseif ($origen === 'estimado') Aún no hay trabajos cerrados con costos; se usó el margen promedio de sus servicios como estimado.
                    @else Sin datos suficientes para el margen. @endif
                    Punto de equilibrio = gastos fijos ÷ margen de contribución. Las ventas se miden sin IVA.
                </p>
            </section>
        </div>

        <section class="panel panel-quieto p-5">
            <h2 class="font-semibold">Gastos fijos del mes</h2>
            <ul class="mt-3 divide-y divide-borde text-sm">
                @forelse ($gastos as $g)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span>{{ $g->concepto }}</span>
                        <span class="flex items-center gap-2"><span class="font-mono">{{ $d($g->monto_mensual) }}</span>
                            @if ($puedeEditar)
                                <form method="POST" action="{{ route('equilibrio.destroy', $g->id) }}">@csrf @method('DELETE')<button class="text-xs font-semibold text-peligro hover:underline" aria-label="Quitar {{ $g->concepto }}">Quitar</button></form>
                            @endif
                        </span>
                    </li>
                @empty
                    <li class="py-4 text-tinta-suave">Aún no hay gastos. Ejemplos: sueldo de secretaria, contador, internet, alquiler, luz.</li>
                @endforelse
            </ul>
            @if ($puedeEditar)
                <form method="POST" action="{{ route('equilibrio.store') }}" class="mt-4 space-y-3 border-t border-borde pt-4">
                    @csrf
                    <div><label for="concepto" class="etiqueta">Concepto</label><input id="concepto" name="concepto" class="campo" maxlength="100" required placeholder="Ej.: Internet"></div>
                    <div><label for="monto_mensual" class="etiqueta">Monto por mes ($)</label><input id="monto_mensual" name="monto_mensual" type="number" step="0.01" min="0.01" class="campo" required></div>
                    <button class="btn-marca w-full">Agregar gasto</button>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
