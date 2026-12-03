@props(['tone' => 'dark'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-brand.mark class="h-8 w-8 {{ $tone === 'light' ? 'text-white/10' : 'text-ink' }}" />
    <span class="text-[17px] font-semibold tracking-tight {{ $tone === 'light' ? 'text-white' : 'text-ink' }}">
        Immo<span class="{{ $tone === 'light' ? 'text-ochre-300' : 'text-brand-600' }}">Gestion</span>
    </span>
</span>
