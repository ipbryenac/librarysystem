@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-brass-500 dark:border-brass-400 text-sm font-medium leading-5 text-ink dark:text-parchment-50 focus:outline-none focus:border-brass-600 transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-walnut-500 dark:text-walnut-200 hover:text-walnut-800 dark:hover:text-parchment-100 hover:border-parchment-300 dark:hover:border-walnut-700 focus:outline-none focus:text-walnut-800 dark:focus:text-parchment-100 focus:border-parchment-300 dark:focus:border-walnut-700 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
