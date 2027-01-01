@props([
    'variant' => 'success',
    'title' => null,
])

@php
    $classes = match ($variant) {
        'success' => 'fb-alert-success',
        'danger' => 'fb-alert-danger',
        'warning' => 'rounded-xl border border-amber-200
                      bg-amber-50 p-4 text-sm text-amber-800',
        'info' => 'rounded-xl border border-blue-200
                   bg-blue-50 p-4 text-sm text-blue-800',
        default => 'fb-alert-success',
    };
@endphp

<div
    role="{{ in_array($variant, ['danger', 'warning'])
        ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => $classes]) }}
>

    {{-- Alert Title --}}
    @if ($title)
        <p class="mb-1 font-semibold">
            {{ $title }}
        </p>
    @endif

    {{-- Alert Message --}}
    <div>
        {{ $slot }}
    </div>

</div>