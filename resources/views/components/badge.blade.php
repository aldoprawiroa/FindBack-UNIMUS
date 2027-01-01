@props([
    'variant' => 'info',
])

@php
    $classes = match ($variant) {
        'success' => 'fb-badge-success',
        'warning' => 'fb-badge-warning',
        'danger' => 'fb-badge-danger',
        'info' => 'fb-badge-info',
        default => 'fb-badge-info',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>