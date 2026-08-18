<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- SEO Meta Tags -->
        <meta name="description" content="NUWESOFT Engineering - Digital Master Engineering. We build scalable software systems, automate operations, and deliver high-impact digital products.">
        <meta name="keywords" content="software engineering, web development, fullstack, cloud, devops, automation, Laravel, Vue.js, NUWESOFT">
        <meta property="og:title" content="NUWESOFT Engineering">
        <meta property="og:description" content="Digital Master Engineering. We build scalable software systems and high-impact digital products.">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="NUWESOFT Engineering">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="NUWESOFT Engineering">
        <meta name="twitter:description" content="Digital Master Engineering. Scalable systems, sharp execution.">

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
