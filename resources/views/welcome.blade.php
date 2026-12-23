<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">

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
    <body class="relative flex min-h-screen flex-col text-parchment-100 antialiased"
        style="background-image: linear-gradient(rgba(27, 17, 11, 0.78), rgba(27, 17, 11, 0.9)), url('{{ asset('images/keats.jpg') }}'); background-size: cover; background-position: center; background-attachment: fixed;">
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            <!-- Data-driven 3D hero background (resources/js/3d/hero.js) -->
            <canvas id="three-hero" class="pointer-events-none fixed inset-0 h-full w-full" aria-hidden="true"></canvas>
            <div class="pointer-events-none fixed inset-0 z-[1] bg-gradient-to-b from-walnut-950/70 via-walnut-950/40 to-walnut-950/75"></div>
        @endif

        <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-5 sm:px-6 sm:py-6">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brass-500/20 ring-1 ring-brass-400/40 sm:h-10 sm:w-10">
                    <x-application-logo class="h-5 w-5 text-brass-300" />
                </span>
                <span class="whitespace-nowrap font-serif text-sm font-semibold tracking-tight text-parchment-50 sm:text-lg">
                    Keats' Library Collection
                </span>
            </a>

            @auth
                @php
                    $dashUrl = auth()->user()->isAdmin() ? route('dashboard') : route('student.dashboard');
                @endphp
                <nav class="hidden items-center gap-3 text-sm sm:flex">
                    <a href="{{ $dashUrl }}"
                        class="rounded-lg bg-brass-700 px-4 py-2 font-medium text-parchment-50 transition hover:bg-brass-800">
                        Go to Dashboard
                    </a>
                </nav>
            @endauth
        </header>

        <main class="page-enter relative z-10 mx-auto flex w-full max-w-6xl flex-1 items-center px-4 py-8 sm:px-6 sm:py-12">
            <div class="grid w-full grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-12">
                <section aria-labelledby="home-signin-title" class="order-1">
                    @auth
                        <div class="parchment-sheet relative mx-auto w-full max-w-md px-6 pb-12 pt-8 sm:px-8 lg:mx-0">
                            <h1 id="home-signin-title">Your reading room</h1>
                            <p>Signed in as {{ auth()->user()->name }}.</p>

                            <div class="mt-5">
                                <a href="{{ $dashUrl }}" class="btn btn-primary w-full sm:w-auto">Open Dashboard</a>
                            </div>
                        </div>
                    @else
                        <div class="parchment-sheet relative mx-auto w-full max-w-md px-6 pb-12 pt-8 sm:px-8 lg:mx-0">
                            <x-auth-session-status class="mb-4" :status="session('status')" />

                            <div class="mb-5">
                                <h1 id="home-signin-title">Sign in to the reading room</h1>
                                <p>Use your student account to borrow books and track your loans.</p>
                            </div>

                            <form method="POST" action="{{ route('login') }}">
                                @csrf

                                <div>
                                    <x-input-label for="email" :value="__('Email')" />
                                    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
                                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                                </div>

                                <div class="mt-4">
                                    <x-input-label for="password" :value="__('Password')" />
                                    <x-text-input id="password" class="block mt-1 w-full"
                                                    type="password"
                                                    name="password"
                                                    required autocomplete="current-password" />
                                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                                </div>

                                <div class="mt-4">
                                    <label for="remember_me" class="inline-flex items-center">
                                        <input id="remember_me" type="checkbox" class="rounded border-[#a8844f] text-[#71392b] shadow-sm focus:ring-[#b07a2e]" name="remember">
                                        <span class="ms-2 text-sm font-medium text-[#5f4630]">{{ __('Remember me') }}</span>
                                    </label>
                                </div>

                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                                    @if (Route::has('password.request'))
                                        <a class="font-script text-2xl font-semibold leading-none text-[#71552f] underline decoration-[#a8844f]/60 underline-offset-4 transition hover:text-[#4a3013]" href="{{ route('password.request') }}">
                                            {{ __('Forgot your password?') }}
                                        </a>
                                    @endif

                                    <x-primary-button class="whitespace-nowrap">
                                        {{ __('Log in') }}
                                    </x-primary-button>
                                </div>

                                <div class="mt-6 flex items-center justify-between gap-3 border-t border-[#c9a86a]/70 pt-4">
                                    <p class="text-sm text-[#71552f]">New student?</p>
                                    <a href="{{ route('register') }}" class="btn btn-secondary shrink-0">Register</a>
                                </div>
                            </form>
                        </div>
                    @endauth
                </section>

                <section class="order-2 text-left">
                    <h2 class="font-serif text-3xl font-semibold tracking-tight text-parchment-50 sm:text-4xl">
                        Open Shelves for Every Reader
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-parchment-200/85 sm:text-lg">
                        The reading room catalogue for Keats' Library Collection. Students sign in to request and track loans; librarians manage circulation and verify student IDs.
                    </p>

                    <div class="mt-8 grid grid-cols-3 gap-4 border-y border-white/10 py-4">
                        <div class="pr-3">
                            <p class="font-serif text-2xl font-semibold text-parchment-50 sm:text-3xl">{{ $stats['totalBooks'] }}</p>
                            <p class="mt-1 text-xs leading-snug text-parchment-200/75">books in the collection</p>
                        </div>
                        <div class="border-l border-white/10 px-3">
                            <p class="font-serif text-2xl font-semibold text-parchment-50 sm:text-3xl">{{ $stats['availableBooks'] }}</p>
                            <p class="mt-1 text-xs leading-snug text-parchment-200/75">copies available now</p>
                        </div>
                        <div class="border-l border-white/10 pl-3">
                            <p class="font-serif text-2xl font-semibold text-parchment-50 sm:text-3xl">{{ $stats['categories'] }}</p>
                            <p class="mt-1 text-xs leading-snug text-parchment-200/75">categories</p>
                        </div>
                    </div>

                    <ul class="mt-6 list-disc space-y-2 pl-5 text-sm leading-relaxed text-parchment-200/80 marker:text-brass-400">
                        <li>Search by title, author, or subject to find a copy on the shelf.</li>
                        <li>Sign in, request a borrow, and collect the book at the front desk.</li>
                        <li>Return it by the due date; overdue loans show any fine on your dashboard.</li>
                    </ul>

                    @auth
                        <div class="mt-8">
                            <a href="{{ route('catalog3d') }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-brass-400/40 bg-brass-500/15 px-5 py-2.5 text-sm font-semibold text-parchment-50 transition hover:bg-brass-500/25">
                                Explore the Collection in 3D
                            </a>
                        </div>
                    @endauth
                </section>
            </div>
        </main>

        <footer class="relative z-10 mx-auto w-full max-w-6xl border-t border-white/10 px-4 py-6 text-center text-xs text-parchment-200/70 sm:px-6">
            Keats' Library Collection &middot; Open to all readers
        </footer>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            <!-- Data for the 3D hero scene (resources/js/3d/hero.js) -->
            <script id="hero-stats" type="application/json">@json($stats)</script>
        @endif
    </body>
</html>
