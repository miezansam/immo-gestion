@props([
    'name',
    'title',
    'description' => null,
    'icon' => null,
    'action',
    'method' => 'POST',
    'files' => false,
    'steps' => [],
    'size' => 'sm:max-w-3xl',
    'submit' => 'Enregistrer',
    'scope' => null,
])
@php
    $steps = array_values($steps);
    // Rouverte après une erreur de validation de CE formulaire, ou via ?ouvrir=nom.
    $hasErrors = old('_modal') === $name && $errors->any();
    $show = $hasErrors || request('ouvrir') === $name;
    $titleId = 'modal-' . $name . '-titre';
@endphp

<div x-data="formModal({ name: @js($name), show: @js($show), errors: @js($hasErrors), steps: {{ count($steps) }} })"
    x-on:open-modal.window="$event.detail === name && open()"
    x-on:close-modal.window="$event.detail === name && close(true)"
    x-on:keydown.escape.window="isOpen && !document.querySelector('.swal2-container') && close()">
    <template x-teleport="body">
        <div x-show="isOpen" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6"
            role="dialog" aria-modal="true" aria-labelledby="{{ $titleId }}">

            <div x-show="isOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="absolute inset-0 bg-ink/50 backdrop-blur-[3px]" @click="close()" aria-hidden="true"></div>

            <form x-show="isOpen" id="modal-{{ $name }}" @if ($scope) x-data="{{ $scope }}" @endif
                x-transition:enter="ease-[cubic-bezier(0.22,1,0.36,1)] duration-[420ms]"
                x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-3 sm:scale-[0.98]"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-2 sm:scale-[0.98]"
                method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif novalidate
                @submit="submit($event)" @input="dirty = true" @change="dirty = true" @keydown.tab="trap($event)"
                class="relative flex max-h-[94dvh] w-full {{ $size }} flex-col overflow-clip rounded-t-2xl bg-white shadow-[0_40px_100px_-30px_rgba(17,16,14,0.55)] sm:max-h-[min(880px,calc(100dvh-3rem))] sm:rounded-2xl">
                @csrf
                @unless (strtoupper($method) === 'POST')
                    @method($method)
                @endunless
                <input type="hidden" name="_modal" value="{{ $name }}">

                {{-- En-tête --}}
                <header class="relative border-b border-gray-100 px-5 pb-4 pt-5 sm:px-7 sm:pt-6">
                    <span class="mx-auto mb-4 block h-1 w-10 rounded-full bg-gray-200 sm:hidden" aria-hidden="true"></span>
                    <div class="flex items-start gap-4">
                        @if ($icon)
                            <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-600/10 sm:flex">
                                <i class="fa-solid {{ $icon }} text-sm"></i>
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h2 id="{{ $titleId }}" class="text-lg font-semibold tracking-tight text-gray-900">{{ $title }}</h2>
                            @if ($description)
                                <p class="mt-0.5 text-sm text-gray-500">{{ $description }}</p>
                            @endif
                        </div>
                        <button type="button" class="btn-icon -mr-2 -mt-1" @click="close()" aria-label="Fermer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    @if (count($steps))
                        <ol class="mt-5 flex items-center gap-2" aria-label="Étapes">
                            @foreach ($steps as $i => $label)
                                <li class="flex min-w-0 flex-1 items-center gap-2">
                                    <button type="button" @click="goTo({{ $i }})"
                                        class="group flex min-w-0 items-center gap-2 text-left"
                                        :class="{{ $i }} <= maxStep ? 'cursor-pointer' : 'cursor-default'"
                                        :aria-current="step === {{ $i }} ? 'step' : null">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold transition-all duration-300"
                                            :class="step === {{ $i }} ? 'bg-ink text-white ring-4 ring-ink/10' : (step > {{ $i }} ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-500')">
                                            <i x-show="step > {{ $i }}" class="fa-solid fa-check text-[10px]"></i>
                                            <span x-show="step <= {{ $i }}">{{ $i + 1 }}</span>
                                        </span>
                                        <span class="hidden truncate text-sm transition-colors md:block"
                                            :class="step === {{ $i }} ? 'font-medium text-gray-900' : 'text-gray-500'">{{ $label }}</span>
                                    </button>
                                    @unless ($loop->last)
                                        <span class="h-px flex-1 bg-gray-200">
                                            <span class="block h-px bg-brand-600 transition-[width] duration-500 ease-out" :style="`width: ${step > {{ $i }} ? 100 : 0}%`"></span>
                                        </span>
                                    @endunless
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </header>

                {{-- Corps --}}
                <div class="flex min-h-0 flex-1">
                    <div class="modal-body min-w-0 flex-1 overflow-y-auto overscroll-contain px-5 py-6 sm:px-7">
                        {{ $slot }}
                    </div>
                    @isset($aside)
                        <aside class="hidden w-72 shrink-0 overflow-y-auto border-l border-gray-100 bg-paper/70 p-6 lg:block">
                            {{ $aside }}
                        </aside>
                    @endisset
                </div>

                {{-- Pied --}}
                <footer class="flex items-center gap-3 border-t border-gray-100 bg-white px-5 py-4 sm:px-7">
                    <div class="min-w-0 flex-1 text-sm text-gray-500">
                        @if (count($steps))
                            <span>Étape <span x-text="step + 1"></span> sur {{ count($steps) }}</span>
                        @else
                            {{ $footer ?? '' }}
                        @endif
                    </div>

                    @if (count($steps))
                        <button type="button" class="btn-ghost" x-show="step === 0" @click="close()">Annuler</button>
                        <button type="button" class="btn-secondary" x-show="step > 0" x-cloak @click="prev()">
                            <i class="fa-solid fa-arrow-left text-xs"></i> Précédent
                        </button>
                        <button type="button" class="btn-primary" x-show="!isLast" @click="next()">
                            Continuer <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                        <button type="submit" class="btn-brand" x-show="isLast" x-cloak>
                            <i class="fa-solid fa-check text-xs"></i> {{ $submit }}
                        </button>
                    @else
                        <button type="button" class="btn-ghost" @click="close()">Annuler</button>
                        <button type="submit" class="btn-brand" {{ $attributes->only('x-bind:disabled')->merge() }}>
                            <i class="fa-solid fa-check text-xs"></i> {{ $submit }}
                        </button>
                    @endif
                </footer>
            </form>
        </div>
    </template>
</div>
