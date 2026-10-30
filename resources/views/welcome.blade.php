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

        <section id="servicios" class="bg-white">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 lg:grid-cols-[1fr_1.4fr]">
                <div>
                    <h2 class="font-display text-3xl font-semibold text-marca">Qué reparamos</h2>
                    <p class="mt-3 max-w-sm text-plomo-600">Televisores LED, LCD y Smart TV de las marcas más comunes. Si no está seguro de la falla, tráigalo y la revisamos.</p>
                </div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach (['El televisor no enciende', 'Imagen con líneas o manchas', 'Pantalla oscura o sin retroiluminación', 'Sin sonido o con ruido', 'Fallas en la placa o la fuente de poder', 'Problemas de conexión y de Smart TV'] as $falla)
                        <li class="tarjeta flex items-start gap-3 rounded-lg border border-borde bg-plomo-50 p-4">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-marca text-white">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 011.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                            </span>
                            <span class="font-medium">{{ $falla }}</span>
                        </li>
                    @endforeach
                </ul>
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
