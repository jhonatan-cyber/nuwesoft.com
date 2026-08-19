<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- SEO -->
        <meta name="description" content="NUWESOFT Engineering - Ingenieria de software de nueva generacion. Desarrollo fullstack, cloud, automatizacion y frontend premium.">
        <meta property="og:title" content="NUWESOFT Engineering">
        <meta property="og:description" content="Ingenieria de software de nueva generacion. Desarrollo fullstack, cloud, automatizacion y frontend premium.">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="es_CL">
        <meta property="og:site_name" content="NUWESOFT Engineering">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="NUWESOFT Engineering">
        <meta name="twitter:description" content="Ingenieria de software de nueva generacion.">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="canonical" href="{{ url()->current() }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&family=Outfit:wght@100..900&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
