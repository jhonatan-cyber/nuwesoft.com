<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a0a0f">

    <title>@yield('title') - NUWESOFT</title>

    <!-- Favicons -->
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&family=Outfit:wght@100..900&display=swap" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css'])

    <script>
        // Tema: replica la lógica del ThemeSwitcher (localStorage 'theme').
        (function () {
            var t = localStorage.getItem('theme');
            var dark = t === 'dark' || ((t === 'system' || !t) && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (dark) document.documentElement.classList.add('dark');
        })();
    </script>
</head>
<body class="min-h-screen overflow-x-hidden bg-white font-sans text-black antialiased selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
    <!-- Rejilla brutalista de fondo -->
    <div aria-hidden="true" class="fixed inset-0 z-0 pointer-events-none opacity-[0.05] bg-[linear-gradient(to_right,#808080_1px,transparent_1px),linear-gradient(to_bottom,#808080_1px,transparent_1px)] bg-[size:40px_40px]"></div>

    <!-- Marquee superior -->
    <div class="relative z-10 overflow-hidden border-b-8 border-brutalist-pink bg-black py-5">
        <div class="flex w-max animate-[error-marquee_20s_linear_infinite] whitespace-nowrap">
            @for ($i = 0; $i < 2; $i++)
                <div class="flex items-center space-x-10 px-5">
                    @for ($j = 0; $j < 6; $j++)
                        <span class="text-3xl font-display font-black italic text-white">{{ __('errors.marquee') }}</span>
                        <span class="h-4 w-4 bg-brutalist-yellow"></span>
                    @endfor
                </div>
            @endfor
        </div>
    </div>

    <main class="relative z-10 flex min-h-[72vh] items-center justify-center px-6 py-24">
        <div class="w-full max-w-4xl text-center">
            <!-- Código gigante -->
            <div class="relative inline-block">
                <span class="block text-[clamp(7rem,22vw,15rem)] font-display font-black italic leading-none tracking-tighter text-black dark:text-white">
                    @yield('code')
                </span>
                <span aria-hidden="true" class="absolute -bottom-6 -right-6 -z-10 block h-full w-full bg-brutalist-pink"></span>
                <span aria-hidden="true" class="absolute -top-6 -left-6 -z-10 block h-full w-full border-8 border-brutalist-yellow"></span>
            </div>

            <span class="mt-14 inline-block -rotate-1 border-4 border-black bg-brutalist-yellow px-6 py-3 text-xl font-black uppercase tracking-wider text-black shadow-brutalist dark:border-white">
                @yield('title')
            </span>

            <p class="mx-auto mt-12 max-w-2xl border-l-8 border-black pl-6 text-left text-2xl font-black uppercase italic leading-tight dark:border-white">
                @yield('message')
            </p>

            <div class="mt-16 flex flex-wrap items-center justify-center gap-6">
                <a href="{{ url('/') }}" class="border-4 border-black bg-black px-10 py-5 text-xl font-black uppercase tracking-wider text-white shadow-brutalist transition-all hover:translate-x-[4px] hover:translate-y-[4px] hover:bg-brutalist-blue hover:shadow-brutalist-hover dark:border-white dark:bg-white dark:text-black dark:hover:bg-brutalist-blue dark:hover:text-white">
                    {{ __('errors.home') }}
                </a>
                <a href="{{ url('/contacto') }}" class="border-4 border-black bg-brutalist-pink px-10 py-5 text-xl font-black uppercase tracking-wider text-white shadow-brutalist transition-all hover:translate-x-[4px] hover:translate-y-[4px] hover:shadow-brutalist-hover dark:border-white">
                    {{ __('errors.contact') }}
                </a>
            </div>
        </div>
    </main>

    <footer class="relative z-10 border-t-8 border-brutalist-yellow bg-black py-10 text-center">
        <p class="text-xs font-black uppercase tracking-[0.28em] text-white/60">
            &copy; 2026 NUWESOFT ENGINEERING &bull; {{ __('errors.marquee') }}
        </p>
    </footer>

    <style>
        @keyframes error-marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        .font-display { font-family: 'Space Grotesk', sans-serif; }
    </style>
</body>
</html>
