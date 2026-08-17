<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // La cookie `locale` la escribe el frontend (document.cookie) en plaintext;
        // sin esta excepción EncryptCookies no puede descifrarla y la anula,
        // rompiendo la sincronización server-side del idioma.
        $middleware->encryptCookies(except: ['locale']);

        // SetLocale va GLOBAL (no en web) porque en errores 404 no hay ruta que
        // matchee y el grupo web nunca llega a ejecutarse — las páginas de error
        // quedarían en el locale por defecto. Solo lee la cookie, es inocuo.
        $middleware->append(\App\Http\Middleware\SetLocale::class);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
