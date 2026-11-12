<x-app-layout titulo="Plantillas de avisos">
    <x-slot name="header">Plantillas de avisos</x-slot>
    <x-slot name="acciones"><a href="{{ route('avisos.index') }}" class="btn-secundario">Volver</a></x-slot>

    <p class="mb-4 max-w-3xl text-sm text-plomo-600">
        Estos son los textos de los avisos. Los automáticos salen solos cuando ocurre algo (cambio de estado, cotización lista, pago, retiro por vencer); si desactiva uno, ese aviso deja de enviarse.
        Variables disponibles: @foreach ($variables as $v)<code class="rounded bg-plomo-100 px-1">{{ $v }}</code> @endforeach
    </p>

    <div class="space-y-4">
        @foreach ($plantillas as $p)
            <form method="POST" action="{{ route('avisos.plantillas.actualizar', $p->id) }}" class="panel max-w-3xl space-y-3 p-5">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">{{ $p->nombre }}</h2>
                    <span class="insignia {{ $p->automatica ? 'border-cielo/40 bg-cielo/10 text-marca' : 'border-plomo-400 bg-plomo-100 text-plomo-700' }}">{{ $p->automatica ? 'Automático' : 'Manual' }}</span>
                </div>
                <input name="titulo" value="{{ $p->titulo }}" required maxlength="120" class="campo" aria-label="Título">
                <textarea name="mensaje" rows="3" required maxlength="600" class="campo" aria-label="Mensaje">{{ $p->mensaje }}</textarea>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="activo" value="1" @checked($p->activo) class="h-5 w-5 rounded border-borde text-marca"> Activa</label>
                    <button class="btn-secundario px-3">Guardar</button>
                </div>
            </form>
        @endforeach
    </div>
</x-app-layout>
