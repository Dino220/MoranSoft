@php
    $fotos = $orden->evidencias()->latest()->get();
    $puedeSubir = auth()->user()->tienePermiso('mesa.operar') || auth()->user()->tienePermiso('ordenes.cambiar_estado') || auth()->user()->tienePermiso('ordenes.crear');
    $tiposFoto = ['recepcion' => 'Recepción', 'diagnostico' => 'Diagnóstico', 'reparacion' => 'Reparación', 'entrega' => 'Entrega', 'otro' => 'Otra'];
@endphp
<section class="panel p-5">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h2 class="font-semibold">Fotos del equipo</h2>
            <p class="mt-1 text-sm text-tinta-suave">Quedan reducidas automáticamente; sirven de respaldo del estado en que llegó y salió el equipo.</p>
        </div>
        <span class="insignia">{{ $fotos->count() }}</span>
    </div>

    @if ($fotos->isNotEmpty())
        <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($fotos as $foto)
                <li class="overflow-hidden rounded-lg border border-borde bg-plomo-50">
                    <a href="{{ route('evidencias.ver', $foto->id) }}" target="_blank" rel="noopener">
                        <img src="{{ route('evidencias.ver', $foto->id) }}" alt="{{ $foto->descripcion ?? 'Foto de la orden' }}" loading="lazy" class="h-28 w-full object-cover">
                    </a>
                    <div class="space-y-1 p-2 text-xs">
                        <p class="font-semibold">{{ $tiposFoto[$foto->tipo] ?? 'Otra' }} · {{ $foto->created_at?->timezone(config('app.timezone'))->format('d/m H:i') }}</p>
                        @if ($foto->descripcion)<p class="text-tinta-suave">{{ $foto->descripcion }}</p>@endif
                        <p class="text-tinta-suave">{{ number_format($foto->tamano / 1024, 0) }} KB</p>
                        @if ($puedeSubir)
                            <form method="POST" action="{{ route('evidencias.destroy', $foto->id) }}" onsubmit="return confirm('¿Quitar esta foto?')">
                                @csrf @method('DELETE')
                                <button class="text-peligro underline">Quitar</button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-4 text-sm text-tinta-suave">Todavía no hay fotos en esta orden.</p>
    @endif

    @if ($puedeSubir)
        <form method="POST" action="{{ route('evidencias.store', $orden->id) }}" enctype="multipart/form-data" class="mt-4 space-y-3 rounded-lg border border-borde bg-plomo-50 p-4">
            @csrf
            <div>
                <label for="fotos" class="etiqueta">Agregar fotos</label>
                <input id="fotos" type="file" name="fotos[]" accept="image/*" multiple required class="campo">
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="foto_tipo" class="etiqueta">Momento</label>
                    <select id="foto_tipo" name="tipo" class="campo">
                        @foreach ($tiposFoto as $valor => $texto)<option value="{{ $valor }}" @selected($valor === ($orden->estado === 'RECIBIDO' ? 'recepcion' : 'reparacion'))>{{ $texto }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="foto_desc" class="etiqueta">Nota (opcional)</label>
                    <input id="foto_desc" name="descripcion" maxlength="255" class="campo" placeholder="Ej.: rayón en la esquina">
                </div>
            </div>
            <button class="btn-marca">Subir fotos</button>
        </form>
    @endif
</section>
