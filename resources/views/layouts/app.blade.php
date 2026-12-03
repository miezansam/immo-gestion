<!DOCTYPE html>
<html lang="fr" class="h-full">

<head>
    @include('layouts.partials.head')
    <title>@hasSection('title')@yield('title') · @endif ImmoGestion</title>
    @stack('head')
</head>

<body class="h-full" x-data="{ drawer: false }" @keydown.escape.window="drawer = false">
    @include('layouts.partials.flash')

    {{-- Barre latérale (bureau) --}}
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 lg:block">
        @include('layouts.partials.sidebar')
    </aside>

    {{-- Tiroir (mobile) --}}
    <div x-cloak x-show="drawer" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div x-show="drawer" x-transition.opacity.duration.300ms class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" @click="drawer = false"></div>
        <div x-show="drawer"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
            class="relative h-full w-72 max-w-[85%] shadow-2xl">
            @include('layouts.partials.sidebar')
        </div>
    </div>

    <div class="flex min-h-full flex-col lg:pl-64">
        {{-- Barre supérieure --}}
        <header class="sticky top-0 z-30 border-b border-gray-200/70 bg-paper/85 backdrop-blur supports-[backdrop-filter]:bg-paper/70">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" class="btn-icon -ml-2 lg:hidden" @click="drawer = true" aria-label="Ouvrir le menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm text-gray-500">
                        <span class="hidden sm:inline">{{ ucfirst(now()->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}</span>
                    </p>
                </div>

                @auth
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" class="flex items-center gap-3 rounded-lg py-1.5 pl-1.5 pr-2 transition-colors hover:bg-gray-100" :aria-expanded="open">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-700 text-xs font-semibold text-white">
                                {{ mb_strtoupper(mb_substr(Auth::user()->prenoms, 0, 1) . mb_substr(Auth::user()->nom, 0, 1)) }}
                            </span>
                            <span class="hidden text-left sm:block">
                                <span class="block text-sm font-medium leading-tight text-gray-900">{{ Auth::user()->prenoms }} {{ Auth::user()->nom }}</span>
                                <span class="block text-xs leading-tight text-gray-500">{{ Auth::user()->isAdmin() ? 'Administrateur' : 'Gestionnaire' }}</span>
                            </span>
                            <i class="fa-solid fa-chevron-down hidden text-[10px] text-gray-400 transition-transform duration-200 sm:block" :class="open && 'rotate-180'"></i>
                        </button>

                        <div x-cloak x-show="open"
                            x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                            class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-gray-200 bg-white p-1.5 shadow-lift">
                            <div class="px-3 py-2">
                                <p class="truncate text-sm font-medium text-gray-900">{{ Auth::user()->email }}</p>
                            </div>
                            <div class="my-1 h-px bg-gray-100"></div>
                            <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fa-solid fa-gear w-4 text-gray-400"></i> Paramètres
                            </a>
                            <form method="POST" action="{{ route('logout') }}" data-confirm="Votre session sera fermée sur cet appareil." data-confirm-title="Se déconnecter ?" data-confirm-button="Se déconnecter">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-gray-400"></i> Déconnexion
                                </button>
                            </form>
                        </div>
                    </div>
                @endauth
            </div>
        </header>

        <main class="flex-1">
            <div class="page-enter">
                @isset($header)
                    <div class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">{{ $header }}</div>
                @endisset

                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </div>
        </main>

        <footer class="border-t border-gray-200/70">
            <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-6 text-xs text-gray-500 sm:flex-row sm:justify-between sm:px-6 lg:px-8">
                <p>© {{ now()->year }} ImmoGestion · Gestion locative</p>
                <p>Montants exprimés en francs CFA (XOF)</p>
            </div>
        </footer>
    </div>

    @stack('scripts')
</body>

</html>
