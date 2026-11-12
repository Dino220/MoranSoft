@props(['valor', 'textos' => null])
@php $textos ??= \App\Models\OrdenServicio::ESTADOS_TEXTO + ['BORRADOR' => 'Borrador', 'ENVIADA' => 'Enviada', 'APROBADA' => 'Aprobada', 'RECHAZADA' => 'Rechazada', 'CONVERTIDA' => 'Convertida en orden']; @endphp
<span class="insignia insignia-{{ $valor }}">{{ $textos[$valor] ?? $valor }}</span>
