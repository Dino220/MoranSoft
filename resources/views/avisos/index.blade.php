<x-app-layout titulo="Avisos al cliente">
    <x-slot name="header">Avisos al cliente</x-slot>
    @if (auth()->user()->tienePermiso('parametros.editar'))
        <x-slot name="acciones"><a href="{{ route('avisos.plantillas') }}" class="btn-secundario">Editar plantillas</a></x-slot>
    @endif

    @if (session('whatsapp'))
        <div class="panel mb-4 flex flex-wrap items-center justify-between gap-3 border-l-4 border-l-exito p-4">
            <p class="text-sm">¿El cliente no tiene la app? Envíele el mismo aviso por WhatsApp.</p>
            <a href="{{ session('whatsapp') }}" target="_blank" rel="noopener" class="btn-primario">Abrir WhatsApp</a>
        </div>
    @endif

    <form method="POST" action="{{ route('avisos.enviar') }}" class="panel max-w-3xl space-y-4 p-6"
          x-data='{ plantillas: @json($plantillas), titulo: @json(old("titulo", "")), mensaje: @json(old("mensaje", "")),
                    elegir(id) { const p = this.plantillas.find(x => x.id == id); if (p) { this.titulo = p.titulo; this.mensaje = p.mensaje; } } }'>
        @csrf
        <div>
            <label for="orden_id" class="etiqueta">Orden del cliente</label>
            <select id="orden_id" name="orden_id" required class="campo">
                <option value="">Elija una orden…</option>
                @foreach ($ordenes as $o)
                    <option value="{{ $o->id }}" @selected((int) old('orden_id', $seleccionada ?? 0) === $o->id)>
                        {{ $o->numero }} · {{ trim(($o->cliente?->nombres ?? '').' '.($o->cliente?->apellidos ?? '')) }} · {{ $o->equipo?->modelo?->marca?->nombre }} {{ $o->equipo?->modelo?->nombre }} ({{ $o->estado }})
                    </option>
                @endforeach
            </select>
            @error('orden_id')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="plantilla" class="etiqueta">Plantilla (opcional)</label>
            <select id="plantilla" class="campo" @change="elegir($event.target.value)">
                <option value="">Escribir un aviso propio…</option>
                @foreach ($plantillas as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="titulo" class="etiqueta">Título</label>
            <input id="titulo" name="titulo" x-model="titulo" required maxlength="120" class="campo">
            @error('titulo')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="mensaje" class="etiqueta">Mensaje</label>
            <textarea id="mensaje" name="mensaje" x-model="mensaje" rows="4" required maxlength="600" class="campo"></textarea>
            <p class="mt-1 text-xs text-plomo-600">Puede usar {cliente}, {orden}, {equipo}, {taller}, {dias}, {limite} y {monto}: se reemplazan por los datos de la orden al enviar.</p>
            @error('mensaje')<p class="mt-1 text-sm text-peligro">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primario brilla">Enviar aviso</button>
    </form>

    <h2 class="mb-3 mt-8 font-display text-lg font-semibold text-marca">Avisos enviados</h2>
    <div class="panel overflow-x-auto">
        <table class="tabla">
            <thead><tr><th scope="col">Fecha</th><th scope="col">Cliente</th><th scope="col">Orden</th><th scope="col">Aviso</th><th scope="col">Estado</th></tr></thead>
            <tbody>
                @forelse ($historial as $h)
                    <tr>
                        <td class="whitespace-nowrap">{{ $h->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                        <td>{{ trim(($h->cliente?->nombres ?? '').' '.($h->cliente?->apellidos ?? '')) }}</td>
                        <td class="font-mono text-sm">{{ $h->orden?->numero }}</td>
                        <td><b>{{ $h->titulo }}</b><span class="block text-sm text-plomo-600">{{ $h->mensaje }}</span></td>
                        <td>{{ $h->leida_at ? 'Leído' : 'Sin leer' }}@if ($h->push_enviado_at) · push @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-plomo-600">Todavía no ha enviado avisos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
