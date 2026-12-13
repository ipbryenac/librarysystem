<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-burgundy-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-burgundy-500 active:bg-burgundy-700 focus:outline-none focus:ring-2 focus:ring-burgundy-500 focus:ring-offset-2 dark:focus:ring-offset-walnut-950 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
