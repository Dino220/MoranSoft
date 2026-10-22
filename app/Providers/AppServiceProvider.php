<?php

namespace App\Providers;

use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Los permisos (por ejemplo "ordenes.crear") funcionan con @can y Gate::allows.
        Gate::before(fn ($usuario, string $habilidad) => str_contains($habilidad, '.')
            && $usuario instanceof Usuario
            && $usuario->tienePermiso($habilidad) ? true : null);
    }
}
