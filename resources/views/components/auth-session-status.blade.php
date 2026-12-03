@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-lg border border-brand-200 bg-brand-50 px-3.5 py-3 text-sm text-brand-800']) }} role="status">
        <i class="fa-solid fa-circle-check mt-0.5 text-brand-600"></i>
        <span>{{ $status }}</span>
    </div>
@endif
