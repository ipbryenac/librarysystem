@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-walnut-700 dark:text-parchment-200']) }}>
    {{ $value ?? $slot }}
</label>
