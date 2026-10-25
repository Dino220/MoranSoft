<?php

use App\Http\Middleware\AutenticarCliente;
use App\Http\Middleware\AutenticarToken;
use App\Http\Middleware\CuentaActiva;
use App\Http\Middleware\EstablecerTallerActual;
use App\Http\Middleware\RequierePermiso;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', EstablecerTallerActual::class);
        $middleware->appendToGroup('web', CuentaActiva::class);
        $middleware->alias([
            'permiso' => RequierePermiso::class,
            'api.token' => AutenticarToken::class,
            'api.cliente' => AutenticarCliente::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
