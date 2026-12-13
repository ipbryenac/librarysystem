<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-brass-600 border border-transparent rounded-lg font-semibold text-xs text-parchment-50 uppercase tracking-widest shadow-sm hover:bg-brass-500 focus:bg-brass-500 active:bg-brass-700 focus:outline-none focus:ring-2 focus:ring-brass-500 focus:ring-offset-2 dark:focus:ring-offset-walnut-950 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
