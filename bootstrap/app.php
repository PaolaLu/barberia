<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetBarbershopFromSlug;
use App\Http\Middleware\SetCurrentBarbershop;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetCurrentBarbershop::class,
        ]);

        $middleware->alias([
            'barbershop.slug' => SetBarbershopFromSlug::class,
            'role' => EnsureUserHasRole::class,
            'active' => EnsureAccountIsActive::class,
        ]);

        // Un usuario ya logueado que abre /login va a su panel.
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->isSuperadmin() ? route('admin.home') : route('panel.home'),
        );

        // La barbería actual tiene que estar fijada ANTES de resolver los modelos
        // de la URL; si no, un registro de otra barbería se encontraría igual.
        // Orden: primero el slug (sitio público), después el usuario (panel).
        $middleware->prependToPriorityList(SubstituteBindings::class, SetBarbershopFromSlug::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetCurrentBarbershop::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
