<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <script>
        (function() {
            try {
                const storedTheme = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (storedTheme === 'dark' || (!storedTheme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();
    </script>

    @php
        $siteTitle = setting('site_name', 'GigaMac') . setting('site_name_highlight', '.site');
        $seoTitle = View::hasSection('title') ? trim(View::getSection('title')) : setting('seo_meta_title', $siteTitle . ' - Essential Apps for macOS');
        $seoDescription = View::hasSection('description') ? trim(View::getSection('description')) : setting('seo_meta_description', 'Discover verified applications, utilities and software for macOS.');
        $seoImage = View::hasSection('og_image') 
            ? trim(View::getSection('og_image')) 
            : (setting('seo_og_image') ? asset(setting('seo_og_image')) : asset('images/og-share.jpg'));
        $seoType = View::hasSection('og_type') ? trim(View::getSection('og_type')) : 'website';
        $canonicalUrl = View::hasSection('canonical') ? trim(View::getSection('canonical')) : url()->current();
    @endphp

    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="keywords" content="{{ setting('seo_keywords', 'mac apps, macos, apple silicon, software mac, dmg macos, gigamac, gigamac.site') }}">
    <meta name="author" content="{{ $siteTitle }}">
    <meta name="robots" content="@yield('robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">
    <meta name="googlebot" content="@yield('googlebot', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">

    <link rel="canonical" href="{{ $canonicalUrl }}">

    <!-- Open Graph / Facebook / WhatsApp / Telegram / Discord -->
    <meta property="og:site_name" content="{{ $siteTitle }}">
    <meta property="og:type" content="{{ $seoType }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:secure_url" content="{{ $seoImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $seoTitle }}">
    <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">

    <!-- Twitter / X Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    <meta name="twitter:image:alt" content="{{ $seoTitle }}">
    @if(setting('twitter_url'))
    <meta name="twitter:site" content="{{ '@' . ltrim(parse_url(setting('twitter_url'), PHP_URL_PATH) ?? '', '/') }}">
    @endif

    <!-- Schema.org JSON-LD Structured Data -->
    @yield('schema')

    @if(setting('favicon_image'))
    <link rel="icon" href="{{ setting('favicon_image') }}">
    <link rel="shortcut icon" href="{{ setting('favicon_image') }}">
    <link rel="apple-touch-icon" href="{{ setting('favicon_image') }}">
    @else
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')

    <!-- Custom Code & Analytics (Head) -->
    @if(!empty(setting('custom_head_code')))
        {!! setting('custom_head_code') !!}
    @endif
</head>
<body class="min-h-screen flex flex-col bg-background text-text antialiased selection:bg-primary/30 relative overflow-x-hidden">
    <!-- Ambient Background Gradients: Azul Marino Medianoche + Azul Pastel + Amarillo Pastel -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden -z-10" aria-hidden="true">
        <!-- Base Vertical Azul Marino / Medianoche Profundo (degradado idéntico a la captura) -->
        <div class="absolute inset-0 bg-gradient-to-b from-[#0b1b36] via-[#081326] via-45% to-[#04060a] opacity-90 dark:opacity-100"></div>
        <!-- Soft Pastel Blue Glow (Azul Pastel Suave en la izquierda) -->
        <div class="absolute -top-[120px] left-[8%] w-[650px] h-[580px] rounded-full bg-[#38bdf8]/22 dark:bg-[#60a5fa]/24 blur-[130px] transform-gpu"></div>
        <!-- Soft Pastel Yellow Glow (Amarillo Pastel Suave en la derecha) -->
        <div class="absolute -top-[100px] right-[8%] w-[580px] h-[520px] rounded-full bg-[#fde047]/18 dark:bg-[#fef08a]/16 blur-[140px] transform-gpu"></div>
    </div>

    <!-- Custom Code & Analytics (Body Start) -->
    @if(!empty(setting('custom_body_code')))
        {!! setting('custom_body_code') !!}
    @endif

    <x-topbar />
    <x-navbar />

    <main class="flex-1">
        @if(session('success'))
            <div class="container-app pt-6">
                <div class="p-4 rounded-xl bg-success/15 border border-success/30 text-success text-sm flex items-center justify-between shadow-lg">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="container-app pt-6">
                <div class="p-4 rounded-xl bg-danger/15 border border-danger/30 text-danger text-sm flex items-center justify-between shadow-lg">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    <x-footer />

    <x-telegram-floating-button />

    @livewireScripts
    @stack('scripts')

    <!-- Custom Code & Analytics (Footer / End of Body) -->
    @if(!empty(setting('custom_footer_code')))
        {!! setting('custom_footer_code') !!}
    @endif
</body>
</html>
