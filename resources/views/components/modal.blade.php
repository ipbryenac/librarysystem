@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl'
])

@php
$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth];
@endphp

<dialog
    x-data="{ show: @js($show) }"
    x-init="$watch('show', value => {
        if (value && ! $el.open) $el.showModal();
        if (! value && $el.open) $el.close();
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close="show = false"
    closedby="any"
    class="overflow-y-auto rounded-xl border border-parchment-200 bg-paper p-0 shadow-warm-lg dark:border-walnut-800 dark:bg-walnut-900 {{ $maxWidth }}"
>
    <div class="p-6">
        {{ $slot }}
    </div>
</dialog>
