<x-app-layout titulo="Nueva cotización">
    <x-slot name="header">Nueva cotización</x-slot>

    <form method="POST" action="{{ route('cotizaciones.guardar') }}" class="max-w-4xl space-y-6"
        x-data="cotizacionNueva({
            urlClientes: @js(route('cotizaciones.clientes')),
            modelos: @js($modelosPorMarca),
            fallas: @js($fallas),
            sucursal: @js((int) old('sucursal_id', $sucursales->first()->id ?? 0)),
            regla: @js((int) old('regla_id', 0)),
        })">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-peligro bg-peligro/10 p-4 text-sm text-peligro" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        {{-- 1. Cliente --}}
        <section class="panel panel-quieto p-6">
            <h2 class="font-semibold"><span class="mr-2 inline-flex size-6 items-center justify-center rounded-full bg-marca text-xs text-white">1</span>¿Quién trae el televisor?</h2>

            <div x-show="!nuevoCliente" class="mt-4">
                <label for="buscar_cliente" class="etiqueta">Buscar cliente por nombre, cédula o celular</label>
                <div class="relative">
                    <input id="buscar_cliente" type="search" autocomplete="off" class="campo" placeholder="Ej.: María, 0912345678, 099..."
                        x-model="texto" @input.debounce.250ms="buscar()" @keydown.escape="resultados = []">
                    <ul x-show="resultados.length" x-cloak class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-borde bg-white shadow-lg">
                        <template x-for="c in resultados" :key="c.id">
                            <li>
                                <button type="button" class="block w-full px-4 py-2 text-left hover:bg-plomo-50" @click="elegirCliente(c)">
                                    <span class="font-medium" x-text="c.nombre"></span>
                                    <span class="block text-xs text-plomo-600"><span x-text="c.identificacion"></span> · <span x-text="c.celular || 'sin celular'"></span> · <span x-text="c.equipos.length"></span> equipo(s)</span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
                <p x-show="texto.length >= 2 && !buscando && !resultados.length && !cliente" class="mt-2 text-sm text-plomo-600">No hay coincidencias. Pruebe con otra palabra o registre un cliente nuevo.</p>

                <div x-show="cliente" x-cloak class="mt-3 flex items-center justify-between rounded-lg border border-borde bg-plomo-50 p-3">
                    <p><span class="font-medium" x-text="cliente?.nombre"></span> <span class="text-sm text-plomo-600" x-text="cliente?.identificacion"></span></p>
                    <button type="button" class="text-sm text-acento underline" @click="quitarCliente()">Cambiar</button>
                </div>
                <input type="hidden" name="cliente_id" :value="cliente?.id ?? ''">

                <button type="button" class="mt-3 text-sm text-acento underline" @click="nuevoCliente = true; quitarCliente()">+ Es un cliente nuevo</button>
            </div>

            <div x-show="nuevoCliente" x-cloak class="mt-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="cn_nombres" class="etiqueta">Nombres</label>
                        <input id="cn_nombres" name="cliente_nuevo[nombres]" class="campo" maxlength="100" value="{{ old('cliente_nuevo.nombres') }}" :disabled="!nuevoCliente">
                    </div>
                    <div>
                        <label for="cn_apellidos" class="etiqueta">Apellidos</label>
                        <input id="cn_apellidos" name="cliente_nuevo[apellidos]" class="campo" maxlength="100" value="{{ old('cliente_nuevo.apellidos') }}" :disabled="!nuevoCliente">
                    </div>
                    <div>
                        <label for="cn_id" class="etiqueta">Cédula</label>
                        <input id="cn_id" name="cliente_nuevo[identificacion]" class="campo" maxlength="20" inputmode="numeric" value="{{ old('cliente_nuevo.identificacion') }}" :disabled="!nuevoCliente">
                    </div>
                    <div>
                        <label for="cn_cel" class="etiqueta">Celular</label>
                        <input id="cn_cel" name="cliente_nuevo[celular]" class="campo" maxlength="20" inputmode="tel" value="{{ old('cliente_nuevo.celular') }}" :disabled="!nuevoCliente">
                    </div>
                </div>
                <button type="button" class="mt-3 text-sm text-acento underline" @click="nuevoCliente = false">← Buscar un cliente existente</button>
            </div>
        </section>

        {{-- 2. Televisor --}}
        <section class="panel panel-quieto p-6">
            <h2 class="font-semibold"><span class="mr-2 inline-flex size-6 items-center justify-center rounded-full bg-marca text-xs text-white">2</span>¿Qué televisor es?</h2>

            <div x-show="cliente && cliente.equipos.length && !equipoNuevo" x-cloak class="mt-4 space-y-2">
                <p class="etiqueta">Equipos de este cliente</p>
                <template x-for="e in (cliente ? cliente.equipos : [])" :key="e.id">
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-borde p-3 hover:bg-plomo-50">
                        <input type="radio" name="equipo_id" :value="e.id" x-model="equipoId" :disabled="equipoNuevo">
                        <span x-text="e.texto"></span>
                    </label>
                </template>
                <button type="button" class="text-sm text-acento underline" @click="equipoNuevo = true; equipoId = ''">+ Es otro televisor</button>
            </div>

            <div x-show="!cliente || !cliente.equipos.length || equipoNuevo" x-cloak class="mt-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="etiqueta">Marca</p>
                        <input type="hidden" name="equipo_nuevo[marca_id]" :value="marcaId === 'otra' ? '' : marcaId">
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5" role="radiogroup" aria-label="Marca del televisor">
                            @foreach ($marcas as $m)
                                <button type="button" role="radio" :aria-checked="marcaId === '{{ $m->id }}'" @click="marcaId = '{{ $m->id }}'"
                                    class="flex flex-col items-center gap-1 rounded-lg border p-2 text-center transition hover:-translate-y-0.5 hover:shadow-md"
                                    :class="marcaId === '{{ $m->id }}' ? 'border-acento bg-cielo/10 ring-2 ring-acento' : 'border-borde bg-white'">
                                    <span class="flex size-10 items-center justify-center rounded-md text-sm font-bold text-white" style="background: {{ ['Samsung' => '#1428A0', 'LG' => '#A50034', 'Sony' => '#1F2937', 'TCL' => '#C8102E', 'Hisense' => '#00A19B', 'Panasonic' => '#0041C0', 'Philips' => '#0B5ED7', 'Sharp' => '#B91C1C'][$m->nombre] ?? '#475569' }}">{{ mb_strtoupper(mb_substr($m->nombre, 0, 2)) }}</span>
                                    <span class="text-xs font-medium">{{ $m->nombre }}</span>
                                </button>
                            @endforeach
                            <button type="button" role="radio" :aria-checked="marcaId === 'otra'" @click="marcaId = 'otra'"
                                class="flex flex-col items-center gap-1 rounded-lg border p-2 text-center transition hover:-translate-y-0.5 hover:shadow-md"
                                :class="marcaId === 'otra' ? 'border-acento bg-cielo/10 ring-2 ring-acento' : 'border-borde bg-white'">
                                <span class="flex size-10 items-center justify-center rounded-md bg-plomo-200 text-lg font-bold text-plomo-600">+</span>
                                <span class="text-xs font-medium">Otra</span>
                            </button>
                        </div>
                    </div>
                    <div x-show="marcaId === 'otra'" x-cloak>
                        <label for="marca_otra" class="etiqueta">Nombre de la marca</label>
                        <input id="marca_otra" name="equipo_nuevo[marca_otra]" class="campo" maxlength="60" value="{{ old('equipo_nuevo.marca_otra') }}">
                    </div>
                    <div>
                        <label for="modelo" class="etiqueta">Modelo</label>
                        <input id="modelo" name="equipo_nuevo[modelo]" class="campo" list="lista-modelos" maxlength="80" autocomplete="off"
                            placeholder="Elíjalo de la lista o escríbalo" value="{{ old('equipo_nuevo.modelo') }}">
                        <datalist id="lista-modelos">
                            <template x-for="m in modelosDeMarca" :key="m"><option :value="m"></option></template>
                        </datalist>
                    </div>
                    <div>
                        <label for="pulgadas" class="etiqueta">Pulgadas</label>
                        <input id="pulgadas" name="equipo_nuevo[pulgadas]" type="number" min="10" max="120" class="campo" list="lista-pulgadas" value="{{ old('equipo_nuevo.pulgadas') }}">
                        <datalist id="lista-pulgadas">@foreach ([24, 32, 40, 43, 50, 55, 58, 65, 75] as $p)<option value="{{ $p }}">@endforeach</datalist>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="serie" class="etiqueta">Serie (opcional)</label>
                        <input id="serie" name="equipo_nuevo[serie]" class="campo" maxlength="80" value="{{ old('equipo_nuevo.serie') }}">
                    </div>
                </div>
                <button type="button" x-show="cliente && cliente.equipos.length" class="mt-3 text-sm text-acento underline" @click="equipoNuevo = false">← Usar uno de sus equipos</button>
            </div>
        </section>

        {{-- 3. Falla --}}
        <section class="panel panel-quieto p-6">
            <h2 class="font-semibold"><span class="mr-2 inline-flex size-6 items-center justify-center rounded-full bg-marca text-xs text-white">3</span>¿Qué falla tiene?</h2>
            <p class="mt-1 text-sm text-plomo-600">Elija la más parecida: se agrega el servicio sugerido con un precio estimado (ya incluye repuesto, mano de obra e insumos base como estaño y flux) que usted puede cambiar después.</p>

            <input type="hidden" name="regla_id" :value="regla || ''">

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <template x-for="f in fallas" :key="f.id">
                    <button type="button" class="rounded-lg border p-4 text-left transition hover:-translate-y-0.5 hover:shadow-md"
                        :class="regla === f.id ? 'border-acento bg-cielo/10 ring-2 ring-acento' : 'border-borde bg-white'"
                        @click="regla = (regla === f.id ? 0 : f.id)" :aria-pressed="regla === f.id">
                        <span class="flex items-start justify-between gap-2">
                            <span class="font-medium" x-text="f.nombre"></span>
                            <span x-show="regla === f.id" class="text-xs font-semibold text-acento">✓ Elegida</span>
                        </span>
                        <span class="mt-1 block text-sm text-plomo-600" x-text="f.causa"></span>
                        <span class="mt-2 block text-sm" x-show="f.servicio">
                            <span x-text="f.servicio"></span> ·
                            <strong class="font-mono" x-text="f.precios[sucursal] !== undefined ? 'aprox. $' + f.precios[sucursal].toFixed(2) : 'sin precio'"></strong>
                            <span class="text-xs text-plomo-600">(sin IVA)</span>
                        </span>
                        <span class="mt-1 block text-xs text-[#8a5a00]" x-show="f.sin_costo">⚠ Algún repuesto aún no tiene costo; el precio puede quedar corto.</span>
                    </button>
                </template>
            </div>

            <div class="mt-4">
                <label for="falla" class="etiqueta">Lo que cuenta el cliente (opcional)</label>
                <textarea id="falla" name="falla" rows="2" maxlength="500" class="campo" placeholder="Ej.: se apagó de golpe y huele a quemado">{{ old('falla') }}</textarea>
            </div>
        </section>

        {{-- 4. Datos --}}
        <section class="panel panel-quieto p-6">
            <h2 class="font-semibold"><span class="mr-2 inline-flex size-6 items-center justify-center rounded-full bg-marca text-xs text-white">4</span>Datos de la cotización</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="sucursal_id" class="etiqueta">Sucursal</label>
                    <select id="sucursal_id" name="sucursal_id" class="campo" x-model.number="sucursal" required>
                        @foreach ($sucursales as $s)
                            <option value="{{ $s->id }}">{{ $s->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="validez_hasta" class="etiqueta">Válida hasta</label>
                    <input id="validez_hasta" name="validez_hasta" type="date" class="campo" value="{{ old('validez_hasta', $validezPorDefecto) }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="observaciones" class="etiqueta">Observaciones (opcional)</label>
                    <textarea id="observaciones" name="observaciones" rows="2" maxlength="1000" class="campo">{{ old('observaciones') }}</textarea>
                </div>
            </div>
        </section>

        <div class="flex gap-3">
            <button class="btn-primario">Crear cotización</button>
            <a href="{{ route('cotizaciones.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('cotizacionNueva', (cfg) => ({
                texto: '', resultados: [], buscando: false, cliente: null, nuevoCliente: false,
                equipoId: '', equipoNuevo: false, marcaId: '',
                modelos: cfg.modelos, fallas: cfg.fallas, sucursal: cfg.sucursal, regla: cfg.regla,
                get modelosDeMarca() { return this.modelos[this.marcaId] || []; },
                async buscar() {
                    if (this.texto.trim().length < 2) { this.resultados = []; return; }
                    this.buscando = true;
                    try {
                        const r = await fetch(cfg.urlClientes + '?q=' + encodeURIComponent(this.texto), { headers: { Accept: 'application/json' } });
                        this.resultados = r.ok ? await r.json() : [];
                    } catch (e) { this.resultados = []; }
                    this.buscando = false;
                },
                elegirCliente(c) {
                    this.cliente = c; this.resultados = []; this.texto = c.nombre;
                    this.equipoNuevo = false; this.equipoId = c.equipos.length ? c.equipos[0].id : '';
                },
                quitarCliente() { this.cliente = null; this.equipoId = ''; this.equipoNuevo = false; this.texto = ''; this.resultados = []; },
            }));
        });
    </script>
</x-app-layout>
