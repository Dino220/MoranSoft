<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reparación de televisores en Guayaquil · MORANSOFT</title>
    <meta name="description" content="Taller de reparación de televisores en Guayaquil. Deje su equipo y siga cada paso de la reparación desde su celular, con un código o escaneando el QR de su comprobante.">
    <link rel="canonical" href="{{ route('inicio') }}">
    <meta property="og:title" content="Reparación de televisores en Guayaquil · MORANSOFT">
    <meta property="og:description" content="Siga el estado de la reparación de su televisor desde su celular.">
    <meta property="og:type" content="website">
    <script type="application/ld+json">
    @verbatim
    {"@context":"https://schema.org","@type":"LocalBusiness","name":"MORANSOFT ELECTRONIC INNOVATIONS","description":"Taller de reparación de televisores","address":{"@type":"PostalAddress","addressLocality":"Guayaquil","addressCountry":"EC"}}
    @endverbatim
    </script>
    @include('layouts.partials.fuentes')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-fondo">
    <a href="#contenido" class="salto">Saltar al contenido</a>

    <header class="border-b border-borde bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('inicio') }}" class="flex items-center gap-3">
                <x-logo class="h-10 w-10" />
                <span class="font-display text-lg font-semibold text-marca">MORANSOFT</span>
            </a>
            <nav class="flex items-center gap-5 text-sm font-semibold" aria-label="Principal">
                <a href="#como-funciona" class="hidden text-plomo-600 hover:text-marca sm:inline">Cómo funciona</a>
                <a href="#servicios" class="hidden text-plomo-600 hover:text-marca sm:inline">Servicios</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primario">Ir al panel</a>
                @else
                    <a href="{{ route('login') }}" class="btn-primario">Acceso del taller</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="contenido">
        <section class="relative overflow-hidden bg-marca-oscuro text-white">
            <div class="fondo-rejilla absolute inset-0" aria-hidden="true"></div>
            <div class="mx-auto grid max-w-6xl gap-12 px-4 py-16 lg:grid-cols-[1fr_1.05fr] lg:items-center lg:py-24">
                <div class="relative">
                    <p class="entra inline-flex items-center gap-2 rounded-full border border-cielo-claro/50 px-3 py-1 text-sm font-semibold text-cielo-claro">
                        <span class="h-2 w-2 rounded-full bg-cielo-claro"></span> Taller en Guayaquil
                    </p>
                    <h1 class="entra mt-5 max-w-xl font-display text-4xl font-semibold leading-tight sm:text-5xl" style="animation-delay: .1s">Su televisor en reparación, siempre a la vista.</h1>
                    <p class="entra mt-5 max-w-lg text-lg text-plomo-300" style="animation-delay: .2s">Al dejar su equipo recibe un código y un QR para ver en qué paso va, sin llamar al taller.</p>

                    <form action="{{ route('consultar') }}" method="GET" class="entra mt-8 max-w-md rounded-lg bg-white p-4 text-tinta" style="animation-delay: .3s">
                        <label for="codigo" class="mb-2 block text-sm font-semibold text-marca">Ya dejé mi televisor: ver el estado</label>
                        <div class="flex gap-2">
                            <input id="codigo" name="codigo" required maxlength="14" autocomplete="off" placeholder="Código de 10 caracteres"
                                   class="campo flex-1 font-mono uppercase tracking-wider">
                            <button class="btn-primario brilla shrink-0 px-5">Consultar</button>
                        </div>
                        <p class="mt-2 text-sm text-plomo-600">Lo encuentra en el comprobante de ingreso, junto al QR.</p>
                    </form>
                </div>

                <div class="relative mx-auto w-full max-w-lg" aria-hidden="true">
                    <div class="anillo left-1/2 top-1/2 -ml-40 -mt-40 h-80 w-80"></div>
                    <div class="anillo left-1/2 top-1/2 -ml-40 -mt-40 h-80 w-80" style="animation-delay: 1.7s"></div>
                    <div class="anillo left-1/2 top-1/2 -ml-40 -mt-40 h-80 w-80" style="animation-delay: 3.4s"></div>

                    <svg viewBox="0 0 480 340" class="flota tv-hover relative w-full" role="img" aria-label="Ilustración de un televisor con barras de calibración">
                        <rect x="16" y="16" width="448" height="256" rx="20" fill="#0C4A6E" stroke="#38BDF8" stroke-width="5"/>
                        <clipPath id="pantalla-inicio"><rect x="36" y="36" width="408" height="216" rx="8"/></clipPath>
                        <g clip-path="url(#pantalla-inicio)">
                            <rect x="36" y="36" width="59" height="150" fill="#F0F9FF"/><rect x="95" y="36" width="59" height="150" fill="#BAE6FD"/>
                            <rect x="154" y="36" width="59" height="150" fill="#38BDF8"/><rect x="213" y="36" width="59" height="150" fill="#0EA5E9"/>
                            <rect x="272" y="36" width="59" height="150" fill="#0369A1"/><rect x="331" y="36" width="59" height="150" fill="#0C4A6E"/>
                            <rect x="390" y="36" width="54" height="150" fill="#1E293B"/>
                            <rect x="36" y="186" width="408" height="66" fill="#CBD5E1"/>
                            <rect x="36" y="186" width="136" height="66" fill="#334155"/>
                            <rect x="172" y="186" width="136" height="66" fill="#F8FAFC"/>
                            <rect class="barrido" x="36" y="36" width="408" height="44" fill="#fff" opacity=".22"/>
                        </g>
                        <path d="M170 272v36M310 272v36M130 312h220" stroke="#38BDF8" stroke-width="8" stroke-linecap="round"/>
                    </svg>

                    <span class="flota insignia insignia-LISTO absolute -left-2 top-6 bg-white shadow-lg" style="animation-delay: -2s">Listo para retirar</span>
                    <span class="flota insignia insignia-EN_REPARACION absolute -right-2 bottom-24 shadow-lg" style="animation-delay: -4s">En reparación</span>
                </div>
            </div>
            <div class="barras-prueba barras-vivas relative h-3" aria-hidden="true"></div>
        </section>

<section class="relative z-10 -mt-1 bg-plomo-100"><div class="mx-auto grid max-w-6xl gap-4 px-4 py-8 sm:grid-cols-2 lg:grid-cols-4" data-revela>
<div class="tarjeta flex items-center gap-4 rounded-lg border border-borde bg-white p-4"><span class="icono flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-acento text-white"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.5h6v6h-6zM13.5 4.5h6v6h-6zM3.75 13.5h6v6h-6zM13.5 13.5h2.25v2.25H13.5zM17.25 17.25h2.25v2.25h-2.25z"/></svg></span><div><p class="font-semibold text-marca">Código y QR</p><p class="text-sm text-plomo-600">Siga su equipo sin llamar</p></div></div>
<div class="tarjeta flex items-center gap-4 rounded-lg border border-borde bg-white p-4"><span class="icono flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-exito text-white"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span><div><p class="font-semibold text-marca">Cotización previa</p><p class="text-sm text-plomo-600">Usted aprueba el precio</p></div></div>
<div class="tarjeta flex items-center gap-4 rounded-lg border border-borde bg-white p-4"><span class="icono flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-alerta text-marca-oscuro"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg></span><div><p class="font-semibold text-marca">Garantía escrita</p><p class="text-sm text-plomo-600">En su comprobante</p></div></div>
<div class="tarjeta flex items-center gap-4 rounded-lg border border-borde bg-white p-4"><span class="icono flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-marca text-white"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg></span><div><p class="font-semibold text-marca">App móvil</p><p class="text-sm text-plomo-600">Para clientes</p></div></div>
</div></section>

        <section class="bg-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 lg:grid-cols-2">
                <div>
                    <h2 class="max-w-md font-display text-3xl font-semibold text-marca">Siga cada paso desde su celular</h2>
                    <p class="mt-4 max-w-md text-lg text-plomo-600">Escanee el QR de su comprobante o escriba el código. Verá el estado, el historial y cuándo está listo, sin instalar nada.</p>
                    <ul class="mt-6 space-y-3">
                        @foreach (['Aviso claro en cada cambio de estado', 'Historial con fecha y hora', 'Funciona también en la app móvil'] as $b)
                            <li class="flex items-center gap-3 font-medium">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-marca text-white"><svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 011.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg></span>
                                {{ $b }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative mx-auto flex w-full max-w-md justify-center py-6">
                    <div class="absolute inset-y-0 left-6 w-40 rounded-lg bg-plomo-800" aria-hidden="true"></div>
                    <div class="absolute inset-y-6 right-6 w-40 rounded-lg bg-marca" aria-hidden="true"></div>
                    <figure class="relative w-64 rounded-[2rem] border-4 border-plomo-800 bg-white p-5 shadow-2xl" aria-label="Ejemplo de seguimiento en el celular">
                        <div class="mx-auto mb-4 h-1.5 w-16 rounded-full bg-plomo-300"></div>
                        <p class="font-mono text-sm text-plomo-600">OS-0042</p>
                        <p class="font-display text-lg font-semibold text-marca">Smart TV 50"</p>
                        <ol class="mt-4">
                            @foreach ([['Recibido', true, false], ['En diagnóstico', true, true], ['Esperando su aprobación', false, false], ['En reparación', false, false], ['Listo para retirar', false, false]] as $paso)
                                <li class="relative flex gap-3 pb-4 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute left-[9px] top-5 h-full w-0.5 {{ $paso[1] && ! $paso[2] ? 'bg-marca' : 'bg-plomo-300' }}"></span>
                                    @endunless
                                    <span @class(['relative mt-0.5 h-5 w-5 shrink-0 rounded-full border-2', 'border-marca bg-marca' => $paso[1] && ! $paso[2], 'border-cielo bg-cielo latido' => $paso[2], 'border-plomo-300 bg-white' => ! $paso[1]])></span>
                                    <p @class(['text-sm font-semibold', 'text-plomo-600' => ! $paso[1]])>{{ $paso[0] }}</p>
                                </li>
                            @endforeach
                        </ol>
                        <div class="mt-4 grid grid-cols-7 gap-0.5 rounded bg-plomo-100 p-2" aria-hidden="true">
                            @for ($i = 0; $i < 49; $i++)
                                <span class="aspect-square {{ ($i * 7 + intdiv($i, 3)) % 3 === 0 || in_array($i, [0, 1, 7, 6, 5, 13, 42, 43, 35, 48, 47, 41]) ? 'bg-plomo-900' : 'bg-plomo-100' }}"></span>
                            @endfor
                        </div>
                    </figure>
                </div>
            </div>
        </section>

        <section id="como-funciona" class="relative overflow-hidden bg-plomo-800 text-white">
            <div class="fondo-rejilla absolute inset-0 opacity-40" aria-hidden="true"></div>
            <div class="relative mx-auto max-w-6xl px-4 py-16">
                <h2 class="max-w-xl font-display text-3xl font-semibold">De la entrega al retiro, en cuatro pasos</h2>
                <ol class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Deje su equipo', 'Registramos el estado en que llega y le entregamos un comprobante con su código y un QR.'],
                        ['Revisamos la falla', 'Un técnico diagnostica el televisor y le informa la causa y el costo.'],
                        ['Usted decide', 'Recibe la cotización. La reparación empieza solo si usted la aprueba.'],
                        ['Retire su televisor', 'Le avisamos cuando está listo. El comprobante incluye la garantía.'],
                    ] as $paso)
                        <li class="tarjeta rounded-lg border border-plomo-600 bg-plomo-700 p-5">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-cielo-claro font-mono text-base font-semibold text-marca-oscuro">{{ $loop->iteration }}</span>
                            <h3 class="mt-4 text-lg font-semibold">{{ $paso[0] }}</h3>
                            <p class="mt-1 text-plomo-200">{{ $paso[1] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="servicios" class="relative overflow-hidden bg-plomo-50">
<div class="mx-auto max-w-6xl px-4 py-16" data-revela>
<h2 class="font-display text-3xl font-semibold text-marca">Qué reparamos</h2>
<p class="mt-3 max-w-xl text-plomo-600">Televisores LED, LCD y Smart TV de las marcas más comunes. Si no está seguro de la falla, tráigalo y la revisamos.</p>
<ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
<li class="tarjeta overflow-hidden rounded-lg border border-borde bg-white"><div class="h-36 bg-gradient-to-br from-marca to-marca-oscuro p-3"><svg viewBox="0 0 200 120" class="h-full w-full" aria-hidden="true"><rect x="30" y="10" width="140" height="84" rx="8" fill="#0F172A" stroke="#94A3B8" stroke-width="3"/><clipPath id="cs1"><rect x="38" y="18" width="124" height="68" rx="3"/></clipPath><g clip-path="url(#cs1)"><rect x="38" y="18" width="124" height="68" fill="#020617"/><g class="latido" style="transform-origin:100px 52px"><circle cx="100" cy="52" r="16" fill="none" stroke="#38BDF8" stroke-width="4"/><path d="M100 36v14" stroke="#38BDF8" stroke-width="4" stroke-linecap="round"/></g></g><path d="M85 94v10M115 94v10M70 106h60" stroke="#94A3B8" stroke-width="5" stroke-linecap="round"/></svg></div><div class="p-5"><h3 class="font-semibold text-marca">El televisor no enciende</h3><p class="mt-1 text-sm text-plomo-600">Fuente, placa o encendido: lo medimos antes de cambiar nada.</p></div></li>
<li class="tarjeta overflow-hidden rounded-lg border border-borde bg-white"><div class="h-36 bg-gradient-to-br from-plomo-700 to-plomo-900 p-3"><svg viewBox="0 0 200 120" class="h-full w-full" aria-hidden="true"><rect x="30" y="10" width="140" height="84" rx="8" fill="#0F172A" stroke="#94A3B8" stroke-width="3"/><clipPath id="cs2"><rect x="38" y="18" width="124" height="68" rx="3"/></clipPath><g clip-path="url(#cs2)"><rect x="38" y="18" width="124" height="68" fill="#BAE6FD"/><rect x="40" y="18" width="2" height="68" fill="#C62828" class="latido" style="animation-delay:0.0s"/><rect x="49" y="18" width="3" height="68" fill="#0F172A" class="latido" style="animation-delay:0.15s"/><rect x="58" y="18" width="4" height="68" fill="#2E7D32" class="latido" style="animation-delay:0.3s"/><rect x="67" y="18" width="5" height="68" fill="#0F172A" class="latido" style="animation-delay:0.44999999999999996s"/><rect x="76" y="18" width="2" height="68" fill="#0369A1" class="latido" style="animation-delay:0.6s"/><rect x="85" y="18" width="3" height="68" fill="#F2A900" class="latido" style="animation-delay:0.75s"/><rect x="94" y="18" width="4" height="68" fill="#0F172A" class="latido" style="animation-delay:0.8999999999999999s"/><rect x="103" y="18" width="5" height="68" fill="#C62828" class="latido" style="animation-delay:1.05s"/><rect x="112" y="18" width="2" height="68" fill="#0369A1" class="latido" style="animation-delay:1.2s"/><rect x="121" y="18" width="3" height="68" fill="#0F172A" class="latido" style="animation-delay:1.3499999999999999s"/><rect x="130" y="18" width="4" height="68" fill="#2E7D32" class="latido" style="animation-delay:1.5s"/><rect x="139" y="18" width="5" height="68" fill="#0F172A" class="latido" style="animation-delay:1.65s"/><rect x="148" y="18" width="2" height="68" fill="#F2A900" class="latido" style="animation-delay:1.7999999999999998s"/><rect x="157" y="18" width="3" height="68" fill="#0369A1" class="latido" style="animation-delay:1.95s"/></g><path d="M85 94v10M115 94v10M70 106h60" stroke="#94A3B8" stroke-width="5" stroke-linecap="round"/></svg></div><div class="p-5"><h3 class="font-semibold text-marca">Imagen con líneas o manchas</h3><p class="mt-1 text-sm text-plomo-600">Revisamos el panel y las conexiones internas para ubicar la causa.</p></div></li>
<li class="tarjeta overflow-hidden rounded-lg border border-borde bg-white"><div class="h-36 bg-gradient-to-br from-acento to-marca p-3"><svg viewBox="0 0 200 120" class="h-full w-full" aria-hidden="true"><rect x="30" y="10" width="140" height="84" rx="8" fill="#0F172A" stroke="#94A3B8" stroke-width="3"/><clipPath id="cs3"><rect x="38" y="18" width="124" height="68" rx="3"/></clipPath><g clip-path="url(#cs3)"><rect x="38" y="18" width="124" height="68" fill="#082F49"/><rect x="38" y="18" width="124" height="68" fill="#38BDF8" opacity=".12"/><circle cx="100" cy="52" r="10" fill="#F2A900"/><path d="M100 52l0 -22" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l0 22" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l-22 0" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l22 0" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l-16 -16" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l16 16" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l-16 16" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/><path d="M100 52l16 -16" stroke="#F2A900" stroke-width="3" stroke-linecap="round" class="latido"/></g><path d="M85 94v10M115 94v10M70 106h60" stroke="#94A3B8" stroke-width="5" stroke-linecap="round"/></svg></div><div class="p-5"><h3 class="font-semibold text-marca">Pantalla oscura</h3><p class="mt-1 text-sm text-plomo-600">Si se ve apenas con una linterna, suele ser la retroiluminación.</p></div></li>
<li class="tarjeta overflow-hidden rounded-lg border border-borde bg-white"><div class="h-36 bg-gradient-to-br from-plomo-800 to-marca-oscuro p-3"><svg viewBox="0 0 200 120" class="h-full w-full" aria-hidden="true"><rect x="30" y="10" width="140" height="84" rx="8" fill="#0F172A" stroke="#94A3B8" stroke-width="3"/><clipPath id="cs4"><rect x="38" y="18" width="124" height="68" rx="3"/></clipPath><g clip-path="url(#cs4)"><rect x="38" y="18" width="124" height="68" fill="#1E293B"/><path d="M78 44h14l16-12v40L92 60H78z" fill="#E2E8F0"/><path d="M118 40l24 24M142 40l-24 24" stroke="#C62828" stroke-width="5" stroke-linecap="round"/></g><path d="M85 94v10M115 94v10M70 106h60" stroke="#94A3B8" stroke-width="5" stroke-linecap="round"/></svg></div><div class="p-5"><h3 class="font-semibold text-marca">Sin sonido o con ruido</h3><p class="mt-1 text-sm text-plomo-600">Parlantes, amplificador y ajustes de audio.</p></div></li>
<li class="tarjeta overflow-hidden rounded-lg border border-borde bg-white"><div class="h-36 bg-gradient-to-br from-marca-claro to-marca-oscuro p-3"><svg viewBox="0 0 200 120" class="h-full w-full" aria-hidden="true"><rect x="30" y="10" width="140" height="84" rx="8" fill="#0F172A" stroke="#94A3B8" stroke-width="3"/><clipPath id="cs5"><rect x="38" y="18" width="124" height="68" rx="3"/></clipPath><g clip-path="url(#cs5)"><rect x="38" y="18" width="124" height="68" fill="#0C4A6E"/><path d="M48 34h30v18h30M48 70h40M130 30v30h22M110 70h42" stroke="#38BDF8" stroke-width="2" fill="none"/><rect x="82" y="30" width="26" height="22" rx="3" fill="#0F172A" stroke="#38BDF8"/><rect x="118" y="56" width="26" height="16" rx="3" fill="#0F172A" stroke="#38BDF8"/><circle cx="52" cy="70" r="4" fill="#C62828" class="latido"/><circle cx="148" cy="30" r="4" fill="#2E7D32" class="latido" style="animation-delay:.6s"/></g><path d="M85 94v10M115 94v10M70 106h60" stroke="#94A3B8" stroke-width="5" stroke-linecap="round"/></svg></div><div class="p-5"><h3 class="font-semibold text-marca">Placa y fuente de poder</h3><p class="mt-1 text-sm text-plomo-600">Reparamos componentes y dejamos registrado cada repuesto.</p></div></li>
<li class="tarjeta overflow-hidden rounded-lg border border-borde bg-white"><div class="h-36 bg-gradient-to-br from-plomo-600 to-plomo-900 p-3"><svg viewBox="0 0 200 120" class="h-full w-full" aria-hidden="true"><rect x="30" y="10" width="140" height="84" rx="8" fill="#0F172A" stroke="#94A3B8" stroke-width="3"/><clipPath id="cs6"><rect x="38" y="18" width="124" height="68" rx="3"/></clipPath><g clip-path="url(#cs6)"><rect x="38" y="18" width="124" height="68" fill="#1E293B"/><g fill="none" stroke="#38BDF8" stroke-width="4" stroke-linecap="round"><path d="M72 46a40 40 0 0156 0" class="latido"/><path d="M82 56a26 26 0 0136 0" class="latido" style="animation-delay:.2s"/><path d="M92 66a12 12 0 0116 0" class="latido" style="animation-delay:.4s"/></g><circle cx="100" cy="74" r="3.5" fill="#38BDF8"/></g><path d="M85 94v10M115 94v10M70 106h60" stroke="#94A3B8" stroke-width="5" stroke-linecap="round"/></svg></div><div class="p-5"><h3 class="font-semibold text-marca">Smart TV y conexión</h3><p class="mt-1 text-sm text-plomo-600">Wi-Fi, aplicaciones y entradas que no responden.</p></div></li>
</ul>
</div>
</section>

<section class="relative overflow-hidden bg-plomo-900 text-white">
    <div class="fondo-rejilla absolute inset-0 opacity-30" aria-hidden="true"></div>
    <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 lg:grid-cols-2" data-revela>
        <div class="relative order-2 lg:order-1" aria-hidden="true">
            <svg viewBox="0 0 560 340" class="w-full">
                <circle cx="280" cy="170" r="150" fill="#0C4A6E" opacity=".45"/>
                <rect x="20" y="270" width="520" height="24" rx="4" fill="#475569"/><path d="M60 294v36M500 294v36" stroke="#334155" stroke-width="10"/>
                <rect x="60" y="70" width="300" height="190" rx="12" fill="#1E293B" stroke="#38BDF8" stroke-width="3"/>
                <rect x="84" y="94" width="252" height="142" rx="6" fill="#0C4A6E"/>
                <path d="M100 120h70v30h60M100 210h90M250 106v50h70M220 210h100M130 150v40" stroke="#38BDF8" stroke-width="2.5" fill="none"/>
                <rect x="170" y="108" width="52" height="40" rx="4" fill="#0F172A" stroke="#38BDF8"/><rect x="240" y="170" width="60" height="36" rx="4" fill="#0F172A" stroke="#38BDF8"/><rect x="104" y="170" width="34" height="28" rx="4" fill="#0F172A" stroke="#38BDF8"/>
                <circle cx="108" cy="106" r="5" fill="#C62828" class="latido"/><circle cx="320" cy="106" r="5" fill="#2E7D32" class="latido" style="animation-delay:.7s"/><circle cx="320" cy="224" r="5" fill="#F2A900" class="latido" style="animation-delay:1.1s"/>
                <rect x="390" y="130" width="110" height="140" rx="14" fill="#F2A900"/><rect x="404" y="144" width="82" height="36" rx="5" fill="#E0F2FE"/><text x="445" y="170" text-anchor="middle" font-family="Fira Code,monospace" font-size="20" font-weight="600" fill="#0C4A6E">12.4</text>
                <circle cx="445" cy="222" r="26" fill="#1E293B"/><path d="M445 222l12-14" stroke="#fff" stroke-width="4" stroke-linecap="round"/>
                <path d="M400 118C420 90 450 80 470 40" stroke="#94A3B8" stroke-width="6" stroke-linecap="round" fill="none"/><path d="M470 40l10-14" stroke="#F2A900" stroke-width="6" stroke-linecap="round"/>
                <g fill="none" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round" opacity=".6"><path class="flota" d="M486 18c-8-10 8-14 0-26"/><path class="flota" d="M498 22c-8-10 8-14 0-26" style="animation-delay:-2s"/></g>
            </svg>
        </div>
        <div class="order-1 lg:order-2">
            <p class="font-mono text-sm font-semibold text-cielo-claro">Mesa de trabajo</p>
            <h2 class="mt-2 font-display text-3xl font-semibold">Cada reparación se hace con método y queda registrada</h2>
            <p class="mt-4 text-lg text-plomo-300">Nuestro técnico diagnostica con instrumentos, anota lo que encuentra y usa solo repuestos que quedan identificados.</p>
            <ul class="mt-6 space-y-3">
                <li class="tarjeta flex gap-3 rounded-lg border border-plomo-600 bg-plomo-800 p-4"><span class="icono mt-0.5 h-3 w-3 shrink-0 rounded-full bg-cielo"></span><span><b>Diagnóstico medido.</b> Se revisa con instrumentos antes de proponer un repuesto.</span></li>
                <li class="tarjeta flex gap-3 rounded-lg border border-plomo-600 bg-plomo-800 p-4"><span class="icono mt-0.5 h-3 w-3 shrink-0 rounded-full bg-alerta"></span><span><b>Repuestos con trazabilidad.</b> Sabemos de qué proveedor viene cada pieza instalada.</span></li>
                <li class="tarjeta flex gap-3 rounded-lg border border-plomo-600 bg-plomo-800 p-4"><span class="icono mt-0.5 h-3 w-3 shrink-0 rounded-full bg-exito"></span><span><b>Historial completo.</b> Quién hizo qué y cuándo, visible para usted en el seguimiento.</span></li>
            </ul>
        </div>
    </div>
</section>

<section class="bg-white">
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 lg:grid-cols-2" data-revela>
        <div>
            <p class="font-mono text-sm font-semibold text-acento">App móvil para clientes</p>
            <h2 class="mt-2 font-display text-3xl font-semibold text-marca">Su reparación en el bolsillo</h2>
            <p class="mt-4 text-lg text-plomo-600">Inicie sesión en la app y vea el avance de sus equipos. La app es solo para clientes; el taller trabaja desde la web.</p>
            <div class="mt-6 grid gap-3 sm:grid-cols-3">
                <div class="tarjeta rounded-lg border border-borde border-t-4 border-t-acento bg-plomo-50 p-4"><p class="font-semibold text-marca">Inicio de sesión</p><p class="text-sm text-plomo-600">Sus datos protegidos.</p></div>
                <div class="tarjeta rounded-lg border border-borde border-t-4 border-t-exito bg-plomo-50 p-4"><p class="font-semibold text-marca">Avance en vivo</p><p class="text-sm text-plomo-600">Estado y pasos.</p></div>
                <div class="tarjeta rounded-lg border border-borde border-t-4 border-t-alerta bg-plomo-50 p-4"><p class="font-semibold text-marca">Historial</p><p class="text-sm text-plomo-600">Todo en un lugar.</p></div>
            </div>
        </div>
        <div class="relative mx-auto flex h-96 w-full max-w-md items-center justify-center" aria-hidden="true">
            <div class="anillo left-1/2 top-1/2 -ml-36 -mt-36 h-72 w-72 border-marca/40"></div>
            <div class="flota relative -mr-6 w-44 -rotate-6 rounded-[1.75rem] border-4 border-plomo-800 bg-marca-oscuro p-4 shadow-2xl" style="animation-delay:-1s">
                <div class="mx-auto mb-5 h-1.5 w-10 rounded-full bg-plomo-600"></div>
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-plomo-900 font-mono font-semibold text-white">M</div>
                <p class="mt-3 text-center text-xs font-semibold text-white">Iniciar sesión</p>
                <div class="mt-3 h-7 rounded bg-white/90"></div><div class="mt-2 h-7 rounded bg-white/90"></div><div class="mt-3 h-8 rounded bg-cielo"></div>
            </div>
            <div class="flota relative z-10 w-48 rotate-3 rounded-[1.75rem] border-4 border-plomo-800 bg-white p-4 shadow-2xl">
                <div class="mx-auto mb-4 h-1.5 w-10 rounded-full bg-plomo-300"></div>
                <p class="text-xs font-semibold text-plomo-600">Mis equipos</p>
                <div class="mt-2 rounded-lg border border-borde p-3"><p class="font-mono text-xs text-plomo-600">OS-0042</p><p class="text-sm font-semibold text-marca">Smart TV 50"</p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-plomo-200"><div class="h-2 w-3/5 rounded-full bg-gradient-to-r from-marca to-cielo"></div></div><p class="mt-1 text-xs font-semibold text-acento">En reparación</p></div>
                <div class="mt-2 rounded-lg border border-borde p-3"><p class="font-mono text-xs text-plomo-600">OS-0040</p><p class="text-sm font-semibold text-marca">Sony 55"</p>
                    <div class="mt-2 h-2 rounded-full bg-exito"></div><p class="mt-1 text-xs font-semibold text-exito">Listo para retirar</p></div>
            </div>
        </div>
    </div>
</section>

        <section class="bg-plomo-100">
            <div class="mx-auto max-w-6xl px-4 py-16">
                <h2 class="max-w-xl font-display text-3xl font-semibold text-marca">Lo que le garantizamos al dejar su televisor</h2>
                <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Cotización antes de reparar', 'No tocamos su equipo sin que usted apruebe el precio.', 'border-t-acento'],
                        ['Cada paso queda registrado', 'El historial muestra qué se hizo, cuándo y quién lo hizo.', 'border-t-cielo'],
                        ['Garantía por escrito', 'Las condiciones van en el comprobante que usted recibe.', 'border-t-exito'],
                        ['Repuestos con trazabilidad', 'Sabemos de qué proveedor viene cada repuesto que se instala.', 'border-t-plomo-600'],
                    ] as $c)
                        <li class="tarjeta rounded-lg border border-borde border-t-4 {{ $c[2] }} bg-white p-5">
                            <h3 class="font-semibold text-marca">{{ $c[0] }}</h3>
                            <p class="mt-1 text-plomo-600">{{ $c[1] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

<section class="bg-white"><div class="mx-auto max-w-3xl px-4 py-16" data-revela><h2 class="font-display text-3xl font-semibold text-marca">Preguntas frecuentes</h2><div class="mt-8 space-y-3">
<details class="group rounded-lg border border-borde bg-plomo-50 transition hover:border-cielo hover:shadow-md open:bg-white"><summary class="flex min-h-[2.75rem] cursor-pointer list-none items-center justify-between gap-4 px-5 py-3 font-semibold text-marca"><span>¿Cómo consulto el estado de mi televisor?</span><svg class="h-5 w-5 shrink-0 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg></summary><p class="px-5 pb-4 text-plomo-600">Escriba el código de su comprobante en el cuadro de arriba o escanee el QR con su celular. No necesita instalar nada.</p></details>
<details class="group rounded-lg border border-borde bg-plomo-50 transition hover:border-cielo hover:shadow-md open:bg-white"><summary class="flex min-h-[2.75rem] cursor-pointer list-none items-center justify-between gap-4 px-5 py-3 font-semibold text-marca"><span>¿Puedo ver qué le hicieron a mi equipo?</span><svg class="h-5 w-5 shrink-0 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg></summary><p class="px-5 pb-4 text-plomo-600">Sí. El seguimiento muestra el historial de pasos con fecha y hora.</p></details>
<details class="group rounded-lg border border-borde bg-plomo-50 transition hover:border-cielo hover:shadow-md open:bg-white"><summary class="flex min-h-[2.75rem] cursor-pointer list-none items-center justify-between gap-4 px-5 py-3 font-semibold text-marca"><span>¿Qué incluye el comprobante de ingreso?</span><svg class="h-5 w-5 shrink-0 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg></summary><p class="px-5 pb-4 text-plomo-600">El código de consulta, el QR y el estado en que llegó su equipo. Al retirar, incluye las condiciones de garantía.</p></details>
<details class="group rounded-lg border border-borde bg-plomo-50 transition hover:border-cielo hover:shadow-md open:bg-white"><summary class="flex min-h-[2.75rem] cursor-pointer list-none items-center justify-between gap-4 px-5 py-3 font-semibold text-marca"><span>¿Debo aprobar la reparación?</span><svg class="h-5 w-5 shrink-0 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg></summary><p class="px-5 pb-4 text-plomo-600">Sí. Le enviamos la cotización y la reparación empieza solo si usted la aprueba.</p></details>
<details class="group rounded-lg border border-borde bg-plomo-50 transition hover:border-cielo hover:shadow-md open:bg-white"><summary class="flex min-h-[2.75rem] cursor-pointer list-none items-center justify-between gap-4 px-5 py-3 font-semibold text-marca"><span>¿Qué marcas reparan?</span><svg class="h-5 w-5 shrink-0 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg></summary><p class="px-5 pb-4 text-plomo-600">Televisores LED, LCD y Smart TV de las marcas más comunes. Si dudó, tráigalo y lo revisamos.</p></details>
</div></div></section>

        <section class="bg-marca-oscuro text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-12">
                <div>
                    <h2 class="font-display text-2xl font-semibold">¿Ya dejó su televisor con nosotros?</h2>
                    <p class="mt-1 text-plomo-300">Consulte el estado con su código o escanee el QR del comprobante.</p>
                </div>
                <a href="#codigo" class="btn-cielo brilla px-6">Ingresar mi código</a>
            </div>
        </section>
    </main>

    <footer class="bg-plomo-900 py-8 text-sm text-plomo-300">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4">
            <p>© {{ date('Y') }} MORANSOFT ELECTRONIC INNOVATIONS · Guayaquil, Ecuador</p>
            <a href="{{ route('login') }}" class="font-semibold text-white hover:underline">Acceso del taller</a>
        </div>
    </footer>
</body>
</html>
