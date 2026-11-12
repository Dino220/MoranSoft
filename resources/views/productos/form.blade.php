<x-app-layout :titulo="$producto ? 'Editar producto' : 'Nuevo producto'">
    <x-slot name="header">{{ $producto ? 'Editar producto' : 'Nuevo producto' }}</x-slot>
    <x-slot name="acciones"><a href="{{ route('productos.index') }}" class="btn-secundario">Volver</a></x-slot>

    <form method="POST" action="{{ $producto ? route('productos.update', $producto->id) : route('productos.store') }}" class="panel max-w-2xl space-y-4 p-6">
        @csrf
        @if ($producto) @method('PUT') @endif
        @if ($volver) <input type="hidden" name="volver" value="{{ $volver }}"> @endif

        <div>
            <label for="categoria_id" class="etiqueta">Categoría</label>
            <select id="categoria_id" name="categoria_id" class="campo">
                <option value="">Sin categoría</option>
                @foreach ($categorias as $c)<option value="{{ $c->id }}" @selected((int) old('categoria_id', $producto->categoria_id ?? 0) === $c->id)>{{ $c->nombre }}@if ($c->prefijo) ({{ $c->prefijo }})@endif</option>@endforeach
            </select>
            <p class="mt-1 text-sm text-plomo-600">Si la categoría tiene prefijo y deja el código vacío, se genera solo. <a href="{{ route('categorias.index') }}" class="text-acento underline">Administrar categorías</a></p>
            @error('categoria_id')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-[12rem_1fr]">
            <div>
                <label for="codigo" class="etiqueta">Código</label>
                <input id="codigo" name="codigo" value="{{ old('codigo', $producto->codigo ?? '') }}" maxlength="50" class="campo font-mono uppercase" placeholder="{{ $producto ? 'Ej. FUE-43' : 'Vacío = automático' }}">
                @error('codigo')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nombre" class="etiqueta">Nombre</label>
                <input id="nombre" name="nombre" value="{{ old('nombre', $producto->nombre ?? '') }}" required maxlength="150" class="campo" placeholder="Ej. Fuente de poder 43 pulgadas">
                @error('nombre')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="unidad" class="etiqueta">Unidad</label>
                <input id="unidad" name="unidad" value="{{ old('unidad', $producto->unidad ?? 'unidad') }}" required maxlength="20" class="campo">
            </div>
            <div>
                <label for="precio_venta" class="etiqueta">Precio de venta ($)</label>
                <input id="precio_venta" type="number" step="0.01" min="0" name="precio_venta" value="{{ old('precio_venta', $producto->precio_venta ?? '') }}" required class="campo">
                @error('precio_venta')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="mano_obra_incluida" class="etiqueta">Mano de obra incluida ($)</label>
                <input id="mano_obra_incluida" type="number" step="0.01" min="0" name="mano_obra_incluida" value="{{ old('mano_obra_incluida', $producto->mano_obra_incluida ?? '') }}" class="campo" placeholder="Usa la de la categoría">
                <p class="mt-1 text-xs text-plomo-600">Se suma a este repuesto al cotizar. Vacío = la de su categoría.</p>
            </div>
            <div>
                <label for="iva_porcentaje" class="etiqueta">IVA (%)</label>
                <input id="iva_porcentaje" type="number" step="0.01" min="0" max="100" name="iva_porcentaje" value="{{ old('iva_porcentaje', $producto->iva_porcentaje ?? $ivaPorDefecto) }}" required class="campo">
            </div>
        </div>
        <div>
            <label for="descripcion" class="etiqueta">Descripción (opcional)</label>
            <textarea id="descripcion" name="descripcion" rows="2" maxlength="1000" class="campo">{{ old('descripcion', $producto->descripcion ?? '') }}</textarea>
        </div>
        @if ($producto)
            <label class="flex min-h-[2.75rem] items-center gap-3">
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" @checked(old('activo', $producto->activo)) class="h-5 w-5 rounded border-borde text-marca focus:ring-cielo">
                <span>Producto activo <span class="text-sm text-plomo-600">(si lo desmarca, ya no aparece en compras nuevas)</span></span>
            </label>
        @endif
        <div class="flex gap-3 border-t border-plomo-200 pt-4">
            <button class="btn-primario brilla">{{ $producto ? 'Guardar cambios' : 'Crear producto' }}</button>
            <a href="{{ route('productos.index') }}" class="btn-secundario">Cancelar</a>
        </div>
    </form>
</x-app-layout>
