<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <title>{{ isset($titulo) ? $titulo.' · ' : '' }}{{ config('app.name', 'MORANSOFT') }}</title>
        @include('layouts.partials.fuentes')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a href="#contenido" class="salto">Saltar al contenido</a>
        <div x-data="{ menu: false }" class="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
            @include('layouts.navigation')

            <div class="flex min-w-0 flex-col">
                <header class="flex items-center justify-between gap-4 border-b-4 border-cielo bg-white px-4 py-3 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" class="btn-secundario min-w-[2.75rem] px-2 lg:hidden" @click="menu = true" aria-label="Abrir menú" :aria-expanded="menu">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        @isset($header)
                            <h1 class="font-display text-xl font-semibold text-marca">{{ $header }}</h1>
                        @endisset
                    </div>
                    @isset($acciones)
                        <div class="flex items-center gap-2">{{ $acciones }}</div>
                    @endisset
                </header>

                <main id="contenido" class="flex-1 px-4 py-6 lg:px-8">
                    @if (session('exito'))
                        <div role="status" class="mb-4 rounded-md border border-exito bg-exito/10 px-4 py-3 text-sm text-exito">{{ session('exito') }}</div>
                    @endif
                    @if ($errors->any())
                        <div role="alert" class="mb-4 rounded-md border border-peligro bg-peligro/10 px-4 py-3 text-sm text-peligro">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
