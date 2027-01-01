@props([
    'title' => null,
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'fb-card']) }}>

    {{-- Card Header --}}
    @if ($title || $description)
        <div class="mb-5">

            @if ($title)
                <h2 class="text-lg font-semibold text-slate-900">
                    {{ $title }}
                </h2>
            @endif

            @if ($description)
                <p class="mt-1 text-sm text-slate-500">
                    {{ $description }}
                </p>
            @endif

        </div>
    @endif

    {{-- Card Content --}}
    <div>
        {{ $slot }}
    </div>

    {{-- Card Footer --}}
    @isset($footer)
        <div class="mt-5 border-t border-slate-200 pt-4">
            {{ $footer }}
        </div>
    @endisset

</div>