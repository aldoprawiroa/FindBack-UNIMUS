@props([
    'label' => null,
    'name',
    'type' => 'text',
    'id' => null,
    'value' => null,
])

@php
    $inputId = $id ?? $name;
@endphp

<div class="w-full">

    {{-- Input Label --}}
    @if ($label)
        <label for="{{ $inputId }}" class="fb-label">
            {{ $label }}
        </label>
    @endif

    {{-- Input Field --}}
    <input
        type="{{ $type }}"
        id="{{ $inputId }}"
        name="{{ $name }}"

        @if (!in_array($type, ['password', 'file']))
            value="{{ old($name, $value) }}"
        @endif

        @error($name)
            aria-invalid="true"
            aria-describedby="{{ $inputId }}-error"
        @enderror

        {{ $attributes->class([
            'fb-input',
            'border-red-500' => $errors->has($name),
        ]) }}
    >

    {{-- Validation Error --}}
    @error($name)
        <p id="{{ $inputId }}-error"
           class="mt-2 text-sm text-red-600">
            {{ $message }}
        </p>
    @enderror

</div>