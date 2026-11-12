@php
    $borrador = $cotizacion->estado === 'BORRADOR';
    $esPropietario = auth()->user()->tienePermiso('cotizacion.autorizar_bajo_umbral');
    $dinero = fn ($v) => '$'.number_format((float) $v, 2);
    $sinAutorizar = $cotizacion->requiere_autorizacion && ! $cotizacion->autorizada_por_usuario_id;
@endphp
<x-app-layout :titulo="'Cotización '.$cotizacion->numero">
    <x-slot name="acciones">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cotizaciones.cliente', $cotizacion->id) }}" target="_blank" class="btn-secundario" title="No muestra costos ni ganancia">Versión para el cliente</a>
            <a href="{{ route('cotizaciones.pdf', $cotizacion->id) }}" class="btn-marca" title="Descarga el PDF para adjuntarlo en WhatsApp o el correo">Generar PDF</a>
            <a href="{{ $enlaceWhatsapp }}" target="_blank" rel="noopener" class="btn-secundario" title="Abre WhatsApp con el mensaje y el enlace de descarga">Enviar por WhatsApp</a>
        </div>
    </x-slot>
    <x-slot name="header">Cotización {{ $cotizacion->numero }} <span class="ml-2 align-middle inline-flex items-center rounded-full bg-cielo/15 px-2.5 py-0.5 text-sm font-medium text-acento-oscuro">{{ $cotizacion->sucursal->nombre ?? '' }}</span></x-slot>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <section class="panel p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-medium">{{ trim(($cotizacion->cliente->nombres ?? '').' '.($cotizacion->cliente->apellidos ?? '')) }}</p>
                    <x-estado :valor="$cotizacion->estado" />
                </div>
                @if ($cotizacion->validez_hasta)
                    <p class="mt-1 text-sm text-tinta-suave">Válida hasta el {{ $cotizacion->validez_hasta->format('d/m/Y') }}</p>
                @endif
            </section>

            <section class="panel">
                <h2 class="border-b border-borde px-5 py-3 font-semibold">Detalle</h2>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th scope="col">Descripción</th><th scope="col" class="num">Cant.</th><th scope="col" class="num">P. unit.</th><th scope="col" class="num">Subtotal</th>@if ($borrador)<th scope="col"><span class="sr-only">Quitar</span></th>@endif</tr></thead>
                        <tbody>
                            @foreach ($cotizacion->detalles as $d)
                                <tr>
                                    <td>{{ $d->descripcion }}@if ((float) $d->mano_obra_incluida > 0)<span class="block text-xs text-plomo-600">incluye {{ $dinero($d->mano_obra_incluida) }} de mano de obra</span>@endif</td>
                                    <td class="num">{{ rtrim(rtrim(number_format((float) $d->cantidad, 2), '0'), '.') }}</td>
                                    <td class="num">{{ $dinero($d->precio_unitario) }}</td>
                                    <td class="num">{{ $dinero($d->subtotal) }}</td>
                                    @if ($borrador)
                                        <td class="num">
                                            <form method="POST" action="{{ route('cotizaciones.lineas.quitar', [$cotizacion->id, $d->id]) }}">
                                                @csrf @method('DELETE')
                                                <button class="text-sm font-semibold text-peligro hover:underline" aria-label="Quitar {{ $d->descripcion }}">Quitar</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                            @if ($cotizacion->detalles->isEmpty())
                                <tr><td colspan="5" class="py-8 text-center text-plomo-600">Aún no hay líneas. Agregue un servicio o un repuesto.</td></tr>
                            @endif
                            @if ((float) $cotizacion->ajuste_monto > 0)
                                <tr class="bg-acento-suave">
                                    <td colspan="3" class="font-medium">
                                        Ajuste de ganancia
                                        ({{ $cotizacion->ajuste_tipo === 'PORCENTAJE' ? rtrim(rtrim(number_format((float) $cotizacion->ajuste_valor, 2), '0'), '.').'%' : 'monto fijo' }})
                                    </td>
                                    <td class="num font-medium">{{ $dinero($cotizacion->ajuste_monto) }}</td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot class="text-sm">
                            <tr><td colspan="3" class="num px-4 py-1.5 text-tinta-suave">Subtotal</td><td class="num px-4 py-1.5">{{ $dinero($cotizacion->subtotal) }}</td></tr>
                            <tr><td colspan="3" class="num px-4 py-1.5 text-tinta-suave">IVA</td><td class="num px-4 py-1.5">{{ $dinero($cotizacion->iva) }}</td></tr>
                            <tr><td colspan="3" class="num px-4 py-2 text-base font-semibold">Total</td><td class="num px-4 py-2 text-base font-semibold">{{ $dinero($cotizacion->total) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            @php
                $ganancia = round((float) $cotizacion->subtotal - $costoServicios, 2);
            @endphp
            @if ($costoServicios > 0)
                <section class="rounded-lg border border-dashed border-plomo-400 bg-plomo-50 p-5">
                    <h2 class="font-semibold">Solo uso interno <span class="text-xs font-normal text-plomo-600">(el cliente no ve esto)</span></h2>
                    <dl class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between"><dt>Costo de los servicios</dt><dd class="font-mono">{{ $dinero($costoServicios) }}</dd></div>
                        <div class="flex justify-between"><dt>Precio al cliente (sin IVA)</dt><dd class="font-mono">{{ $dinero($cotizacion->subtotal) }}</dd></div>
                        <div class="flex justify-between border-t border-borde pt-1 font-semibold"><dt>Ganancia estimada</dt><dd class="font-mono {{ $ganancia < 0 ? 'text-peligro' : 'text-exito' }}">{{ $dinero($ganancia) }}</dd></div>
                    </dl>
                    <p class="mt-2 text-xs text-plomo-600">El costo incluye repuestos, insumos base y mano de obra de los servicios agregados.</p>
                </section>
            @endif

            @if ($insumosBase->isNotEmpty())
                <section class="panel p-5">
                    <h2 class="font-semibold">Insumos base incluidos</h2>
                    <p class="mt-1 text-sm text-tinta-suave">El precio de cada servicio ya suma estos consumibles:</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($insumosBase as $i)
                            <li class="flex justify-between"><span>{{ $i->producto->nombre ?? '—' }}</span><span class="font-mono">{{ rtrim(rtrim(number_format((float) $i->cantidad, 2), '0'), '.') }} {{ $i->producto->unidad ?? '' }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="panel p-5" x-data="{ abrir: false }">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-semibold">Datos del documento</h2>
                        <p class="mt-1 text-sm text-tinta-suave">Condiciones, garantía y forma de pago que salen en el PDF del cliente.</p>
                    </div>
                    <button type="button" class="btn-secundario" @click="abrir = !abrir" :aria-expanded="abrir">Editar</button>
                </div>
                <form x-show="abrir" x-cloak method="POST" action="{{ route('cotizaciones.documento', $cotizacion->id) }}" class="mt-4 space-y-3">
                    @csrf @method('PUT')
                    <div><label for="referencia" class="etiqueta">Referencia</label><input id="referencia" name="referencia" maxlength="150" class="campo" value="{{ old('referencia', $cotizacion->referencia) }}" placeholder="Ej.: Reparación de televisor Samsung 43&quot;"></div>
                    <div>
                        <label for="condiciones" class="etiqueta">Condiciones (forma de pago, tiempo de entrega, notas…)</label>
                        <textarea id="condiciones" name="condiciones" rows="4" maxlength="2000" class="campo" placeholder="{{ $condicionesTaller ?? '1. Forma de pago: 50% anticipado y 50% contra entrega' }}">{{ old('condiciones', $cotizacion->condiciones) }}</textarea>
                        <p class="mt-1 text-xs text-plomo-600">Si lo deja vacío se usan las condiciones por defecto de la empresa (se editan en “Empresa y logo”).</p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label for="garantia_dias" class="etiqueta">Garantía (días)</label><input id="garantia_dias" name="garantia_dias" type="number" min="0" max="3650" class="campo" value="{{ old('garantia_dias', $cotizacion->garantia_dias) }}"></div>
                        <div><label for="forma_pago" class="etiqueta">Forma de pago</label><input id="forma_pago" name="forma_pago" maxlength="100" class="campo" value="{{ old('forma_pago', $cotizacion->forma_pago) }}" placeholder="Efectivo / Transferencia"></div>
                    </div>
                    <button class="btn-marca">Guardar datos</button>
                </form>
            </section>

            @if ($borrador)
                <section class="panel panel-quieto p-5">
                    <h2 class="font-semibold">Agregar línea</h2>
                    <form method="POST" action="{{ route('cotizaciones.lineas.agregar', $cotizacion->id) }}" class="mt-3 space-y-3"
                        x-data="lineaNueva({ items: @js($itemsBuscables), incluir: @js($incluirManoObra) })">
                        @csrf
                        <div class="relative">
                            <label for="buscar_item" class="etiqueta">Buscar servicio o repuesto</label>
                            <input id="buscar_item" type="search" autocomplete="off" class="campo" placeholder="Ej.: fuente, backlight, T-CON…"
                                x-model="q" @focus="abierto = true" @input="abierto = true" @keydown.escape="abierto = false">
                            <ul x-show="abierto && coincidencias.length" x-cloak @click.outside="abierto = false"
                                class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-borde bg-white shadow-lg">
                                <template x-for="it in coincidencias" :key="it.clave">
                                    <li>
                                        <button type="button" class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left hover:bg-plomo-50" @click="elegir(it)">
                                            <span><span x-text="it.nombre"></span> <span class="text-xs text-plomo-600" x-text="it.etiqueta"></span></span>
                                            <span class="font-mono text-xs" x-text="it.precio !== null ? '$' + (Number(it.precio) + (incluir ? Number(it.mano_obra || 0) : 0)).toFixed(2) : 'costeo'"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                            <p class="mt-1 text-sm text-plomo-600">Si elige un servicio y deja el precio vacío, se usa el precio sugerido por el costeo.</p>
                        </div>
                        <input type="hidden" name="servicio_id" :value="servicioId">
                        <input type="hidden" name="mano_obra_incluida" :value="incluir && tipo === 'repuesto' ? manoObra : 0">
                        <label x-show="manoObra > 0" x-cloak class="flex items-start gap-2 text-sm">
                            <input type="checkbox" x-model="incluir" @change="recalcular()" class="mt-0.5 h-4 w-4 rounded border-borde text-marca focus:ring-cielo">
                            <span>Incluir <b x-text="'$' + Number(manoObra).toFixed(2)"></b> de mano de obra en el precio del repuesto</span>
                        </label>
                        <div>
                            <label for="tipo" class="etiqueta">Tipo</label>
                            <select id="tipo" name="tipo" class="campo" x-model="tipo">
                                <option value="repuesto">Repuesto</option>
                                <option value="mano_obra">Mano de obra</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label for="descripcion" class="etiqueta">Descripción</label>
                            <input id="descripcion" name="descripcion" class="campo" maxlength="255" x-model="descripcion">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="cantidad" class="etiqueta">Cantidad</label>
                                <input id="cantidad" name="cantidad" type="number" step="0.01" min="0.01" value="1" class="campo" required>
                            </div>
                            <div>
                                <label for="precio_unitario" class="etiqueta">Precio unitario</label>
                                <input id="precio_unitario" name="precio_unitario" type="number" step="0.01" min="0" class="campo" x-model="precio">
                            </div>
                        </div>
                        <button class="btn-marca w-full">Agregar a la cotización</button>
                    </form>
                    <script>
                        document.addEventListener('alpine:init', () => {
                            Alpine.data('lineaNueva', (cfg) => ({
                                q: '', abierto: false, servicioId: '', tipo: 'repuesto', descripcion: '', precio: '', base: null, manoObra: 0, incluir: cfg.incluir,
                                get coincidencias() {
                                    const t = this.q.trim().toLowerCase();
                                    const lista = t === '' ? cfg.items : cfg.items.filter(i => (i.nombre + ' ' + i.etiqueta).toLowerCase().includes(t));
                                    return lista.slice(0, 8);
                                },
                                elegir(it) {
                                    this.servicioId = it.servicio_id ?? '';
                                    this.tipo = it.tipo; this.descripcion = it.nombre;
                                    this.base = it.precio; this.manoObra = Number(it.mano_obra || 0);
                                    this.recalcular();
                                    this.q = it.nombre; this.abierto = false;
                                },
                                recalcular() {
                                    this.precio = this.base !== null ? (Number(this.base) + (this.incluir ? this.manoObra : 0)).toFixed(2) : '';
                                },
                            }));
                        });
                    </script>
                </section>
            @endif

            @if ($borrador)
                <section class="panel p-5">
                    <h2 class="font-semibold">Ganancia</h2>
                    <p class="mt-1 text-sm text-tinta-suave">Sume un monto fijo o un porcentaje sobre el subtotal de las líneas.</p>
                    <form method="POST" action="{{ route('cotizaciones.ajustar', $cotizacion->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="ajuste_tipo" class="etiqueta">Tipo de ajuste</label>
                            <select id="ajuste_tipo" name="ajuste_tipo" class="campo">
                                <option value="PORCENTAJE" @selected($cotizacion->ajuste_tipo === 'PORCENTAJE')>Porcentaje (%)</option>
                                <option value="MONTO" @selected($cotizacion->ajuste_tipo === 'MONTO')>Monto fijo ($)</option>
                            </select>
                        </div>
                        <div>
                            <label for="ajuste_valor" class="etiqueta">Valor</label>
                            <input id="ajuste_valor" name="ajuste_valor" type="number" step="0.01" min="0" class="campo" value="{{ $cotizacion->ajuste_valor ?? 0 }}" required>
                        </div>
                        <button class="btn-marca w-full">Aplicar ajuste</button>
                    </form>
                    @if ($cotizacion->ajuste_tipo)
                        <form method="POST" action="{{ route('cotizaciones.quitar-ajuste', $cotizacion->id) }}" class="mt-2">
                            @csrf @method('DELETE')
                            <button class="btn-secundario w-full">Quitar ajuste</button>
                        </form>
                    @endif
                </section>

                @if ($sinAutorizar)
                    <section class="rounded-lg border border-alerta bg-alerta/10 p-5">
                        <h2 class="font-semibold text-[#8a5a00]">Precio bajo el mínimo</h2>
                        <p class="mt-1 text-sm">El subtotal ({{ $dinero($cotizacion->subtotal) }}) no cubre el costo de los servicios ({{ $dinero($cotizacion->precio_minimo) }}). El propietario debe autorizarlo antes de enviarla.</p>
                        @if ($esPropietario)
                            <form method="POST" action="{{ route('cotizaciones.autorizar', $cotizacion->id) }}" class="mt-3">
                                @csrf
                                <button class="btn-primario w-full">Autorizar este precio</button>
                            </form>
                        @endif
                    </section>
                @elseif ($cotizacion->requiere_autorizacion)
                    <p class="rounded-lg border border-exito bg-exito/10 px-5 py-3 text-sm text-exito">Precio autorizado por el propietario.</p>
                @endif
            @endif

            <section class="panel space-y-2 p-5">
                <h2 class="font-semibold">Acciones</h2>
                @if ($borrador)
                    <form method="POST" action="{{ route('cotizaciones.emitir', $cotizacion->id) }}">@csrf
                        <button class="btn-primario w-full" @disabled($sinAutorizar)>Enviar al cliente</button>
                    </form>
                @elseif ($cotizacion->estado === 'ENVIADA')
                    <form method="POST" action="{{ route('cotizaciones.aprobar', $cotizacion->id) }}">@csrf<button class="btn-primario w-full">Registrar aprobación</button></form>
                    <form method="POST" action="{{ route('cotizaciones.rechazar', $cotizacion->id) }}">@csrf<button class="btn-secundario w-full">Registrar rechazo</button></form>
                @elseif ($cotizacion->estado === 'APROBADA')
                    <form method="POST" action="{{ route('cotizaciones.convertir', $cotizacion->id) }}">@csrf<button class="btn-primario w-full">Crear orden de servicio</button></form>
                @else
                    <p class="text-sm text-tinta-suave">Esta cotización ya no admite cambios.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
