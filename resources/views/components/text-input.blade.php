@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'field-input disabled:bg-gray-50 disabled:text-gray-500']) }}>
