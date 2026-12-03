@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'field-error space-y-1']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-1.5"><i class="fa-solid fa-circle-exclamation mt-[3px] text-[10px]"></i><span>{{ $message }}</span></li>
        @endforeach
    </ul>
@endif
