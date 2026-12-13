@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border-parchment-300 bg-paper dark:border-walnut-700 dark:bg-walnut-950 dark:text-parchment-100 focus:border-brass-500 dark:focus:border-brass-400 focus:ring-brass-500 dark:focus:ring-brass-400 shadow-sm']) }}>
