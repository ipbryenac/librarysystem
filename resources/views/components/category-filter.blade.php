@props(['categories', 'selected' => []])

@php
    $selectedIds = collect($selected)
        ->filter(fn ($id) => $id !== null && $id !== '')
        ->map(fn ($id) => (string) $id)
        ->unique()
        ->values();

    $selectedNames = $categories
        ->filter(fn ($category) => $selectedIds->contains((string) $category->id))
        ->pluck('name');

    $label = match (true) {
        $selectedIds->isEmpty() => 'All Categories',
        $selectedIds->count() === 1 => $selectedNames->first() ?? '1 category',
        default => $selectedIds->count() . ' categories',
    };

    // "All categories" clears only the category ticks, keeping any text search.
    $clearUrl = request()->url() . (request('search') !== null && request('search') !== ''
        ? '?search=' . urlencode(request('search'))
        : '');
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
        class="select flex w-56 items-center justify-between gap-2 text-left">
        <span class="truncate">{{ $label }}</span>
        <span class="flex shrink-0 items-center gap-1.5">
            @if($selectedIds->isNotEmpty())
                <span class="rounded-full bg-brass-600 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-parchment-50">
                    {{ $selectedIds->count() }}
                </span>
            @endif
            <x-icon name="chevron-down" class="h-4 w-4 text-walnut-400 transition-transform"
                x-bind:class="open ? 'rotate-180' : ''" />
        </span>
    </button>

    <div x-show="open" x-transition.origin.top.left x-cloak
        class="absolute left-0 z-30 mt-2 w-64 overflow-hidden rounded-xl border border-parchment-200 bg-paper shadow-warm-lg dark:border-walnut-700 dark:bg-walnut-900">
        <div class="border-b border-parchment-200 p-1.5 dark:border-walnut-800">
            <a href="{{ $clearUrl }}" @click="open = false"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-walnut-600 transition hover:bg-parchment-100 dark:text-parchment-200 dark:hover:bg-walnut-800">
                <x-icon name="close" class="h-3.5 w-3.5 text-brass-600 dark:text-brass-300" />
                All Categories
                @if($selectedIds->isNotEmpty())
                    <span class="ml-auto text-[10px] uppercase tracking-wider text-walnut-400 dark:text-walnut-300">Clear</span>
                @endif
            </a>
        </div>

        <div class="max-h-64 overflow-y-auto p-1.5">
            @forelse($categories as $category)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-walnut-700 transition hover:bg-parchment-100 dark:text-parchment-200 dark:hover:bg-walnut-800">
                    <input type="checkbox" name="category_id[]" value="{{ $category->id }}"
                        @checked($selectedIds->contains((string) $category->id))
                        onchange="this.form.requestSubmit()"
                        class="h-4 w-4 rounded border-parchment-300 text-brass-600 focus:ring-brass-500/40 dark:border-walnut-600 dark:bg-walnut-800">
                    <span class="min-w-0 truncate">{{ $category->name }}</span>
                </label>
            @empty
                <p class="px-3 py-2 text-xs text-walnut-400 dark:text-walnut-300">No categories yet.</p>
            @endforelse
        </div>

        <p class="border-t border-parchment-200 px-3 py-2 text-[11px] leading-snug text-walnut-400 dark:border-walnut-800 dark:text-walnut-300">
            Tick one or more sections &mdash; the catalog updates immediately.
        </p>
    </div>
</div>
