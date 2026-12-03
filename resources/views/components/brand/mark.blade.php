@props(['class' => 'h-8 w-8'])
{{-- Monogramme : une façade et sa porte, dessinées d'un seul trait. --}}
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 32 32" fill="none" aria-hidden="true">
    <rect width="32" height="32" rx="8" fill="currentColor"/>
    <path d="M8 24V13.5L16 8l8 5.5V24" stroke="#F7F5F0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M13.5 24v-5.5a2.5 2.5 0 0 1 5 0V24" stroke="#DFAD56" stroke-width="2" stroke-linecap="round"/>
    <path d="M6 24h20" stroke="#F7F5F0" stroke-width="2" stroke-linecap="round"/>
</svg>
