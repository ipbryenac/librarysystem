<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', "Keats' Library Collection") }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|playfair-display:500,600,700|dancing-script:500,600,700" rel="stylesheet" />

        @include('partials.appearance')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/3d/auth-bg.js'])
    </head>
    <body class="font-sans text-ink antialiased">
        <!-- Walnut desk backdrop, then the floating writing scene above it,
             then the form content above both (z-10). Decorative only:
             without WebGL the desk gradient remains. -->
        <div class="fixed inset-0"
            style="background: radial-gradient(ellipse at 50% 32%, #4a3421 0%, #2b1d12 55%, #17100b 100%);"></div>
        <canvas id="auth-bg-canvas" class="pointer-events-none fixed inset-0 h-full w-full" aria-hidden="true"></canvas>

        <div class="relative z-10 flex min-h-screen flex-col items-center px-4 py-10 sm:justify-center">
            <a href="{{ url('/') }}"
                class="absolute left-4 top-4 inline-flex items-center gap-2 rounded-full border border-brass-400/40 bg-white/5 px-4 py-1.5 font-script text-xl font-bold leading-none text-parchment-100 backdrop-blur transition hover:bg-white/10 hover:text-white sm:left-8 sm:top-8">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back
            </a>

            <div class="flex flex-col items-center">
                <a href="/" class="flex items-center gap-3 text-parchment-100">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-brass-500/20 ring-1 ring-brass-400/40">
                        <x-application-logo class="h-6 w-6 text-brass-300" />
                    </span>
                    <span class="font-script text-4xl font-bold leading-none">Keats' Library Collection</span>
                </a>
            </div>

            <div class="parchment-sheet page-enter relative mt-8 w-full px-7 pb-12 pt-8 sm:max-w-md">
                {{ $slot }}

                {{-- Wax seal --}}
                <span aria-hidden="true"
                    class="absolute -bottom-5 right-2 flex h-14 w-14 rotate-12 items-center justify-center rounded-full bg-[#8a2f2b] font-script text-3xl font-bold text-[#f3dfc2] shadow-lg ring-2 ring-[#71261f]/60 sm:-right-4">
                    K
                </span>
            </div>

            <p class="mt-10 font-script text-2xl leading-none text-parchment-200/80">
                &ldquo;A thing of beauty is a joy for ever.&rdquo; &mdash; John Keats
            </p>
        </div>
    </body>
</html>
