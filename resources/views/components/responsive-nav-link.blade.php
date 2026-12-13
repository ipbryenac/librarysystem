@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-brass-400 dark:border-brass-500 text-start text-base font-medium text-brass-700 dark:text-brass-300 bg-brass-500/10 dark:bg-brass-500/15 focus:outline-none focus:text-brass-800 dark:focus:text-brass-200 focus:bg-brass-100/60 focus:border-brass-600 transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-walnut-600 dark:text-walnut-200 hover:text-walnut-900 dark:hover:text-parchment-50 hover:bg-parchment-100/70 dark:hover:bg-walnut-800/60 hover:border-parchment-300 dark:hover:border-walnut-700 focus:outline-none focus:text-walnut-900 focus:bg-parchment-100 focus:border-parchment-400 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
