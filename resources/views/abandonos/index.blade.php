@php
    $etapas = [
        'EN_BODEGA' => ['En bodega', 'border-alerta/50 bg-alerta/15 text-[#8a5a00]'],
        'DESARMADO' => ['Desarmado', 'border-cielo/40 bg-cielo/10 text-marca'],
        'CHATARRA' => ['Chatarra', 'border-plomo-400 bg-plomo-100 text-plomo-700'],
    ];
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
@endphp
<x-app-layout titulo="Equipos no retirados">
    <x-slot name="header">Equipos no retirados</x-slot>

    <form method="GET" class="mb-4 flex items-end gap-3">
        <div>
            <label for="sucursal" class="etiqueta">Sucursal</label>
            <select id="sucursal" name="sucursal" class="campo" onchange="this.form.submit()">
                <option value="">Todas</option>
                @foreach ($sucursales as $s)<option value="{{ $s->id }}" @selected($sucursalId === $s->id)>{{ $s->nombre }}</option>@endforeach
            </select>
        </div>
    </form>

    <section class="panel mb-6 overflow-hidden">
        <header class="border-b border-plomo-200 bg-plomo-50 px-4 py-3">
            <h2 class="font-display text-lg font-semibold text-marca">Vencidos y por vencer</h2>
            <p class="text-sm text-plomo-600">Equipos listos (o diagnosticados sin respuesta) que el cliente no ha retirado. El plazo y el bodegaje diario se cambian en los parámetros del taller.</p>
        </header>
        @forelse ($pendientes as $f)
            @php($o = $f['orden'])
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-plomo-100 px-4 py-3 first:border-t-0">
                <div>
                    <a href="{{ route('ordenes.show', $o->id) }}" class="font-mono font-semibold text-marca hover:underline">{{ $o->numero }}</a>
                    <span class="ml-2 text-sm">{{ trim(($o->cliente?->nombres ?? '').' '.($o->cliente?->apellidos ?? '')) }}</span>
                    <p class="text-sm text-plomo-600">
                        {{ $o->equipo?->modelo?->marca?->nombre }} {{ $o->equipo?->modelo?->nombre }} ·
                        {{ $f['estado'] === 'LISTO' ? 'Listo para retirar' : 'Esperando aprobación' }} desde {{ $f['desde']->format('d/m/Y') }}
                    </p>
                </div>
                <div class="text-right text-sm">
                    <p><b class="tabular-nums">{{ $f['dias'] }}</b> de {{ $f['limite'] }} días</p>
                    @if ($f['nivel'] === 'vencido')
                        <p class="text-peligro">Vencido hace {{ $f['exceso'] }} días · bodegaje <b class="tabular-nums">${{ number_format($f['bodegaje'], 2) }}</b></p>
                    @else
                        <p class="text-[#8a5a00]">Vence en {{ $f['limite'] - $f['dias'] }} días</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($f['whatsapp'])<a href="{{ $f['whatsapp'] }}" target="_blank" rel="noopener" class="btn-secundario px-3">Avisar por WhatsApp</a>@endif
                    @if ($f['nivel'] === 'vencido')
                        <form method="POST" action="{{ route('abandonos.declarar', $o->id) }}" onsubmit="return confirm('¿Declarar este equipo como abandonado?')">
                            @csrf
                            <input type="hidden" name="notas" value="">
                            <button class="btn-primario px-3">Declarar abandonado</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="p-6 text-center text-exito">✓ No hay equipos vencidos ni por vencer.</p>
        @endforelse
    </section>

    <h2 class="mb-3 font-display text-lg font-semibold text-marca">Abandonados</h2>
    @forelse ($abandonos as $a)
        @php($o = $a->orden)
        <article class="panel mb-4 p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <a href="{{ route('ordenes.show', $o->id) }}" class="font-mono font-semibold text-marca hover:underline">{{ $o->numero }}</a>
                    <span class="ml-2 text-sm">{{ trim(($o->cliente?->nombres ?? '').' '.($o->cliente?->apellidos ?? '')) }}</span>
                    <p class="text-sm text-plomo-600">{{ $o->equipo?->modelo?->marca?->nombre }} {{ $o->equipo?->modelo?->nombre }} · declarado {{ $a->fecha_declaracion->format('d/m/Y') }} tras {{ $a->dias_sin_retirar }} días · bodegaje adeudado ${{ number_format((float) $a->bodegaje_adeudado, 2) }}</p>
                </div>
                <span class="insignia {{ $etapas[$a->estado][1] }}">{{ $etapas[$a->estado][0] }}</span>
            </div>

            @if ($a->repuestos->isNotEmpty())
                <p class="mt-2 text-sm"><b>Repuestos recuperados:</b>
                    @foreach ($a->repuestos as $r){{ $num($r->cantidad) }} × {{ $r->producto?->nombre }}@if (! $loop->last), @endif @endforeach
                </p>
            @endif
            @if ($a->estado === 'CHATARRA')
                <p class="mt-2 text-sm text-plomo-600">Dado de baja el {{ $a->fecha_chatarra->format('d/m/Y') }}@if ($a->valor_chatarra !== null) · recuperado por la chatarra: ${{ number_format((float) $a->valor_chatarra, 2) }}@endif</p>
            @else
                <form method="POST" action="{{ route('abandonos.desarmar', $a->id) }}" class="mt-3 grid items-end gap-2 sm:grid-cols-[1fr_8rem_auto]">
                    @csrf
                    <div>
                        <label class="etiqueta">Repuesto recuperado</label>
                        <select name="repuestos[0][producto_id]" class="campo">
                            <option value="">Elija…</option>
                            @foreach ($productos as $p)<option value="{{ $p->id }}">{{ $p->codigo }} · {{ $p->nombre }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="etiqueta">Cantidad</label><input type="number" step="0.01" min="0" name="repuestos[0][cantidad]" class="campo"></div>
                    <button class="btn-secundario">Ingresar al inventario</button>
                </form>
                <form method="POST" action="{{ route('abandonos.chatarra', $a->id) }}" class="mt-3 flex flex-wrap items-end gap-2 border-t border-plomo-200 pt-3" onsubmit="return confirm('Esto cierra la orden y manda el equipo a chatarra. ¿Continuar?')">
                    @csrf
                    <div><label class="etiqueta">Valor obtenido por la chatarra (opcional)</label><input type="number" step="0.01" min="0" name="valor_chatarra" class="campo w-40"></div>
                    <button class="btn-secundario">Dar de baja como chatarra</button>
                </form>
            @endif
        </article>
    @empty
        <div class="panel p-6 text-center text-plomo-600">Todavía no hay equipos declarados abandonados.</div>
    @endforelse
</x-app-layout>
