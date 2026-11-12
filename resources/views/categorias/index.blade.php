<x-app-layout titulo="Categorías de productos">
    <x-slot name="header">Categorías de productos</x-slot>
    <x-slot name="acciones"><a href="{{ route('productos.index') }}" class="btn-secundario">Volver a productos</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-tinta-suave">Cree las categorías que use su taller (repuestos electrónicos, consumibles, herramientas…). Con un <strong>prefijo</strong>, cada producto nuevo de esa categoría recibe un código único automático: REP-001, REP-002…</p>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="panel overflow-x-auto">
            <table class="tabla">
                <thead><tr><th scope="col">Categoría</th><th scope="col">Prefijo</th><th scope="col">Mano de obra incluida</th><th scope="col" class="num">Productos</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                    @forelse ($categorias as $c)
                        <tr>
                            <td class="font-medium">{{ $c->nombre }}</td>
                            <td class="font-mono text-sm">{{ $c->prefijo ?? '—' }}</td>
                            <td>
                                <form method="POST" action="{{ route('categorias.update', $c->id) }}" class="flex items-center gap-2">
                                    @csrf @method('PUT')
                                    <span class="text-sm">$</span>
                                    <input name="mano_obra_incluida" type="number" step="0.01" min="0" value="{{ $c->mano_obra_incluida }}" class="campo w-24 py-1" placeholder="0.00" aria-label="Mano de obra incluida de {{ $c->nombre }}">
                                    <button class="btn-secundario px-3">Guardar</button>
                                </form>
                            </td>
                            <td class="num">{{ $c->productos_count }}</td>
                            <td class="text-right"><form method="POST" action="{{ route('categorias.destroy', $c->id) }}">@csrf @method('DELETE')<button class="btn-secundario px-3">Quitar</button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-tinta-suave">Aún no hay categorías.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('categorias.store') }}" class="panel panel-quieto h-fit space-y-3 p-5">
            @csrf
            <h2 class="font-semibold">Nueva categoría</h2>
            <div>
                <label for="nombre" class="etiqueta">Nombre</label>
                <input id="nombre" name="nombre" class="campo" maxlength="100" required value="{{ old('nombre') }}" placeholder="Ej.: Repuestos electrónicos">
                @error('nombre')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="prefijo" class="etiqueta">Prefijo del código (opcional)</label>
                <input id="prefijo" name="prefijo" class="campo font-mono uppercase" maxlength="10" value="{{ old('prefijo') }}" placeholder="Ej.: REP">
                @error('prefijo')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="mano_obra_incluida" class="etiqueta">Mano de obra incluida al cotizar (opcional)</label>
                <input id="mano_obra_incluida" name="mano_obra_incluida" type="number" step="0.01" min="0" class="campo" value="{{ old('mano_obra_incluida') }}" placeholder="Ej.: 15.00">
                <p class="mt-1 text-sm text-plomo-600">Se suma al precio de cada repuesto de esta categoría, para que el cliente vea un solo valor.</p>
            </div>
            <button class="btn-marca w-full">Crear categoría</button>
        </form>
    </div>
</x-app-layout>
