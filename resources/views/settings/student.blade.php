<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="mb-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-walnut-400 dark:text-walnut-300">
                    Reader Preferences
                </p>
                <h2 class="font-serif text-2xl font-semibold leading-tight text-ink dark:text-parchment-50">
                    Settings
                </h2>
                <p class="mt-1 text-sm text-walnut-500 dark:text-walnut-200">
                    Adjust the light, paper and type of the library around you.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @include('settings._form')
        </div>
    </div>
</x-app-layout>
