@props(['name', 'id' => null, 'value' => null, 'model' => null, 'placeholder' => '0', 'step' => 500, 'apercu' => true])
@php
    $id ??= $name;
    $bind = $model ?? 'v';
@endphp
{{-- Montant en FCFA, avec rappel formaté (« 350 000 FCFA ») sous le champ. --}}
<div x-data="{ v: @js((string) old($name, $value ?? '')) }">
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" type="number" inputmode="numeric" min="0" step="{{ $step }}" placeholder="{{ $placeholder }}"
            x-model="{{ $bind }}" {{ $attributes->merge(['class' => 'field-input pr-16 tabular']) }}>
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-xs font-medium text-gray-400">FCFA</span>
    </div>
    @if ($apercu)
        <p class="mt-1 h-4 text-xs tabular text-gray-500" x-text="Number({{ $bind }}) >= 1000 ? formatFcfa({{ $bind }}) : ''"></p>
    @endif
</div>
