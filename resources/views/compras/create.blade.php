@php
    $listaProductos = $productos->map(fn ($p) => ['id' => $p->id, 'etiqueta' => $p->codigo.' · '.$p->nombre, 'unidad' => $p->unidad])->values();
    $lineasIniciales = old('lineas') ? collect(old('lineas'))->values()->map(fn ($l) => ['producto_id' => $l['producto_id'] ?? '', 'texto' => '', 'cantidad' => $l['cantidad'] ?? 1, 'costo' => $l['costo'] ?? ''])->all() : [['producto_id' => '', 'texto' => '', 'cantidad' => 1, 'costo' => '']];
@endphp
<x-app-layout titulo="Nueva compra">
    <x-slot name="header">Nueva compra</x-slot>
    <x-slot name="acciones"><a href="{{ route('compras.index') }}" class="btn-secundario">Volver</a></x-slot>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <form method="POST" action="{{ route('compras.store') }}" class="space-y-6"
              x-data="{
                  productos: {{ Js::from($listaProductos) }},
                  lineas: {{ Js::from($lineasIniciales) }},
                  buscar(i) { const t = this.lineas[i].texto.trim().toLowerCase(); const p = this.productos.find(x => x.etiqueta.toLowerCase() === t); this.lineas[i].producto_id = p ? p.id : ''; },
                  agregar() { this.lineas.push({ producto_id: '', texto: '', cantidad: 1, costo: '' }) },
                  quitar(i) { if (this.lineas.length > 1) this.lineas.splice(i, 1) },
                  sub(l) { return (parseFloat(l.cantidad) || 0) * (parseFloat(l.costo) || 0) },
                  get total() { return this.lineas.reduce((a, l) => a + this.sub(l), 0) },
                  dinero(n) { return '$' + n.toFixed(2) }
              }"
              x-init="lineas.forEach((l, i) => { const p = productos.find(x => x.id == l.producto_id); if (p) l.texto = p.etiqueta })">
            @csrf

            <section class="panel space-y-4 p-5">
                <h2 class="font-semibold">1. ¿A quién y para dónde?</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="sucursal_id" class="etiqueta">Sucursal que recibe</label>
                        <select id="sucursal_id" name="sucursal_id" class="campo" required>
                            @foreach ($sucursales as $s)
                                <option value="{{ $s->id }}" @selected((int) old('sucursal_id') === $s->id)>{{ $s->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fecha_compra" class="etiqueta">Fecha de la compra</label>
                        <input id="fecha_compra" type="date" name="fecha_compra" value="{{ old('fecha_compra', now()->toDateString()) }}" class="campo" required>
                    </div>
                    <div>
                        <label for="proveedor_id" class="etiqueta">Proveedor</label>
                        <select id="proveedor_id" name="proveedor_id" class="campo">
                            <option value="">— Elija uno —</option>
                            @foreach ($proveedores as $p)
                                <option value="{{ $p->id }}" @selected((int) old('proveedor_id') === $p->id)>{{ $p->nombre }}</option>
                            @endforeach
                        </select>
                        @error('proveedor_id')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="proveedor_nuevo" class="etiqueta">…o escriba uno nuevo</label>
                        <input id="proveedor_nuevo" name="proveedor_nuevo" value="{{ old('proveedor_nuevo') }}" maxlength="150" class="campo" placeholder="Nombre del proveedor">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="referencia_factura" class="etiqueta">N.º de factura del proveedor (opcional)</label>
                        <input id="referencia_factura" name="referencia_factura" value="{{ old('referencia_factura') }}" maxlength="60" class="campo sm:max-w-xs">
                    </div>
                </div>
            </section>

            <section class="panel p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">2. ¿Qué compró?</h2>
                    <a href="{{ route('productos.create', ['volver' => 'compra']) }}" class="text-sm font-semibold text-acento-oscuro hover:underline">¿No está en la lista? Crear producto</a>
                </div>
                <p class="mt-1 text-sm text-plomo-600">Escriba el código o el nombre y elija de la lista que aparece.</p>
                <datalist id="lista-productos">
                    <template x-for="p in productos" :key="p.id"><option :value="p.etiqueta"></option></template>
                </datalist>

                @error('lineas')<p class="mt-2 text-sm text-peligro">{{ $message }}</p>@enderror
                @foreach ($errors->get('lineas.*') as $mensajes)
                    <p class="mt-2 text-sm text-peligro">{{ $mensajes[0] }}</p>
                @endforeach

                <div class="mt-4 hidden grid-cols-[1fr_6rem_7rem_6rem_2.5rem] gap-2 text-xs font-semibold text-plomo-600 sm:grid">
                    <span>Producto</span><span>Cantidad</span><span>Costo c/u</span><span class="text-right">Subtotal</span><span></span>
                </div>
                <template x-for="(l, i) in lineas" :key="i">
                    <div class="mt-2 grid items-start gap-2 sm:grid-cols-[1fr_6rem_7rem_6rem_2.5rem]">
                        <div>
                            <input type="text" list="lista-productos" x-model="l.texto" @input="buscar(i)" @change="buscar(i)" class="campo" placeholder="Código o nombre del producto" autocomplete="off" :aria-invalid="l.texto && !l.producto_id">
                            <input type="hidden" :name="`lineas[${i}][producto_id]`" :value="l.producto_id">
                            <p x-show="l.texto && !l.producto_id" x-cloak class="mt-1 text-xs text-[#8a5a00]">Elija un producto de la lista.</p>
                        </div>
                        <input type="number" step="0.01" min="0.01" x-model="l.cantidad" :name="`lineas[${i}][cantidad]`" class="campo" aria-label="Cantidad" required>
                        <input type="number" step="0.01" min="0" x-model="l.costo" :name="`lineas[${i}][costo]`" class="campo" aria-label="Costo unitario" placeholder="0.00" required>
                        <p class="pt-3 text-right font-semibold tabular-nums" x-text="dinero(sub(l))"></p>
                        <button type="button" @click="quitar(i)" class="btn-secundario px-2" aria-label="Quitar línea" :disabled="lineas.length === 1">✕</button>
                    </div>
                </template>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-plomo-200 pt-4">
                    <button type="button" @click="agregar()" class="btn-secundario">+ Agregar otro producto</button>
                    <p class="text-lg">Total sin IVA: <b class="font-display tabular-nums" x-text="dinero(total)"></b></p>
                </div>
            </section>

            <section class="panel space-y-3 p-5">
                <h2 class="font-semibold">3. ¿Ya llegó la mercadería?</h2>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="recibir" value="1" @checked(old('recibir', true)) class="mt-1 h-5 w-5 rounded border-borde text-marca focus:ring-cielo">
                    <span><b>Sí, recibirla ahora</b> y sumarla al inventario.<br><span class="text-sm text-plomo-600">Si la deja sin marcar, la compra queda en borrador y la recibe después con el botón "Recibir compra".</span></span>
                </label>
                @error('accion')<p class="text-sm text-peligro">{{ $message }}</p>@enderror
                <div class="flex gap-3 pt-2">
                    <button class="btn-primario brilla">Guardar compra</button>
                    <a href="{{ route('compras.index') }}" class="btn-secundario">Cancelar</a>
                </div>
            </section>
        </form>

        <aside class="panel h-fit space-y-3 bg-plomo-50 p-5">
            <h2 class="font-semibold text-marca">¿Cómo se llena el stock?</h2>
            <ol class="space-y-3 text-sm">
                <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-marca text-xs font-semibold text-white">1</span><span><b>El producto debe existir.</b> Se crea una vez en Productos (código, nombre, precio).</span></li>
                <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-marca text-xs font-semibold text-white">2</span><span><b>Se registra la compra</b> con lo que pagó por cada unidad.</span></li>
                <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-marca text-xs font-semibold text-white">3</span><span><b>Al recibirla</b>, el stock de esa sucursal sube y queda guardado el costo y el proveedor.</span></li>
                <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-plomo-600 text-xs font-semibold text-white">+</span><span>Si contó y no coincide, corrija con <b>Ajustar stock</b> en Inventario.</span></li>
            </ol>
        </aside>
    </div>
</x-app-layout>
