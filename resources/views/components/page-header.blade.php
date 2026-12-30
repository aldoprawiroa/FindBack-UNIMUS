@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge([
    'class' => 'mb-8 flex flex-col gap-4
                sm:flex-row sm:items-center
                sm:justify-between'
]) }}>

    {{-- Page Information --}}
    <div>

        <h1 class="fb-page-title">
            {{ $title }}
        </h1>

        @if ($description)
            <p class="fb-page-description">
                {{ $description }}
            </p>
        @endif

    </div>

    {{-- Page Actions --}}
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3">
            {{ $slot }}
        </div>
    @endif

</div>