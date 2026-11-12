<x-app-layout titulo="Parámetros del taller">
    <x-slot name="header">Parámetros del taller</x-slot>

    <form method="POST" action="{{ route('parametros.update') }}" class="max-w-4xl space-y-6">
        @csrf @method('PUT')
        @foreach ($grupos as $titulo => $campos)
            <section class="panel p-6">
                <h2 class="mb-4 font-display text-lg font-semibold text-marca">{{ $titulo }}</h2>
                <div class="space-y-4">
                    @foreach ($campos as $clave => [$etiqueta, $unidad, $ayuda])
                        <div class="grid items-start gap-2 sm:grid-cols-[1fr_16rem]">
                            <div>
                                <label for="{{ $clave }}" class="etiqueta">{{ $etiqueta }}</label>
                                <p class="text-xs text-plomo-600">{{ $ayuda }}</p>
                                @error($clave)<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
                            </div>
                            @if (is_array($unidad))
                                <select id="{{ $clave }}" name="{{ $clave }}" class="campo">
                                    @foreach ($unidad as $valor => $texto)
                                        <option value="{{ $valor }}" @selected((string) old($clave, $valores[$clave]) === (string) $valor)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                            @else
                                <div class="flex items-center gap-2">
                                    <input id="{{ $clave }}" name="{{ $clave }}" type="number" step="0.01" min="0" required value="{{ old($clave, $valores[$clave]) }}" class="campo">
                                    <span class="text-sm text-plomo-600">{{ $unidad }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <button class="btn-primario brilla">Guardar parámetros</button>
    </form>
</x-app-layout>
