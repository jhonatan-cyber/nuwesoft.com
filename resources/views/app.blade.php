@php
    $siteSettings = \App\Models\Setting::getAll();
    $siteName = $siteSettings['site_name'] ?? 'NUWESOFT';
    $logoUrl = $siteSettings['logo_url'] ?? null;
    $tagline = $siteSettings['tagline'] ?? '';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">

        <title inertia>{{ $siteName }}</title>

        <!-- Favicon -->
        @if($logoUrl)
        <link rel="icon" type="image/svg+xml" href="{{ $logoUrl }}">
        @endif
        <link rel="alternate icon" href="/favicon.ico">

        <!-- Open Graph / Social -->
        <meta property="og:site_name" content="{{ $siteName }}" />
        <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}" />
        @if($logoUrl)
        <meta property="og:image" content="{{ $logoUrl }}" />
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="630" />
        @endif
        <meta name="description" content="{{ $tagline }}" />
        <meta name="twitter:card" content="summary_large_image" />

        <!-- Canonical URL -->
        <link rel="canonical" href="{{ url()->current() }}">

        <!-- RSS Feeds -->
        <link rel="alternate" type="application/rss+xml" title="{{ $siteName }} — Portafolio" href="{{ url('/rss.xml') }}" />
        <link rel="alternate" type="application/rss+xml" title="{{ $siteName }} — Blog" href="{{ url('/rss/blog.xml') }}" />

<script type="application/ld+json" nonce="{{ $cspNonce }}">
{!! json_encode(\App\Helpers\SchemaHelper::organization($siteSettings), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>

<script type="application/ld+json" nonce="{{ $cspNonce }}">
{!! json_encode(\App\Helpers\SchemaHelper::website($siteSettings), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>

<script type="application/ld+json" nonce="{{ $cspNonce }}">
{!! json_encode(\App\Helpers\SchemaHelper::breadcrumb([
    ['name' => 'Home', 'url' => url('/')],
    ['name' => $siteName, 'url' => url()->current()]
]), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>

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

        <!-- Favicons -->
        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#0a0a0f">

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

        <!-- Prevent flash of wrong theme: apply class before first paint -->
        <script nonce="{{ $cspNonce }}">
            (function() {
                var theme = localStorage.getItem('theme');
                var isDark = theme === 'dark' ||
                    (theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) document.documentElement.classList.add('dark');
            })();
        </script>

        <!-- Scripts (deploy_ts busts Cloudflare cache after deploys) -->
        {!! app(\Tighten\Ziggy\BladeRouteGenerator::class)->generate(null, $cspNonce) !!}
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        <script nonce="{{ $cspNonce }}">window.__deploy_ts='{{ cache('deploy_ts', now()->timestamp) }}';</script>
        @inertiaHead
    </head>
    <body class="font-sans antialiased" role="document">
        <!-- Skip to content link (PublicSiteHeader.vue renders the primary one) -->
        <a href="#main-content" 
           class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-[100] focus:px-6 focus:py-3 focus:bg-white focus:text-black focus:border-4 focus:border-black focus:font-black focus:text-sm focus:uppercase focus:tracking-wider focus:shadow-brutalist focus:outline-none">
            Saltar al contenido
        </a>
        @inertia
    </body>
</html>
