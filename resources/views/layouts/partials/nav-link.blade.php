@php($active = request()->routeIs($pattern))
<a href="{{ $href }}" class="nav-item" @if ($active) aria-current="page" @endif>
    <i class="fa-solid {{ $icon }} w-4 text-center text-[13px] {{ $active ? 'text-ochre-300' : 'text-gray-500' }}"></i>
    <span>{{ $label }}</span>
    @if (!empty($badge))
        <span class="ml-auto rounded-md bg-ochre-400/15 px-1.5 py-0.5 text-[11px] font-medium text-ochre-200 tabular">{{ $badge }}</span>
    @endif
</a>
