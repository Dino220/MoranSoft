<x-app-layout titulo="Empresa">
    <x-slot name="header">Datos de la empresa</x-slot>

    <form method="POST" action="{{ route('empresa.update') }}" enctype="multipart/form-data" class="panel max-w-2xl space-y-5 p-6">
        @csrf
        @method('PUT')

        <div class="flex flex-wrap items-center gap-5">
            <span class="inline-flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-borde bg-white p-2">
                @if ($taller->logoUrl())
                    <img src="{{ $taller->logoUrl() }}" alt="Logo actual" class="h-full w-full object-contain">
                @else
                    <span class="text-center text-xs text-plomo-600">Sin logo</span>
                @endif
            </span>
            <div class="min-w-[14rem] flex-1">
                <label for="logo" class="etiqueta">Logo de la empresa</label>
                <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="campo">
                <p class="mt-1 text-sm text-plomo-600">PNG, JPG o WEBP. Se reduce solo para que pese poco. Mejor un PNG con fondo transparente.</p>
                @if ($taller->logo_ruta)
                    <label class="mt-2 flex items-center gap-2 text-sm">
                        <input type="checkbox" name="quitar_logo" value="1" class="h-4 w-4 rounded border-borde text-marca focus:ring-cielo">
                        Quitar el logo actual
                    </label>
                @endif
            </div>
        </div>

        <div>
            <label for="nombre" class="etiqueta">Nombre comercial</label>
            <input id="nombre" name="nombre" value="{{ old('nombre', $taller->nombre) }}" required maxlength="150" class="campo">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="razon_social" class="etiqueta">Razón social</label>
                <input id="razon_social" name="razon_social" value="{{ old('razon_social', $taller->razon_social) }}" maxlength="200" class="campo">
            </div>
            <div>
                <label for="ruc" class="etiqueta">RUC</label>
                <input id="ruc" name="ruc" value="{{ old('ruc', $taller->ruc) }}" maxlength="13" class="campo font-mono">
            </div>
        </div>
        <div>
            <label for="direccion" class="etiqueta">Dirección</label>
            <input id="direccion" name="direccion" value="{{ old('direccion', $taller->direccion) }}" maxlength="255" class="campo">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="telefono" class="etiqueta">Teléfono</label>
                <input id="telefono" name="telefono" value="{{ old('telefono', $taller->telefono) }}" maxlength="30" class="campo">
            </div>
            <div>
                <label for="email" class="etiqueta">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email', $taller->email) }}" maxlength="150" class="campo">
            </div>
        </div>
        <div>
            <label for="cotizacion_condiciones" class="etiqueta">Condiciones por defecto de las cotizaciones</label>
            <textarea id="cotizacion_condiciones" name="cotizacion_condiciones" rows="5" maxlength="2000" class="campo" placeholder="1. Forma de pago: 50% anticipado y 50% contra entrega&#10;2. Tiempo de entrega: 5 días hábiles posterior al pago inicial&#10;3. Método de pago: transferencia a la cuenta bancaria&#10;4. Esta cotización no incluye costos de envío">{{ old('cotizacion_condiciones', $taller->configuracion['cotizacion_condiciones'] ?? '') }}</textarea>
            <p class="mt-1 text-sm text-plomo-600">Salen en el PDF de cada cotización; en cada una se pueden cambiar.</p>
        </div>
        <div class="border-t border-plomo-200 pt-4"><button class="btn-primario brilla">Guardar</button></div>
    </form>
</x-app-layout>
