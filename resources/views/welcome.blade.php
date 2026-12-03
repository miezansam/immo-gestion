<!DOCTYPE html>
<html lang="fr">

<head>
    @include('layouts.partials.head')
    <title>ImmoGestion · La gestion locative, tenue au propre</title>
    <meta name="description" content="Biens, locataires, baux, loyers et maintenance : ImmoGestion réunit la gestion locative dans un seul outil, pensé pour la Côte d'Ivoire.">
</head>

<body class="overflow-x-hidden bg-paper text-gray-800">

    {{-- ─────────────────── Navigation ─────────────────── --}}
    <header x-data="{ scrolled: false, open: false }" @scroll.window="scrolled = window.scrollY > 12"
        class="fixed inset-x-0 top-0 z-50 transition-[background-color,border-color,backdrop-filter] duration-300"
        :class="scrolled || open ? 'border-b border-gray-200/70 bg-paper/85 backdrop-blur' : 'border-b border-transparent'">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 sm:px-8">
            <a href="{{ route('home') }}" aria-label="Accueil"><x-brand.logo /></a>

            <nav class="hidden items-center gap-8 text-sm text-gray-600 md:flex" aria-label="Sections">
                <a href="#fonctionnalites" class="link-underline hover:text-gray-900">Fonctionnalités</a>
                <a href="#fonctionnement" class="link-underline hover:text-gray-900">Fonctionnement</a>
                <a href="#quittances" class="link-underline hover:text-gray-900">Quittances</a>
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary">Ouvrir mon espace <i class="fa-solid fa-arrow-right text-xs"></i></a>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost">Connexion</a>
                    <a href="{{ route('register') }}" class="btn-primary">Créer un espace</a>
                @endauth
            </div>

            <button type="button" class="btn-icon md:hidden" @click="open = !open" :aria-expanded="open" aria-label="Menu">
                <i class="fa-solid" :class="open ? 'fa-xmark' : 'fa-bars'"></i>
            </button>
        </div>

        <div x-cloak x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="border-t border-gray-200/70 md:hidden">
            <div class="space-y-1 px-5 py-4 text-sm">
                <a href="#fonctionnalites" @click="open = false" class="block rounded-lg px-3 py-2 hover:bg-gray-100">Fonctionnalités</a>
                <a href="#fonctionnement" @click="open = false" class="block rounded-lg px-3 py-2 hover:bg-gray-100">Fonctionnement</a>
                <a href="#quittances" @click="open = false" class="block rounded-lg px-3 py-2 hover:bg-gray-100">Quittances</a>
                <div class="grid grid-cols-2 gap-2 pt-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-primary col-span-2">Ouvrir mon espace</a>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary">Connexion</a>
                        <a href="{{ route('register') }}" class="btn-primary">Créer un espace</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main>
        {{-- ─────────────────── Hero ─────────────────── --}}
        <section class="relative overflow-hidden pt-32 sm:pt-40">
            <div class="hero-plan pointer-events-none absolute inset-x-0 top-0 h-[720px]"></div>

            <div class="relative mx-auto grid max-w-6xl grid-cols-1 items-center gap-16 px-5 sm:px-8 lg:grid-cols-[1.05fr_1fr] [&>*]:min-w-0">
                <div class="hero-copy">
                    <p class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white/70 px-3 py-1 text-xs text-gray-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-ochre-400"></span>
                        Gestion locative · Côte d'Ivoire
                    </p>

                    <h1 class="mt-6 font-display text-[40px] leading-[1.05] sm:leading-[1.04] tracking-[-0.02em] text-ink sm:text-[60px]">
                        La gestion locative, <em class="font-normal italic text-brand-700">enfin</em> tenue au propre.
                    </h1>

                    <p class="mt-6 max-w-[34rem] text-[17px] leading-relaxed text-gray-600">
                        Vos biens, vos locataires, vos baux et vos encaissements réunis dans un seul registre.
                        Chaque loyer soldé produit sa quittance, chaque panne a son suivi.
                    </p>

                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-primary px-5 py-3">Ouvrir mon espace <i class="fa-solid fa-arrow-right text-xs"></i></a>
                        @else
                            <a href="{{ route('register') }}" class="btn-primary group px-5 py-3">
                                Créer mon espace
                                <i class="fa-solid fa-arrow-right text-xs transition-transform duration-300 group-hover:translate-x-0.5"></i>
                            </a>
                            <a href="{{ route('login') }}" class="btn-secondary px-5 py-3">J'ai déjà un compte</a>
                        @endauth
                    </div>

                    <dl class="mt-12 grid max-w-md grid-cols-2 gap-6 sm:grid-cols-3 border-t border-gray-200 pt-6 text-sm">
                        <div>
                            <dt class="text-gray-500">Encaissement</dt>
                            <dd class="mt-1 font-medium text-gray-900">Mobile Money, espèces, virement</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Documents</dt>
                            <dd class="mt-1 font-medium text-gray-900">Baux et quittances PDF</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Devise</dt>
                            <dd class="mt-1 font-medium text-gray-900">Franc CFA</dd>
                        </div>
                    </dl>
                </div>

                {{-- Aperçu produit --}}
                <div class="hero-visual relative" aria-hidden="true">
                    <div class="rounded-2xl border border-gray-200 bg-white p-2 shadow-[0_40px_80px_-40px_rgba(29,27,24,0.35)]">
                        <div class="flex items-center gap-1.5 px-2.5 py-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-gray-200"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-gray-200"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-gray-200"></span>
                        </div>
                        <div class="grid grid-cols-[52px_1fr] overflow-hidden rounded-xl border border-gray-100">
                            <div class="flex flex-col items-center gap-3 bg-ink py-4">
                                <x-brand.mark class="h-6 w-6 text-white/10" />
                                @foreach (['fa-chart-simple', 'fa-building', 'fa-user-group', 'fa-file-signature', 'fa-receipt'] as $i => $icon)
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $i === 0 ? 'bg-white/10 text-ochre-300' : 'text-gray-500' }}">
                                        <i class="fa-solid {{ $icon }} text-[11px]"></i>
                                    </span>
                                @endforeach
                            </div>
                            <div class="bg-paper p-4 sm:p-5">
                                <div class="flex items-end justify-between">
                                    <div>
                                        <p class="text-[11px] text-gray-500">Encaissé ce mois</p>
                                        <p class="mt-0.5 text-2xl font-semibold tracking-tight text-ink tabular">
                                            <span data-count-to="4250000">4 250 000</span> <span class="text-sm font-normal text-gray-500">FCFA</span>
                                        </p>
                                    </div>
                                    <span class="badge-success">92 % recouvré</span>
                                </div>

                                <div class="mt-5 flex h-28 items-end gap-2.5">
                                    @foreach ([46, 58, 52, 71, 66, 88] as $i => $h)
                                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                                            <div class="hero-bar w-full rounded-t-md {{ $i === 5 ? 'bg-brand-600' : 'bg-brand-200' }}" style="--h: {{ $h }}%; --i: {{ $i }}"></div>
                                            <span class="text-[10px] text-gray-400">{{ ['Juin', 'Juil', 'Août', 'Sept', 'Oct', 'Nov'][$i] }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-5 divide-y divide-gray-200/70 rounded-lg border border-gray-200/70 bg-white">
                                    @foreach ([
                                        ['KA', 'Koné Awa', 'Villa 4 p. · Riviera 3', 'Réglé', 'badge-success'],
                                        ['TY', 'Traoré Yao', 'Studio · Marcory', 'Acompte', 'badge-warning'],
                                        ['BM', 'Bamba Mariam', 'Bureau · Plateau', 'Réglé', 'badge-success'],
                                    ] as $i => [$ini, $nom, $bien, $etat, $badge])
                                        <div class="hero-row flex items-center gap-3 px-3 py-2.5" style="--i: {{ $i }}">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-100 text-[10px] font-semibold text-gray-600">{{ $ini }}</span>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-xs font-medium text-gray-900">{{ $nom }}</p>
                                                <p class="truncate text-[11px] text-gray-500">{{ $bien }}</p>
                                            </div>
                                            <span class="{{ $badge }}">{{ $etat }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="hero-receipt absolute -bottom-10 -left-8 hidden w-56 rounded-xl border border-gray-200 bg-white p-4 shadow-lift sm:block">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <i class="fa-solid fa-file-pdf text-sm"></i>
                            </span>
                            <div>
                                <p class="text-xs font-medium text-gray-900">Quittance générée</p>
                                <p class="font-mono text-[11px] text-gray-500">QUI-{{ now()->year }}-0142</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ─────────────────── Bandeau ─────────────────── --}}
        <section class="mt-28 border-y border-gray-200/80 bg-white/50">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 px-5 py-6 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-8" data-reveal>
                <p>Pensé pour le marché ivoirien</p>
                <p class="flex flex-wrap gap-x-6 gap-y-1 text-gray-700">
                    <span>Cocody</span><span>Plateau</span><span>Marcory</span><span>Yopougon</span><span>Bingerville</span><span>Grand-Bassam</span>
                </p>
            </div>
        </section>

        {{-- ─────────────────── Fonctionnalités ─────────────────── --}}
        <section id="fonctionnalites" class="scroll-mt-20 py-28">
            <div class="mx-auto grid max-w-6xl grid-cols-1 gap-14 px-5 sm:px-8 lg:grid-cols-[0.8fr_1.2fr] [&>*]:min-w-0">
                <div class="lg:sticky lg:top-28 lg:self-start" data-reveal>
                    <p class="text-sm font-medium text-brand-700">Le cycle locatif complet</p>
                    <h2 class="mt-3 font-display text-4xl leading-tight tracking-[-0.01em] text-ink sm:text-[44px]">Un outil, du premier bien à la dernière quittance.</h2>
                    <p class="mt-5 max-w-sm leading-relaxed text-gray-600">Chaque module alimente le suivant : le bail rend le bien occupé, l'encaissement génère la quittance, l'incident se rattache au locataire en place.</p>
                </div>

                <ol class="divide-y divide-gray-200 border-y border-gray-200" data-reveal-group="90">
                    @foreach ([
                        ['01', 'Patrimoine', "Villas, appartements, studios, bureaux, magasins et terrains, avec photos, équipements et coordonnées du propriétaire. Le statut d'occupation suit automatiquement les baux.", 'fa-building'],
                        ['02', 'Baux', "Durée, caution, frais d'agence, jour d'échéance, conditions particulières. Contrat PDF prêt à signer, reconduction tacite gérée chaque nuit.", 'fa-file-signature'],
                        ['03', 'Loyers', "Encaissez un mois, plusieurs mois d'avance ou un acompte. Le reste dû est suivi jusqu'au solde, et le tableau de bord signale les impayés.", 'fa-receipt'],
                        ['04', 'Maintenance', "Signalez une panne, fixez sa priorité, notez le prestataire et le coût. Chaque changement de statut est inscrit dans l'historique.", 'fa-screwdriver-wrench'],
                    ] as [$num, $titre, $texte, $icon])
                        <li class="group grid grid-cols-[3rem_1fr] gap-4 py-8 sm:grid-cols-[4rem_1fr_auto]" data-reveal>
                            <span class="font-mono text-sm text-gray-400">{{ $num }}</span>
                            <div>
                                <h3 class="text-xl font-semibold text-gray-900">{{ $titre }}</h3>
                                <p class="mt-2 max-w-lg leading-relaxed text-gray-600">{{ $texte }}</p>
                            </div>
                            <span class="hidden h-11 w-11 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 transition-all duration-300 group-hover:-translate-y-0.5 group-hover:border-brand-200 group-hover:text-brand-700 sm:flex">
                                <i class="fa-solid {{ $icon }} text-sm"></i>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- ─────────────────── Fonctionnement ─────────────────── --}}
        <section id="fonctionnement" class="scroll-mt-20 bg-white py-28">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="max-w-2xl" data-reveal>
                    <p class="text-sm font-medium text-brand-700">Fonctionnement</p>
                    <h2 class="mt-3 font-display text-4xl leading-tight text-ink sm:text-[44px]">Quatre gestes pour mettre un bien en location.</h2>
                </div>

                <div class="relative mt-16" data-reveal-group="140">
                    <div class="steps-line absolute left-0 right-0 top-5 hidden h-px bg-gray-200 lg:block" data-reveal></div>
                    <ol class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            ['Ajoutez le bien', 'Adresse, commune, loyer, caution et photos.'],
                            ['Ouvrez le dossier', "Identité, pièce, employeur et contact d'urgence du locataire."],
                            ['Signez le bail', 'Le premier loyer est encaissé, le bien passe en « occupé ».'],
                            ['Encaissez', 'Mois après mois, avec quittance à chaque loyer soldé.'],
                        ] as $i => [$titre, $texte])
                            <li class="relative" data-reveal>
                                <span class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 bg-white font-mono text-sm text-gray-700">{{ $i + 1 }}</span>
                                <h3 class="mt-5 text-lg font-semibold text-gray-900">{{ $titre }}</h3>
                                <p class="mt-2 leading-relaxed text-gray-600">{{ $texte }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        {{-- ─────────────────── Quittances ─────────────────── --}}
        <section id="quittances" class="relative scroll-mt-20 overflow-hidden bg-ink py-28 text-white">
            <div class="absolute inset-0 bg-grain opacity-60"></div>
            <div class="relative mx-auto grid max-w-6xl grid-cols-1 items-center gap-16 px-5 sm:px-8 lg:grid-cols-2 [&>*]:min-w-0">
                <div class="order-2 lg:order-1" data-reveal>
                    <div class="receipt-sheet relative mx-auto max-w-sm rounded-xl bg-paper p-7 text-gray-800">
                        <div class="flex items-start justify-between border-b border-dashed border-gray-300 pb-4">
                            <div>
                                <p class="font-display text-2xl text-ink">Quittance de loyer</p>
                                <p class="mt-1 font-mono text-xs text-gray-500">N° QUI-{{ now()->year }}-0142</p>
                            </div>
                            <x-brand.mark class="h-8 w-8 text-ink" />
                        </div>
                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">Locataire</dt><dd class="text-right">Mme Koné Awa</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">Bien</dt><dd class="text-right">Villa 4 pièces, Riviera 3</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">Période</dt><dd class="text-right">Novembre {{ now()->year }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">Mode</dt><dd class="text-right">Mobile Money</dd></div>
                            <div class="flex justify-between gap-4 border-t border-gray-200 pt-3 text-base font-semibold"><dt>Montant reçu</dt><dd class="tabular">350 000 FCFA</dd></div>
                        </dl>
                        <span class="receipt-stamp absolute bottom-20 right-6 rounded-md border-2 border-ochre-500 px-3 py-1 text-sm font-semibold uppercase tracking-[0.16em] text-ochre-500">Réglé</span>
                    </div>
                </div>

                <div class="order-1 lg:order-2" data-reveal>
                    <p class="text-sm font-medium text-ochre-300">Quittances</p>
                    <h2 class="mt-3 font-display text-4xl leading-tight sm:text-[44px]">Une quittance pour chaque loyer soldé.</h2>
                    <p class="mt-5 max-w-md leading-relaxed text-gray-400">Dès qu'un loyer est entièrement réglé, sa quittance est numérotée et téléchargeable en PDF. Tant qu'il reste un solde, l'acompte est suivi sans qu'aucune quittance ne soit émise.</p>
                    <ul class="mt-8 space-y-4 text-sm text-gray-300">
                        @foreach ([
                            'Numérotation annuelle continue, sans doublon',
                            'Acomptes et compléments rattachés au même mois',
                            "Paiement de plusieurs mois d'avance en une opération",
                        ] as $point)
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-check mt-1 text-xs text-brand-300"></i>
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- ─────────────────── Confidentialité ─────────────────── --}}
        <section class="py-28">
            <div class="mx-auto grid max-w-6xl gap-10 px-5 sm:px-8 md:grid-cols-3" data-reveal-group="100">
                @foreach ([
                    ['fa-lock', 'Portefeuilles cloisonnés', "Chaque gestionnaire n'accède qu'à ses propres biens, locataires et encaissements."],
                    ['fa-user-shield', 'Comptes administrés', 'Un administrateur active, suspend ou attribue les rôles des comptes de la plateforme.'],
                    ['fa-clock-rotate-left', 'Historique conservé', "Les dossiers archivés restent consultables : rien n'est effacé par erreur."],
                ] as [$icon, $titre, $texte])
                    <div data-reveal>
                        <i class="fa-solid {{ $icon }} text-brand-700"></i>
                        <h3 class="mt-4 text-lg font-semibold text-gray-900">{{ $titre }}</h3>
                        <p class="mt-2 leading-relaxed text-gray-600">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ─────────────────── Appel à l'action ─────────────────── --}}
        <section class="px-5 pb-28 sm:px-8">
            <div class="relative mx-auto max-w-6xl overflow-hidden rounded-2xl bg-brand-800 px-8 py-16 text-center sm:px-16" data-reveal>
                <div class="hero-plan pointer-events-none absolute inset-0 opacity-30"></div>
                <h2 class="relative mx-auto max-w-2xl font-display text-4xl leading-tight text-white sm:text-[44px]">Votre registre locatif, prêt en quelques minutes.</h2>
                <p class="relative mx-auto mt-4 max-w-lg text-brand-100">Créez votre espace, ajoutez un premier bien et encaissez votre premier loyer aujourd'hui.</p>
                <div class="relative mt-9 flex flex-wrap justify-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn bg-white px-5 py-3 text-ink hover:bg-paper">Ouvrir mon espace</a>
                    @else
                        <a href="{{ route('register') }}" class="btn bg-white px-5 py-3 text-ink hover:bg-paper">Créer mon espace</a>
                        <a href="{{ route('login') }}" class="btn border border-white/25 px-5 py-3 text-white hover:bg-white/10">Se connecter</a>
                    @endauth
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-gray-200">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-10 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <x-brand.logo />
            <p>© {{ now()->year }} ImmoGestion · Gestion locative à Abidjan</p>
        </div>
    </footer>
</body>

</html>
