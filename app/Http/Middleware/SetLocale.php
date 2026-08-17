<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sincroniza el idioma elegido en el frontend (cookie `locale`, escrita por
 * los switchers y el arranque de i18n) con el locale de Laravel, para que los
 * mensajes flash, asuntos de email y vistas Blade se traduzcan igual que la UI.
 */
class SetLocale
{
    /**
     * Idiomas soportados por la aplicación.
     */
    private const SUPPORTED = ['es', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale');

        if (is_string($locale) && in_array($locale, self::SUPPORTED, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
