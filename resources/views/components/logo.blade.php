@php
    $logoTaller = auth()->check() ? \App\Models\Taller::query()->find(auth()->user()->taller_id)?->logoUrl() : null;
@endphp
@if ($logoTaller)
    <span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-lg border border-borde bg-white p-1']) }}>
        <img src="{{ $logoTaller }}" alt="Logo de la empresa" class="h-full w-full object-contain">
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-lg bg-[#090a0c] p-1.5']) }}>
        <img src="{{ asset('img/moransoft-simbolo.png') }}" alt="Logo de MORANSOFT" class="h-full w-full object-contain">
    </span>
@endif
