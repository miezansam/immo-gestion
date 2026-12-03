@props(['index', 'title' => null, 'description' => null])
<section data-step="{{ $index }}" x-show="step === {{ $index }}"
    x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-3" x-transition:enter-end="opacity-100 translate-x-0"
    {{ $attributes->merge(['class' => 'space-y-6']) }} @if ($index > 0) x-cloak @endif>
    @if ($title)
        <div>
            <h3 class="text-[15px] font-semibold text-gray-900">{{ $title }}</h3>
            @if ($description)
                <p class="mt-0.5 text-sm text-gray-500">{{ $description }}</p>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
