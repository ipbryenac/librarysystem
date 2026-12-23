<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', "Keats' Library Collection")</title>
    <meta name="description" content="Keats' Library Collection — Library Management System">

    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">

    <!-- Fonts: serif for headings ("old library"), sans for the UI -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|playfair-display:500,600,700|dancing-script:500,600,700" rel="stylesheet" />

    <!-- Apply the saved day/night preference before paint (no flash).
         Default is always the parchment day theme; night mode is opt-in. -->

        @include('partials.appearance')

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-full bg-scholarly text-ink antialiased dark:bg-walnut-950 dark:text-parchment-100">
    {{-- x-data here gives the sidebar drawer and backdrop an Alpine scope:
         without it their :class / x-show bindings are never processed. --}}
    <div class="min-h-screen" x-data
        @keydown.escape.window="$store.ui.sidebarOpen = false"
        x-effect="document.body.style.overflow = $store.ui.sidebarOpen ? 'hidden' : ''">
        @include('admin.layouts.sidebar')

        <div class="admin-shell flex min-h-screen flex-col lg:pl-72">
            @include('admin.layouts.navbar')

            <main class="page-enter mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @include('partials.alerts')
                @yield('contents')
            </main>

            @include('admin.layouts.footer')
        </div>
    </div>

    @stack('scripts')

    <x-parchment-confirm />
</body>
</html>
