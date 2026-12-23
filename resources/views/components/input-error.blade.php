@props(['messages', 'id' => null])

@if ($messages)
    <ul @if($id) id="{{ $id }}" role="alert" @endif {{ $attributes->merge(['class' => 'text-sm text-burgundy-600 dark:text-burgundy-300 space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
