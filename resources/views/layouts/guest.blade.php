<!DOCTYPE html>
<html lang="fr" class="h-full">

<head>
    @include('layouts.partials.head')
    <title>{{ $title ?? 'Espace gestionnaire' }} · ImmoGestion</title>
</head>

<body class="h-full bg-paper">
    @include('layouts.partials.flash')

    <div class="flex min-h-full">
        {{-- Colonne formulaire --}}
        <div class="flex w-full flex-col lg:w-[54%]">
            <header class="flex items-center justify-between px-6 py-6 sm:px-10">
                <a href="{{ route('home') }}" aria-label="Accueil ImmoGestion">
                    <x-brand.logo />
                </a>
                <a href="{{ route('home') }}" class="group inline-flex items-center gap-2 text-sm text-gray-500 transition-colors hover:text-gray-900">
                    <i class="fa-solid fa-arrow-left text-xs transition-transform duration-300 group-hover:-translate-x-0.5"></i>
                    Retour au site
                </a>
            </header>

            <main class="flex flex-1 items-center justify-center px-6 py-10 sm:px-10">
                <div class="w-full {{ $width ?? 'max-w-[400px]' }} auth-enter">
                    {{ $slot }}
                </div>
            </main>

            <footer class="px-6 py-6 text-xs text-gray-500 sm:px-10">
                © {{ now()->year }} ImmoGestion · Abidjan, Côte d'Ivoire
            </footer>
        </div>

        {{-- Colonne visuelle --}}
        <aside class="relative hidden overflow-hidden bg-ink lg:flex lg:w-[46%] lg:flex-col" aria-hidden="true">
            <div class="absolute inset-0 bg-grain opacity-60"></div>
            <div class="auth-plan absolute inset-0"></div>

            <div class="relative flex flex-1 items-center justify-center px-12">
                <div class="relative w-full max-w-[420px]">
                    {{-- Registre du mois --}}
                    <div class="auth-ledger rounded-2xl border border-white/10 bg-white/[0.04] p-5 backdrop-blur-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <p class="text-xs font-medium text-gray-400">Registre des loyers</p>
                            <p class="text-xs text-gray-500">Novembre</p>
                        </div>
                        @foreach ([
                            ['Villa 4 pièces', 'Riviera 3', '350 000', 'Réglé', 'text-brand-300'],
                            ['Bureau 120 m²', 'Plateau', '900 000', 'Réglé', 'text-brand-300'],
                            ['Studio meublé', 'Marcory', '120 000', 'Acompte', 'text-ochre-300'],
                            ['Appartement 3 p.', 'Angré', '280 000', 'À venir', 'text-gray-500'],
                        ] as $i => [$bien, $lieu, $montant, $etat, $couleur])
                            <div class="auth-row flex items-center justify-between border-t border-white/[0.06] py-3" style="--row: {{ $i }}">
                                <div>
                                    <p class="text-sm text-gray-100">{{ $bien }}</p>
                                    <p class="text-xs text-gray-500">{{ $lieu }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm tabular text-gray-200">{{ $montant }} <span class="text-gray-500">F</span></p>
                                    <p class="text-xs {{ $couleur }}">{{ $etat }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Quittance --}}
                    <div class="auth-receipt [@media(max-height:760px)]:hidden absolute -bottom-28 -right-8 w-[230px] rounded-xl bg-paper p-4 text-gray-800 shadow-[0_30px_60px_-20px_rgba(0,0,0,0.6)]">
                        <div class="flex items-center justify-between border-b border-dashed border-gray-300 pb-2.5">
                            <p class="font-display text-[15px] text-ink">Quittance</p>
                            <p class="font-mono text-[10px] text-gray-500">QUI-0142</p>
                        </div>
                        <dl class="mt-2.5 space-y-1.5 text-[11px]">
                            <div class="flex justify-between"><dt class="text-gray-500">Période</dt><dd>Novembre</dd></div>
                            <div class="flex justify-between"><dt class="text-gray-500">Bien</dt><dd>Villa, Riviera 3</dd></div>
                            <div class="flex justify-between border-t border-gray-200 pt-1.5 font-medium"><dt>Total</dt><dd class="tabular">350 000 FCFA</dd></div>
                        </dl>
                        <span class="auth-stamp absolute -left-5 top-9 rounded-md border-2 border-ochre-500 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-ochre-500">Réglé</span>
                    </div>
                </div>
            </div>

            <div class="relative px-12 pb-12">
                <p class="font-display text-[26px] leading-snug text-white">Le registre de vos locations,<br>tenu à jour.</p>
                <p class="mt-3 max-w-sm text-sm leading-relaxed text-gray-400">Biens, baux, loyers et maintenance réunis dans un même outil, pensé pour la gestion locative en Côte d'Ivoire.</p>
            </div>
        </aside>
    </div>
</body>

</html>
