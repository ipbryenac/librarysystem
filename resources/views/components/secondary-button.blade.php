<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-paper dark:bg-walnut-900 border border-parchment-300 dark:border-walnut-700 rounded-lg font-semibold text-xs text-walnut-700 dark:text-parchment-200 uppercase tracking-widest shadow-sm hover:bg-parchment-100 dark:hover:bg-walnut-800 focus:outline-none focus:ring-2 focus:ring-brass-500 focus:ring-offset-2 dark:focus:ring-offset-walnut-950 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
