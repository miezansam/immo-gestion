@props(['label' => null, 'for' => null, 'error' => null, 'hint' => null, 'required' => false, 'optional' => false])
@php
    $key = $error ?? $for;
    $message = $key ? $errors->first($key) : null;
@endphp
<div {{ $attributes->class(['field', 'has-error' => $message]) }}>
    @if ($label)
        <label @if ($for) for="{{ $for }}" @endif class="field-label flex items-baseline justify-between gap-2">
            <span>{{ $label }}@if ($required)<span class="ml-0.5 text-red-600" aria-hidden="true">*</span>@endif</span>
            @if ($optional)<span class="text-xs font-normal text-gray-400">Facultatif</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if ($message)
        <p class="field-error flex items-start gap-1.5" role="alert"><i class="fa-solid fa-circle-exclamation mt-[3px] text-[10px]"></i><span>{{ $message }}</span></p>
    @elseif ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
