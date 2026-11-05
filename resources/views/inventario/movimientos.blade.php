@php
    $tipos = ['' => 'Todos', 'compra' => 'Compras', 'consumo' => 'Consumo en órdenes', 'traslado' => 'Traslados', 'abandono' => 'Abandono', 'ajuste' => 'Ajustes'];
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp
<x-app-layout titulo="Movimientos de inventario">
    <x-slot name="header">Movimientos de inventario</x-slot>
    <x-slot name="acciones"><a href="{{ route('inventario.index') }}" class="btn-secundario">Volver al inventario</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Cada entrada y salida de repuestos con su tipo, para saber <strong>por qué</strong> cambió el stock: si salió porque se usó en una orden o porque se trasladó a otra sucursal.</p>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div>
            <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="tipo" class="etiqueta">Tipo</label>
                    <select id="tipo" name="tipo" class="campo" onchange="this.form.submit()">
                        @foreach ($tipos as $k => $t)<option value="{{ $k }}" @selected((string) $filtro === (string) $k)>{{ $t }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="sucursal" class="etiqueta">Sucursal</label>
                    <select id="sucursal" name="sucursal" class="campo" onchange="this.form.submit()">
                        <option value="">Todas</option>
                        @foreach ($sucursales as $s)<option value="{{ $s->id }}" @selected($sucursalId === $s->id)>{{ $s->nombre }}</option>@endforeach
                    </select>
                </div>
                <noscript><button class="btn-marca">Filtrar</button></noscript>
            </form>

            <div class="panel overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th scope="col">Fecha</th><th scope="col">Tipo</th><th scope="col">Producto</th><th scope="col">Sucursal</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Costo</th><th scope="col">Detalle</th></tr></thead>
                    <tbody>
                        @forelse ($movimientos as $m)
                            @php([$texto, $clase] = \App\Http\Controllers\InventarioWebController::etiquetaMovimiento($m))
                            <tr>
                                <td class="whitespace-nowrap text-tinta-suave">{{ \Illuminate\Support\Carbon::parse($m->fecha)->format('d/m/Y H:i') }}</td>
                                <td><span class="insignia {{ $clase }}">{{ $texto }}</span></td>
                                <td class="font-medium">{{ $m->producto->nombre ?? '—' }}</td>
                                <td>{{ $sucursalNombres[$m->sucursal_id] ?? '—' }}</td>
                                <td class="num">{{ $m->tipo === 'salida' ? '−' : '+' }}{{ $n($m->cantidad) }}</td>
                                <td class="num">{{ $m->costo_unitario !== null ? '$'.number_format((float) $m->costo_unitario, 2) : '—' }}</td>
                                <td class="text-sm text-tinta-suave">{{ $m->motivo }}@if ($m->usuario) <span class="text-plomo-600">· {{ $m->usuario->nombres }}</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-tinta-suave">No hay movimientos con ese filtro.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $movimientos->links() }}</div>
        </div>

        @if (auth()->user()->tienePermiso('inventario.ajustar'))
            <form method="POST" action="{{ route('inventario.abandono') }}" class="panel panel-quieto h-fit space-y-3 p-5">
                @csrf
                <h2 class="font-semibold">Repuestos de equipo abandonado</h2>
                <p class="text-sm text-tinta-suave">Si desarma un televisor que el cliente nunca retiró y rescata piezas, regístrelas aquí. Entran al inventario a un costo simbólico de <strong>$0.01</strong>, marcadas como abandono.</p>
                @if ($errors->any())<div class="rounded-lg border border-peligro bg-peligro/10 p-3 text-sm text-peligro" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
                <div><label for="ab_sucursal" class="etiqueta">Sucursal</label>
                    <select id="ab_sucursal" name="sucursal_id" class="campo" required>@foreach ($sucursales as $s)<option value="{{ $s->id }}">{{ $s->nombre }}</option>@endforeach</select></div>
                <div><label for="ab_producto" class="etiqueta">Repuesto</label>
                    <select id="ab_producto" name="producto_id" class="campo" required>@foreach ($productos as $p)<option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->unidad }})</option>@endforeach</select></div>
                <div><label for="ab_cant" class="etiqueta">Cantidad</label><input id="ab_cant" name="cantidad" type="number" step="0.01" min="0.01" class="campo" required></div>
                <div><label for="ab_motivo" class="etiqueta">¿De qué equipo salen?</label><input id="ab_motivo" name="motivo" class="campo" maxlength="255" required placeholder="Ej.: Samsung 43&quot; orden ORD-…, sin retirar 6 meses"></div>
                <button class="btn-marca w-full">Ingresar al inventario</button>
            </form>
        @endif
    </div>
</x-app-layout>
