<x-guest-layout>
    <h1 class="font-display text-3xl font-semibold text-marca">Iniciar sesión</h1>
    <p class="mt-2 text-sm text-tinta-suave">Ingrese con la cuenta que le entregó su taller.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="Contraseña" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-tinta-suave">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-borde text-acento focus:ring-acento">
                Mantener la sesión abierta
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm font-semibold text-acento-oscuro underline-offset-4 hover:underline" href="{{ route('password.request') }}">¿Olvidó su contraseña?</a>
            @endif
        </div>

        <x-primary-button class="w-full">Entrar</x-primary-button>
    </form>
</x-guest-layout>
