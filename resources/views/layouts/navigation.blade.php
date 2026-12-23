@php
    $dashboardRoute = Auth::user()->isAdmin() ? route('dashboard') : route('student.dashboard');
    $dashboardActive = request()->routeIs('dashboard') || request()->routeIs('student.dashboard');
@endphp
<nav x-data="{ open: false }" class="no-print border-b border-parchment-200 bg-paper/90 backdrop-blur dark:border-walnut-800 dark:bg-walnut-950/90">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex">
                <!-- Logo -->
                <div class="flex shrink-0 items-center">
                    <a href="{{ $dashboardRoute }}" class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brass-500/15 ring-1 ring-brass-400/40">
                            <x-application-logo class="block h-5 w-5 text-brass-600 dark:text-brass-300" />
                        </span>
                        <span class="hidden font-script text-2xl font-bold leading-none text-ink sm:block dark:text-parchment-50">
                            Keats' Library
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="$dashboardRoute" :active="$dashboardActive">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('catalog3d')" :active="request()->routeIs('catalog3d')">
                        {{ __('3D Catalog') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-full border border-parchment-200 bg-paper py-1 pl-1 pr-3 text-sm font-medium leading-4 text-walnut-600 transition hover:border-parchment-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-500/60 focus-visible:ring-offset-1 focus-visible:ring-offset-parchment-50 dark:border-walnut-700 dark:bg-walnut-900 dark:text-parchment-200 dark:focus-visible:ring-offset-walnut-950">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-brass-700 font-serif text-sm font-semibold text-parchment-50">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </span>
                            <span>{{ Auth::user()->name }}</span>

                            <svg class="h-4 w-4 fill-current text-walnut-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="border-b border-parchment-200 px-4 py-2.5 dark:border-walnut-800">
                            <p class="truncate text-sm font-semibold text-ink dark:text-parchment-50">{{ Auth::user()->name }}</p>
                            <p class="truncate text-xs text-walnut-400 dark:text-walnut-300">{{ Auth::user()->email }}</p>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('settings.edit')">
                            {{ __('Settings') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button type="button" @click="open = ! open"
                    :aria-label="open ? 'Close navigation menu' : 'Open navigation menu'"
                    :aria-expanded="open ? 'true' : 'false'"
                    aria-controls="student-mobile-nav"
                    class="inline-flex items-center justify-center rounded-md p-2 text-walnut-500 transition hover:bg-parchment-100 hover:text-walnut-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-500/60 dark:text-walnut-300 dark:hover:bg-walnut-800 dark:hover:text-parchment-100">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="student-mobile-nav" :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link :href="$dashboardRoute" :active="$dashboardActive">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('catalog3d')" :active="request()->routeIs('catalog3d')">
                {{ __('3D Catalog') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="border-t border-parchment-200 pb-1 pt-4 dark:border-walnut-800">
            <div class="px-4">
                <div class="text-base font-medium text-ink dark:text-parchment-50">{{ Auth::user()->name }}</div>
                <div class="text-sm font-medium text-walnut-400 dark:text-walnut-300">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('settings.edit')">
                    {{ __('Settings') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
