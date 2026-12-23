<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>3D Library — {{ config('app.name', "Keats' Library Collection") }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|playfair-display:500,600,700|dancing-script:500,600,700" rel="stylesheet" />

    <!-- Styles / Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/3d/catalog.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="h-screen overflow-hidden bg-walnut-950 text-parchment-100 antialiased">

    {{-- WebGL scene target (resources/js/3d/catalog.js) --}}
    <canvas id="catalog-canvas" class="fixed inset-0 h-full w-full touch-none" tabindex="-1" aria-label="Interactive 3D library catalog"></canvas>

    {{-- Top HUD bar --}}
    <header class="fixed inset-x-0 top-0 z-30 flex items-center gap-2 border-b border-white/10 bg-walnut-950/80 px-4 py-3 backdrop-blur sm:gap-4 sm:px-6">
        <a href="{{ auth()->user()->isAdmin() ? route('dashboard') : route('student.dashboard') }}"
            class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-3 py-1.5 text-sm font-medium text-parchment-200 transition hover:bg-white/10">
            &larr; Back
        </a>
        <div class="min-w-0">
            <h1 class="truncate font-serif text-sm font-semibold tracking-tight sm:text-base">
                <span class="sm:hidden">3D Catalog</span>
                <span class="hidden sm:inline">3D Library Catalog</span>
            </h1>
            <p class="hidden text-xs text-parchment-200/60 sm:block">Browse the collection in three dimensions</p>
        </div>
        <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
            @if (auth()->user()->isAdmin())
                <a href="{{ route('book.create', ['return_to' => 'catalog3d']) }}"
                    aria-label="Add a book" title="Add a book"
                    class="inline-flex items-center gap-1.5 rounded-md bg-brass-600 px-2.5 py-1.5 text-xs font-medium text-parchment-50 transition hover:bg-brass-500">
                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    <span class="hidden sm:inline">Add Book</span>
                </a>
                <a href="{{ route('category.create', ['return_to' => 'catalog3d']) }}"
                    aria-label="Add a category" title="Add a category"
                    class="inline-flex items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-2.5 py-1.5 text-xs font-medium text-parchment-200 transition hover:bg-white/10">
                    <x-icon name="tag" class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Add Category</span>
                </a>
                <a id="flip-view"
                    data-flip-target="{{ route('book.index') }}"
                    aria-label="Flip to the book list" title="Flip to the book list"
                    href="{{ route('book.index', array_filter(['search' => request('q')])) }}"
                    class="inline-flex items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-2.5 py-1.5 text-xs font-medium text-parchment-200 transition hover:bg-white/10">
                    <x-icon name="flip" class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Flip to list</span>
                </a>
            @else
                <a id="flip-view"
                    data-flip-target="{{ route('student.dashboard') }}"
                    aria-label="Flip to the card catalogue" title="Flip to the card catalogue"
                    href="{{ route('student.dashboard', array_filter(['search' => request('q')])) }}"
                    class="inline-flex items-center gap-1.5 rounded-md border border-white/15 bg-white/5 px-2.5 py-1.5 text-xs font-medium text-parchment-200 transition hover:bg-white/10">
                    <x-icon name="flip" class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Flip to cards</span>
                </a>
            @endif
            <a href="{{ route('settings.edit') }}" aria-label="Appearance settings"
                class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-white/15 bg-white/5 text-parchment-200 transition hover:bg-white/10">
                <x-icon name="settings" class="h-4 w-4" />
            </a>
            <button id="catalog-index-toggle" type="button"
                aria-controls="catalog-index" aria-expanded="false"
                class="inline-flex h-8 items-center rounded-md border border-white/15 bg-white/5 px-2.5 text-xs font-medium text-parchment-200 transition hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-300 focus-visible:ring-offset-2 focus-visible:ring-offset-walnut-950">
                Book index
            </button>
            <div id="result-count" class="hidden text-xs text-parchment-200/60 sm:block"></div>
        </div>
    </header>

    {{-- Saved-with-flash confirmation (e.g. a book added straight from here) --}}
    @if (session('success'))
        <div id="catalog-flash"
            class="fixed left-1/2 top-20 z-40 flex max-w-[92vw] -translate-x-1/2 items-start gap-2 rounded-md border border-brass-400/50 bg-[#f6ead0] px-4 py-2.5 text-sm text-[#4a3013] shadow-warm">
            <span class="mt-0.5 text-[#5d7a52]"><x-icon name="check" class="h-4 w-4" /></span>
            <span>{{ session('success') }}</span>
            <button type="button" class="ml-2 text-lg leading-none text-[#8a6a3e] transition hover:text-[#4a3013]"
                onclick="document.getElementById('catalog-flash')?.remove()" aria-label="Dismiss">&times;</button>
        </div>
        <script>
            setTimeout(() => document.getElementById('catalog-flash')?.remove(), 7000);
        </script>
    @endif

    {{-- Search / filter --}}
    <div id="catalog-search-wrap" class="fixed left-1/2 top-16 z-20 w-[min(520px,92vw)] -translate-x-1/2">
        <label for="catalog-search" class="sr-only">Search the catalog</label>
        <input id="catalog-search" type="search" placeholder="Search title, author, ISBN or category&hellip;"
            autocomplete="off" spellcheck="false" enterkeyhint="search" value="{{ request('q') }}"
            class="w-full rounded-full border border-white/15 bg-walnut-900/80 px-4 py-2 text-sm text-parchment-100 placeholder-walnut-300 backdrop-blur transition focus:outline-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-300 focus-visible:ring-offset-2 focus-visible:ring-offset-walnut-950">
    </div>

    {{-- Hover tooltip --}}
    <div id="book-tooltip" class="pointer-events-none fixed z-40 hidden w-60 rounded-lg border border-white/10 bg-walnut-900/95 px-3 py-2 shadow-warm-lg"></div>

    {{-- Detail side panel --}}
    <aside id="detail-panel" aria-labelledby="detail-title" class="fixed right-0 top-0 z-50 h-full w-80 max-w-full translate-x-full overflow-y-auto border-l border-white/10 bg-walnut-900/95 p-6 backdrop-blur transition-transform duration-300 ease-out">
        <div class="mb-4 flex items-start justify-between gap-3">
            <span id="detail-badge" class="rounded-full px-2.5 py-1 text-xs font-semibold"></span>
            <button id="detail-close" type="button" aria-label="Close details" autofocus
                class="inline-flex h-11 w-11 items-center justify-center rounded-md text-xl leading-none text-parchment-200/60 transition hover:text-parchment-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-300 focus-visible:ring-offset-2 focus-visible:ring-offset-walnut-900">&times;</button>
        </div>
        <h2 id="detail-title" class="mb-1 font-serif text-lg font-semibold tracking-tight text-parchment-50"></h2>
        <p id="detail-author" class="text-sm text-parchment-200/70"></p>
        <div class="mt-5 space-y-3 text-sm">
            <div>
                <div class="mb-0.5 text-xs uppercase tracking-wider text-parchment-200/50">ISBN</div>
                <p id="detail-isbn" class="text-parchment-100"></p>
            </div>
            <div>
                <div class="mb-0.5 text-xs uppercase tracking-wider text-parchment-200/50">Category</div>
                <p id="detail-category" class="text-parchment-100"></p>
            </div>
            <div>
                <div class="mb-0.5 text-xs uppercase tracking-wider text-parchment-200/50">Copies</div>
                <p id="detail-copies" class="text-parchment-100"></p>
            </div>
            <p id="detail-note" class="text-xs text-parchment-200/60"></p>
        </div>
        <div class="mt-8 space-y-2">
            @if (auth()->user()->isAdmin())
                <a href="{{ route('transaction.index') }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-brass-600 px-4 py-2 text-sm font-medium text-parchment-50 transition hover:bg-brass-500">
                    View transactions
                </a>
            @else
                <button type="button" id="detail-borrow"
                    data-borrow-trigger
                    data-book-id=""
                    data-book-title=""
                    class="hidden inline-flex w-full items-center justify-center gap-2 rounded-md bg-brass-600 px-4 py-2 text-sm font-medium text-parchment-50 transition hover:bg-brass-500">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
                    </svg>
                    Request to Borrow
                </button>
                <a id="detail-slip" href="#"
                    class="hidden inline-flex w-full items-center justify-center gap-2 rounded-md bg-brass-600 px-4 py-2 text-sm font-medium text-parchment-50 transition hover:bg-brass-500">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
                    </svg>
                    View your claim slip
                </a>
            @endif

            <a id="detail-read" href="#"
                class="hidden inline-flex w-full items-center justify-center gap-2 rounded-md border border-brass-500/40 bg-brass-500/10 px-4 py-2 text-sm font-medium text-brass-300 transition hover:bg-brass-500/20">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 7v14" />
                    <path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z" />
                </svg>
                Read online
            </a>

            @if (! auth()->user()->isAdmin())
                <a href="{{ route('student.dashboard') }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-white/15 bg-white/5 px-4 py-2 text-sm font-medium text-parchment-200 transition hover:bg-white/10">
                    My borrow history
                </a>
            @endif
        </div>
    </aside>

    {{-- Parchment borrow dialog (students) --}}
    <x-borrow-dialog />

    {{-- Control hints --}}
    <div id="catalog-hints" class="pointer-events-none fixed left-1/2 z-20 -translate-x-1/2"
        style="bottom: calc(1rem + env(safe-area-inset-bottom));">
        <div class="rounded-full border border-white/10 bg-walnut-950/70 px-4 py-2 text-center text-xs text-parchment-200/70 backdrop-blur">
            <span class="hidden sm:inline">Drag to orbit. Scroll to zoom. Click a book for details.</span>
            <span class="sm:hidden">Swipe along the shelves. Tap a book for details.</span>
        </div>
    </div>

    {{-- Mobile shelf sliders (one-finger swipe is also enabled in the scene) --}}
    <div id="shelf-controls" class="pointer-events-none fixed inset-x-0 z-20 flex items-center justify-between px-4 sm:hidden"
        style="bottom: calc(4rem + env(safe-area-inset-bottom));">
        <button type="button" id="shelf-prev" aria-label="Shelves to the left"
            class="pointer-events-auto flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-walnut-900/80 text-xl text-parchment-200 backdrop-blur transition active:bg-white/15">
            &lsaquo;
        </button>
        <button type="button" id="shelf-next" aria-label="Shelves to the right"
            class="pointer-events-auto flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-walnut-900/80 text-xl text-parchment-200 backdrop-blur transition active:bg-white/15">
            &rsaquo;
        </button>
    </div>

    {{-- Progressive-enhancement fallback: a plain, always-readable list of the
         collection. Visible while three.js boots; kept if WebGL is unavailable. --}}
    <section id="catalog-index" class="fixed inset-0 z-[45] hidden overflow-y-auto bg-walnut-950/98 px-4 pb-24 pt-24 sm:px-6"
        role="region" aria-labelledby="catalog-index-title">
        <div class="mx-auto max-w-5xl">
            <div class="mb-5 flex items-center justify-between gap-3">
                <h2 id="catalog-index-title" class="font-serif text-xl font-semibold text-parchment-50">Book index</h2>
                <button id="catalog-index-close" type="button" aria-label="Close book index"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-white/15 text-xl text-parchment-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-300 focus-visible:ring-offset-2 focus-visible:ring-offset-walnut-950">&times;</button>
            </div>
            <label for="catalog-index-search" class="text-sm font-medium text-parchment-200">Search this index</label>
            <input id="catalog-index-search" type="search" enterkeyhint="search" spellcheck="false"
                value="{{ request('q') }}" placeholder="Title, author, ISBN or category"
                class="mt-2 w-full rounded-lg border border-white/15 bg-walnut-900 px-3 py-2 text-sm text-parchment-100 placeholder-walnut-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-300">
            <div class="mt-4 overflow-x-auto rounded-lg border border-white/10">
                <table class="min-w-full divide-y divide-white/10 text-sm">
                    <caption class="sr-only">Accessible book index for the 3D catalog</caption>
                    <thead class="bg-white/5 text-left text-xs text-parchment-200/70">
                        <tr>
                            <th scope="col" class="px-4 py-3">Title</th>
                            <th scope="col" class="px-4 py-3">Author</th>
                            <th scope="col" class="px-4 py-3">Category</th>
                            <th scope="col" class="px-4 py-3">Availability</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 bg-walnut-900/40">
                        @foreach ($books as $book)
                            <tr data-index-row data-index-text="{{ strtolower($book['title'].' '.$book['author'].' '.($book['isbn'] ?: '').' '.$book['category']) }}">
                                <td class="px-4 py-3 font-medium text-parchment-100">
                                    {{ $book['title'] }}
                                    @if ($book['readUrl'])
                                        <a href="{{ $book['readUrl'] }}" class="ml-2 text-xs text-brass-300 underline underline-offset-2">Read online</a>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-parchment-200/70">{{ $book['author'] }}</td>
                                <td class="px-4 py-3 text-parchment-200/70">{{ $book['category'] }}</td>
                                <td class="px-4 py-3 text-parchment-200/70">
                                    {{ ($book['availableForReservation'] ?? $book['availableCopies']) }} of {{ $book['copies'] }} available
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <main id="fallback-list" class="relative z-10 h-full overflow-y-auto transition-opacity duration-500">
        <div class="mx-auto max-w-5xl px-4 pb-24 pt-32 sm:px-6">
            <h1 class="mb-2 font-serif text-2xl font-semibold tracking-tight text-parchment-50">3D Library Catalog</h1>
            <p class="mb-6 text-sm text-parchment-200/60">
                Loading the interactive 3D collection&hellip; This list remains available if your
                browser cannot display WebGL.
            </p>

            {{-- Shown when the 3D scene cannot start (no WebGL / boot error).
                 Kept in the normal flow so it never covers the heading or list. --}}
            <div id="webgl-note"
                class="mb-6 hidden rounded-lg border border-amber-400/30 bg-amber-500/10 px-4 py-3 text-sm leading-relaxed text-amber-100"></div>

            <div class="overflow-x-auto rounded-lg border border-white/10" tabindex="0" role="region" aria-label="Fallback catalog table">
                <table class="min-w-full divide-y divide-white/10 text-sm">
                    <caption class="sr-only">Library catalog fallback table</caption>
                    <thead class="bg-white/5 text-left text-xs tracking-wide text-parchment-200/70">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Author</th>
                            <th class="px-4 py-3">ISBN</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Copies</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 bg-walnut-900/40">
                        @forelse ($books as $book)
                            <tr>
                                <td class="px-4 py-3 text-parchment-100">
                                    <span class="inline-flex flex-wrap items-center gap-1.5">
                                        {{ $book['title'] }}
                                        @if ($book['hasEbook'] ?? false)
                                            <x-ebook-badge :href="$book['readUrl']" label="Read online" />
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-parchment-200/70">{{ $book['author'] }}</td>
                                <td class="px-4 py-3 text-parchment-200/70">{{ $book['isbn'] ?: 'No ISBN' }}</td>
                                <td class="px-4 py-3 text-parchment-200/70">{{ $book['category'] }}</td>
                                <td class="px-4 py-3 text-parchment-200/70">{{ ($book['availableForReservation'] ?? $book['availableCopies']) }} of {{ $book['copies'] }} avail.</td>
                                <td class="px-4 py-3">
                                    @if (($book['hasMyHold'] ?? false))
                                        <span class="rounded-full bg-brass-500/15 px-2 py-0.5 text-xs font-medium text-brass-400">Your request pending</span>
                                    @elseif ($book['available'])
                                        <span class="rounded-full bg-moss-500/15 px-2 py-0.5 text-xs font-medium text-moss-400">Available</span>
                                    @elseif (($book['activeLoans'] ?? 0) >= ($book['copies'] ?? 1))
                                        <span class="rounded-full bg-burgundy-500/15 px-2 py-0.5 text-xs font-medium text-burgundy-400">On loan</span>
                                    @else
                                        <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-xs font-medium text-amber-400">Reserved</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-parchment-200/60">
                                    No active books in the collection yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    {{-- Data payload for resources/js/3d/catalog.js --}}
    <script id="catalog-data" type="application/json">@json($catalogData)</script>
</body>
</html>
