<header x-data="{ mobSearch: false }"
    class="no-print sticky top-0 z-20 border-b border-parchment-200 bg-parchment-50/85 backdrop-blur dark:border-walnut-800 dark:bg-walnut-950/85">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:px-6 lg:px-8">

        {{-- Mobile menu --}}
        <button type="button" @click="$store.ui.sidebarOpen = true"
            class="btn btn-ghost btn-icon lg:hidden" aria-label="Open menu"
            aria-controls="admin-sidebar" :aria-expanded="$store.ui.sidebarOpen ? 'true' : 'false'">
            <x-icon name="menu" class="h-5 w-5" />
        </button>

        {{-- Book search --}}
        <form action="{{ route('book.index') }}" method="GET"
            class="hidden items-center gap-2 md:flex">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-300 dark:text-walnut-500">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input type="search" name="search" value="{{ request('search') }}"
                    aria-label="Search books"
                    placeholder="Search by title, author, or ISBN"
                    class="input w-72 pl-9 xl:w-96" />
            </div>
        </form>

        <div class="ml-auto flex items-center gap-1.5">

            {{-- Mobile search toggle --}}
            <button type="button" @click="mobSearch = !mobSearch"
                class="btn btn-ghost btn-icon md:hidden" aria-label="Search">
                <x-icon name="search" class="h-5 w-5" />
            </button>

            {{-- 3D catalog --}}
            <a href="{{ route('catalog3d') }}" class="btn btn-soft-primary btn-sm hidden sm:inline-flex">
                <x-icon name="cube" class="h-4 w-4" />
                <span>Explore in 3D</span>
            </a>

            {{-- Day / night --}}
            <button type="button" x-data="theme" @click="toggle()"
                class="btn btn-ghost btn-icon" aria-label="Toggle day / night mode">
                <span class="dark:hidden"><x-icon name="moon" class="h-[18px] w-[18px]" /></span>
                <span class="hidden dark:inline-flex"><x-icon name="sun" class="h-[18px] w-[18px]" /></span>
            </button>

            {{-- Profile --}}
            <div class="relative" x-data="dropdown" @click.outside="close()">
                <button type="button" @click="toggle()"
                    class="flex items-center gap-2 rounded-full border border-parchment-200 bg-paper py-1 pl-1 pr-2.5 transition hover:border-parchment-300 dark:border-walnut-700 dark:bg-walnut-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-brass-700 font-serif text-sm font-semibold text-parchment-50">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                    </span>
                    <span class="hidden text-xs font-medium text-walnut-700 sm:block dark:text-parchment-200">
                        {{ Str::limit(Auth::user()->name ?? 'Administrator', 18) }}
                    </span>
                    <x-icon name="chevron-down" class="hidden h-3.5 w-3.5 text-walnut-400 sm:block" />
                </button>

                <div x-show="open" x-transition.origin.top.right x-cloak
                    class="absolute right-0 z-30 mt-2 w-64 overflow-hidden rounded-xl border border-parchment-200 bg-paper shadow-warm-lg dark:border-walnut-700 dark:bg-walnut-900">
                    <div class="border-b border-parchment-200 px-4 py-3 dark:border-walnut-800">
                        <p class="truncate text-sm font-semibold text-ink dark:text-parchment-50">{{ Auth::user()->name }}</p>
                        <p class="truncate text-xs text-walnut-400 dark:text-walnut-300">{{ Auth::user()->email }}</p>
                    </div>
                    <div class="p-1.5">
                        <a href="{{ route('profile.edit') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-walnut-700 transition hover:bg-parchment-100 dark:text-parchment-200 dark:hover:bg-walnut-800">
                            <x-icon name="user" class="h-4 w-4 text-brass-600 dark:text-brass-300" />
                            Profile
                        </a>
                        <a href="{{ route('settings.edit') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-walnut-700 transition hover:bg-parchment-100 dark:text-parchment-200 dark:hover:bg-walnut-800">
                            <x-icon name="settings" class="h-4 w-4 text-brass-600 dark:text-brass-300" />
                            Settings
                        </a>
                        <a href="{{ route('dashboard') }}"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-walnut-700 transition hover:bg-parchment-100 dark:text-parchment-200 dark:hover:bg-walnut-800">
                            <x-icon name="chart" class="h-4 w-4 text-brass-600 dark:text-brass-300" />
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-burgundy-600 transition hover:bg-burgundy-500/10 dark:text-burgundy-400">
                                <x-icon name="logout" class="h-4 w-4" />
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile search row --}}
    <div x-show="mobSearch" x-cloak x-transition class="border-t border-parchment-200 px-4 py-3 dark:border-walnut-800 md:hidden">
        <form action="{{ route('book.index') }}" method="GET" class="flex gap-2">
            <input type="search" name="search" value="{{ request('search') }}"
                aria-label="Search books"
                placeholder="Search by title, author, or ISBN" class="input flex-1" />
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
</header>
