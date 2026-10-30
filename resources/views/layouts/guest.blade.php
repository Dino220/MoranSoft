<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <title>{{ config('app.name', 'MORANSOFT') }}</title>
        @include('layouts.partials.fuentes')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="min-h-screen lg:grid lg:grid-cols-[1fr_28rem]">
            <section class="relative hidden flex-col justify-between overflow-hidden bg-marca-oscuro p-12 text-white lg:flex">
                <div class="fondo-rejilla absolute inset-0" aria-hidden="true"></div>
                <div class="anillo right-10 top-1/3 h-72 w-72" aria-hidden="true"></div>
                <div class="anillo right-10 top-1/3 h-72 w-72" style="animation-delay: 2.5s" aria-hidden="true"></div>
                <a href="/" class="relative flex items-center gap-3">
                    <x-logo class="h-11 w-11" />
                    <span class="font-display text-xl font-semibold">MORANSOFT</span>
                </a>
                <div class="relative">
                    <svg viewBox="0 0 320 220" class="flota mb-8 w-72" role="img" aria-label="Ilustración de un televisor con barras de calibración">
                        <rect x="8" y="8" width="304" height="176" rx="14" fill="#0C4A6E" stroke="#38BDF8" stroke-width="4"/>
                        <rect x="24" y="24" width="272" height="144" rx="6" fill="#F0F9FF"/>
                        <clipPath id="pantalla-login"><rect x="24" y="24" width="272" height="144" rx="6"/></clipPath>
                        <g clip-path="url(#pantalla-login)">
                            <rect x="24" y="24" width="39" height="104" fill="#F0F9FF"/><rect x="63" y="24" width="39" height="104" fill="#BAE6FD"/>
                            <rect x="102" y="24" width="39" height="104" fill="#38BDF8"/><rect x="141" y="24" width="39" height="104" fill="#0EA5E9"/>
                            <rect x="180" y="24" width="39" height="104" fill="#0369A1"/><rect x="219" y="24" width="39" height="104" fill="#0C4A6E"/>
                            <rect x="258" y="24" width="38" height="104" fill="#1E293B"/>
                            <rect x="24" y="128" width="272" height="40" fill="#CBD5E1"/>
                            <rect class="barrido" x="24" y="24" width="272" height="30" fill="#fff" opacity=".22"/>
                        </g>
                        <path d="M130 184v22M190 184v22M104 208h112" stroke="#38BDF8" stroke-width="6" stroke-linecap="round"/>
                    </svg>
                    <h2 class="max-w-md font-display text-4xl font-semibold leading-tight">Cada televisor, de la recepción a la entrega.</h2>
                    <p class="mt-4 max-w-sm text-plomo-300">Órdenes, repuestos y cotizaciones del taller en un solo lugar.</p>
                </div>
                <div class="barras-prueba barras-vivas absolute inset-x-0 bottom-0 h-3" aria-hidden="true"></div>
            </section>

            <section class="flex min-h-screen flex-col justify-center bg-white px-6 py-10 sm:px-12">
                <a href="/" class="mb-8 flex items-center gap-3 lg:hidden">
                    <x-logo class="h-10 w-10" />
                    <span class="font-display text-lg font-semibold text-marca">MORANSOFT</span>
                </a>
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </section>
        </div>
    </body>
</html>
