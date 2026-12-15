@props(['href' => null, 'label' => 'Online'])

@php
    $classes = 'inline-flex items-center gap-1 rounded-full bg-brass-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-brass-700 ring-1 ring-inset ring-brass-500/25 dark:bg-brass-500/15 dark:text-brass-300';
@endphp

@if ($href)
    <a href="{{ $href }}" title="Read this title online" {{ $attributes->merge(['class' => $classes]) }}>
        <x-icon name="book" class="h-3 w-3" />
        {{ $label }}
    </a>
@else
    <span title="An online reader is available for this title" {{ $attributes->merge(['class' => $classes]) }}>
        <x-icon name="book" class="h-3 w-3" />
        {{ $label }}
    </span>
@endif
