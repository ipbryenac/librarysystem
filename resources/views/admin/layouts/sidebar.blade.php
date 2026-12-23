{{-- Mobile drawer backdrop --}}
<button type="button" tabindex="-1" aria-label="Close navigation menu"
    x-show="$store.ui.sidebarOpen" x-transition.opacity x-cloak
    @click="$store.ui.sidebarOpen = false"
    class="no-print fixed inset-0 z-30 cursor-default bg-walnut-950/60 backdrop-blur-sm lg:hidden"></button>

<aside id="admin-sidebar"
    class="no-print sidebar-leather fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col text-white shadow-lg transition-transform duration-300 lg:translate-x-0"
    :class="$store.ui.sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Administration navigation">

    {{-- Brand --}}
    <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/30">
            <x-icon name="book-open" class="h-5 w-5 text-white" />
        </span>
        <div class="min-w-0">
            <a href="{{ route('dashboard') }}" class="block font-script text-[1.7rem] font-bold leading-none text-white">Keats'</a>
            <p class="mt-1 truncate text-[9px] uppercase tracking-[0.18em] text-white/60">Library Collection</p>
        </div>
        <button type="button" class="ml-auto rounded-md p-1.5 text-white hover:bg-white/10 hover:text-white lg:hidden"
            @click="$store.ui.sidebarOpen = false" aria-label="Close menu">
            <x-icon name="close" class="h-5 w-5" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="scrollbar-thin flex-1 overflow-y-auto px-3 pb-8">

        <p class="side-label">Reading Room</p>

        <a href="{{ route('dashboard') }}"
            class="side-link {{ request()->routeIs('dashboard') ? 'side-link-active' : '' }}">
            <x-icon name="dashboard" />
            <span>Dashboard</span>
        </a>

        <a href="{{ route('catalog3d') }}"
            class="side-link {{ request()->routeIs('catalog3d') ? 'side-link-active' : '' }}">
            <x-icon name="cube" />
            <span>3D Catalog</span>
        </a>

        <p class="side-label">Catalog</p>

        <a href="{{ route('book.index') }}"
            class="side-link {{ request()->routeIs('book.*') ? 'side-link-active' : '' }}">
            <x-icon name="book" />
            <span>Books</span>
        </a>

        <a href="{{ route('category.index') }}"
            class="side-link {{ request()->routeIs('category.*') ? 'side-link-active' : '' }}">
            <x-icon name="tag" />
            <span>Categories</span>
        </a>

        <p class="side-label">Circulation</p>

        <a href="{{ route('reservation.index') }}"
            class="side-link {{ request()->routeIs('reservation.*') ? 'side-link-active' : '' }}">
            <x-icon name="clock" />
            <span>Reservations</span>
        </a>

        <a href="{{ route('student.index') }}"
            class="side-link {{ request()->routeIs('student.*') ? 'side-link-active' : '' }}">
            <x-icon name="users" />
            <span>Students</span>
        </a>

        <a href="{{ route('transaction.index') }}"
            class="side-link {{ request()->routeIs('transaction.*') ? 'side-link-active' : '' }}">
            <x-icon name="swap" />
            <span>Transactions</span>
        </a>

        <div x-data="{ open: {{ request()->routeIs('user.*') ? 'true' : 'false' }} }">
            <button type="button" @click="open = !open"
                class="side-link w-full justify-between {{ request()->routeIs('user.*') ? 'side-link-active' : '' }}">
                <span class="flex items-center gap-3">
                    <x-icon name="user" />
                    <span>Users</span>
                </span>
                <x-icon name="chevron-down" class="h-4 w-4 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
            </button>

            <div x-show="open" class="mt-1 space-y-0.5">
                <a href="{{ route('user.index') }}"
                    class="side-sublink {{ request()->routeIs('user.index') && !request('role') ? 'side-sublink-active' : '' }}">All Users</a>
                <a href="{{ route('user.index', ['role' => 'student']) }}"
                    class="side-sublink {{ request('role') === 'student' ? 'side-sublink-active' : '' }}">Students</a>
                <a href="{{ route('user.index', ['role' => 'admin']) }}"
                    class="side-sublink {{ request('role') === 'admin' ? 'side-sublink-active' : '' }}">Admins</a>
                <a href="{{ route('user.create', ['role' => 'admin']) }}" class="side-sublink">Add Admin</a>
            </div>
        </div>
    </nav>

    {{-- Footer plaque --}}
    <div class="border-t border-white/10 px-4 py-4">
        <a href="{{ route('settings.edit') }}"
            class="side-link {{ request()->routeIs('settings.*') ? 'side-link-active' : '' }}">
            <x-icon name="settings" />
            <span>Settings</span>
        </a>
        <a href="{{ url('/') }}"
            class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-white/60 transition hover:bg-white/10 hover:text-white">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to the public library
        </a>
        <p class="mt-2 px-3 text-[10px] uppercase tracking-[0.2em] text-white/30">
            Est. MMXXV · Keats
        </p>
    </div>
</aside>
