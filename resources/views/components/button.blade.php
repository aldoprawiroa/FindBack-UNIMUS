@props([
    'type' => 'button',
    'variant' => 'primary',
])

@php
    $classes = match ($variant) {
        'primary' => 'fb-btn-primary',
        'secondary' => 'fb-btn-secondary',
        'danger' => 'fb-btn-danger',
        default => 'fb-btn-primary',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => $classes]) }}
>
    {{ $slot }}
</button>