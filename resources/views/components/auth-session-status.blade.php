@props(['status'])

@if ($status)
    <div role="status" aria-live="polite" {{ $attributes->merge(['class' => 'font-medium text-sm text-moss-600 dark:text-moss-400']) }}>
        {{ $status }}
    </div>
@endif
