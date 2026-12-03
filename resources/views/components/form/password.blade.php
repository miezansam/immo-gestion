@props(['name' => 'password', 'id' => null, 'autocomplete' => 'current-password', 'meter' => false])
@php($id ??= $name)
<div x-data="{ show: false, score: 0,
        rate(v) {
            let s = 0;
            if (v.length >= 8) s++;
            if (/[a-zA-Z]/.test(v) && /\d/.test(v)) s++;
            if (v.length >= 12) s++;
            if (/[^a-zA-Z0-9]/.test(v) || /[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
            this.score = v.length ? Math.max(1, s) : 0;
        } }">
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" autocomplete="{{ $autocomplete }}"
            @if ($meter) @input="rate($event.target.value)" @endif
            {{ $attributes->merge(['class' => 'field-input pr-11']) }}>
        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-400 transition-colors hover:text-gray-700"
            :aria-label="show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" tabindex="-1">
            <i class="fa-regular text-sm" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
        </button>
    </div>
    @if ($meter)
        <div class="mt-2 flex items-center gap-1.5" aria-hidden="true">
            <template x-for="i in 4" :key="i">
                <span class="strength-bar" :class="score >= i && (score <= 1 ? 'bg-red-500' : score === 2 ? 'bg-ochre-400' : 'bg-brand-500')"></span>
            </template>
        </div>
        <p class="field-hint" x-text="['Au moins 8 caractères, avec des lettres et des chiffres.', 'Trop faible', 'Correct', 'Solide', 'Très solide'][score]">Au moins 8 caractères, avec des lettres et des chiffres.</p>
    @endif
</div>
