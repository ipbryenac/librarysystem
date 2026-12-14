<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', "Keats' Library Collection") }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|playfair-display:500,600,700|dancing-script:500,600,700" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/3d/hero.js'])
        @else
            <script src="https://cdn.tailwindcss.com"></script>
        @endif
    </head>
    <body class="relative flex min-h-screen flex-col justify-between text-parchment-100 antialiased"
        style="background-image: linear-gradient(rgba(27, 17, 11, 0.78), rgba(27, 17, 11, 0.9)), url('{{ asset('images/keats.jpg') }}'); background-size: cover; background-position: center; background-attachment: fixed;">
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            <!-- Data-driven 3D hero background (resources/js/3d/hero.js) -->
            <canvas id="three-hero" class="pointer-events-none fixed inset-0 h-full w-full" aria-hidden="true"></canvas>
            <div class="pointer-events-none fixed inset-0 z-[1] bg-gradient-to-b from-walnut-950/70 via-walnut-950/40 to-walnut-950/75"></div>
        @endif
        <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brass-500/20 ring-1 ring-brass-400/40">
                    <x-application-logo class="h-5 w-5 text-brass-300" />
                </span>
                <span class="font-serif text-lg font-semibold tracking-tight text-parchment-50">
                    Keats' Library Collection
                </span>
            </a>

            @if (Route::has('login'))
                <nav class="flex items-center gap-3 text-sm">
                    @auth
                        @php
                            $dashUrl = auth()->user()->isAdmin() ? route('dashboard') : route('student.dashboard');
                        @endphp
                        <a href="{{ $dashUrl }}"
                            class="rounded-lg bg-brass-600 px-4 py-2 font-medium text-parchment-50 transition hover:bg-brass-500">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="rounded-lg border border-parchment-200/25 px-4 py-2 text-parchment-100 transition hover:bg-white/10">
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="rounded-lg bg-brass-600 px-4 py-2 font-medium text-parchment-50 transition hover:bg-brass-500">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </header>

        <main class="page-enter relative z-10 mx-auto w-full max-w-5xl px-6 py-16 text-center">
            <span class="mb-5 inline-block rounded-full border border-brass-400/30 bg-brass-500/15 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-brass-200">
                Welcome to Keats' Library
            </span>
            <h1 class="mb-6 font-serif text-4xl font-semibold tracking-tight text-parchment-50 sm:text-5xl">
                Open Shelves for Every Reader
            </h1>
            <p class="mx-auto mb-10 max-w-2xl text-lg text-parchment-200/80">
                From first-time visitors to lifelong readers &mdash; and the librarians who keep the shelves in order &mdash; everyone belongs here. Browse the collection, discover your next read, and borrow with ease, all in one welcoming place.
            </p>

            <!-- Live collection stats (also the data source for the 3D hero) -->
            <div class="mb-10 flex flex-wrap items-center justify-center gap-3 text-xs sm:text-sm">
                <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-parchment-200 backdrop-blur-sm">
                    <b class="text-parchment-50">{{ $stats['totalBooks'] }}</b> books in the collection
                </span>
                <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-parchment-200 backdrop-blur-sm">
                    <b class="text-parchment-50">{{ $stats['availableBooks'] }}</b> copies available now
                </span>
                <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-parchment-200 backdrop-blur-sm">
                    <b class="text-parchment-50">{{ $stats['categories'] }}</b> categories
                </span>
            </div>

            <div class="mb-14 flex flex-wrap items-center justify-center gap-4">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('dashboard') : route('student.dashboard') }}"
                        class="rounded-lg bg-brass-600 px-6 py-3 font-semibold text-parchment-50 shadow-warm-lg transition hover:bg-brass-500">
                        Open Dashboard
                    </a>

                    <a href="{{ route('catalog3d') }}"
                        class="rounded-lg border border-brass-400/40 bg-brass-500/15 px-6 py-3 font-semibold text-parchment-50 transition hover:bg-brass-500/25">
                        Explore the Collection in 3D
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="rounded-lg bg-brass-600 px-6 py-3 font-semibold text-parchment-50 shadow-warm-lg transition hover:bg-brass-500">
                        Sign In to Portal
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                            class="rounded-lg border border-parchment-200/25 bg-white/10 px-6 py-3 font-semibold text-parchment-50 transition hover:bg-white/20">
                            Student Registration
                        </a>
                    @endif
                @endauth
            </div>

            <div class="grid grid-cols-1 gap-6 text-left sm:grid-cols-3">
                <div class="rounded-xl border border-white/15 bg-white/10 p-6 backdrop-blur-sm">
                    <h2 class="mb-1 font-serif text-base font-semibold text-parchment-50">Browse the Collection</h2>
                    <p class="text-sm text-parchment-200/75">Wander the shelves by subject, see what is available right now, and find your next read.</p>
                </div>
                <div class="rounded-xl border border-white/15 bg-white/10 p-6 backdrop-blur-sm">
                    <h2 class="mb-1 font-serif text-base font-semibold text-parchment-50">Borrowing &amp; Returns</h2>
                    <p class="text-sm text-parchment-200/75">Borrow a book in seconds, know exactly when it is due, and return it to the front desk on time. Overdue books are easy to spot.</p>
                </div>
                <div class="rounded-xl border border-white/15 bg-white/10 p-6 backdrop-blur-sm">
                    <h2 class="mb-1 font-serif text-base font-semibold text-parchment-50">For Our Readers</h2>
                    <p class="text-sm text-parchment-200/75">Everyone can browse what is on the shelves. Students can also sign in to borrow books and look back at their reading history.</p>
                </div>
            </div>
        </main>

        <footer class="relative z-10 mx-auto w-full max-w-6xl border-t border-white/10 px-6 py-6 text-center text-xs text-parchment-200/60">
            Keats' Library Collection &middot; Open to all readers
        </footer>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            <!-- Data for the 3D hero scene (resources/js/3d/hero.js) -->
            <script id="hero-stats" type="application/json">@json($stats)</script>
        @endif
    </body>
</html>
