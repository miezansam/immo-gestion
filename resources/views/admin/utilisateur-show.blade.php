@extends('layouts.app')

@section('title', $user->prenoms . ' ' . $user->nom)

@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $moi = $user->is(Auth::user());
    $identifiants = session('identifiants');
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">

    <a href="{{ route('admin.utilisateurs') }}" class="group mb-6 inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-900">
        <i class="fa-solid fa-arrow-left text-xs transition-transform group-hover:-translate-x-0.5"></i> Comptes
    </a>

    {{-- Identifiants du compte tout juste créé --}}
    @if ($identifiants)
        <div class="mb-6 rounded-xl border border-ochre-200 bg-ochre-50 p-5" x-data="{ copie: false }">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-medium text-ochre-800"><i class="fa-solid fa-key mr-1.5 text-xs"></i> Identifiants provisoires</p>
                    <p class="mt-0.5 text-sm text-ochre-800/80">Transmettez-les à {{ $user->prenoms }}. Ce mot de passe ne sera plus affiché ; il pourra le changer dans ses paramètres.</p>
                </div>
                <button type="button" class="btn-secondary shrink-0"
                    @click="navigator.clipboard.writeText(@js("Adresse : " . url('/login') . "\nE-mail : {$identifiants['email']}\nMot de passe : {$identifiants['mot_de_passe']}")); copie = true; setTimeout(() => copie = false, 2000)">
                    <i class="fa-regular text-xs" :class="copie ? 'fa-circle-check' : 'fa-copy'"></i>
                    <span x-text="copie ? 'Copié' : 'Copier'"></span>
                </button>
            </div>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-white px-4 py-3 ring-1 ring-ochre-200">
                    <dt class="text-xs text-gray-500">E-mail</dt>
                    <dd class="mt-0.5 font-mono text-sm text-gray-900">{{ $identifiants['email'] }}</dd>
                </div>
                <div class="rounded-lg bg-white px-4 py-3 ring-1 ring-ochre-200">
                    <dt class="text-xs text-gray-500">Mot de passe provisoire</dt>
                    <dd class="mt-0.5 font-mono text-sm tracking-wide text-gray-900">{{ $identifiants['mot_de_passe'] }}</dd>
                </div>
            </dl>
        </div>
    @endif

    {{-- En-tête --}}
    <div class="card p-6">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full text-lg font-semibold {{ $user->isAdmin() ? 'bg-ink text-white' : 'bg-brand-100 text-brand-800' }}">
                    {{ mb_strtoupper(mb_substr($user->prenoms, 0, 1) . mb_substr($user->nom, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold tracking-tight text-gray-900">
                        {{ $user->prenoms }} {{ $user->nom }}
                        @if ($moi)<span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 align-middle text-xs font-normal text-gray-600">Vous</span>@endif
                    </h1>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span class="{{ $user->isAdmin() ? 'badge-neutral bg-ink text-white ring-ink' : 'badge-neutral' }}">{{ $user->isAdmin() ? 'Administrateur' : 'Gestionnaire' }}</span>
                        @if ($user->actif)
                            <span class="badge-success"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>Actif</span>
                        @else
                            <span class="badge-danger">Désactivé</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm text-gray-500">
                        <a href="mailto:{{ $user->email }}" class="hover:text-gray-900">{{ $user->email }}</a>
                        @if ($user->telephone) · <a href="tel:{{ $user->telephone }}" class="hover:text-gray-900">{{ $user->telephone }}</a>@endif
                    </p>
                </div>
            </div>

            @unless ($moi)
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.utilisateurs.reset', $user) }}"
                        data-confirm="Un e-mail avec un lien pour choisir un nouveau mot de passe sera envoyé à {{ $user->email }}."
                        data-confirm-title="Réinitialiser le mot de passe ?" data-confirm-button="Envoyer le lien">
                        @csrf
                        <button type="submit" class="btn-secondary"><i class="fa-solid fa-key text-xs"></i> Réinitialiser le mot de passe</button>
                    </form>
                    <form method="POST" action="{{ route('admin.utilisateurs.changeRole', $user) }}"
                        data-confirm="{{ $user->isAdmin() ? 'Il perdra l\'accès à l\'administration.' : 'Il aura accès à l\'administration de la plateforme.' }}"
                        data-confirm-title="{{ $user->isAdmin() ? 'Repasser gestionnaire ?' : 'Nommer administrateur ?' }}" data-confirm-button="Confirmer">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn-secondary">
                            <i class="fa-solid {{ $user->isAdmin() ? 'fa-user-minus' : 'fa-user-shield' }} text-xs"></i>
                            {{ $user->isAdmin() ? 'Repasser gestionnaire' : 'Nommer administrateur' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.utilisateurs.toggle', $user) }}"
                        data-confirm="{{ $user->actif ? 'Il sera déconnecté et ne pourra plus se connecter. Ses données sont conservées.' : 'Il pourra de nouveau se connecter.' }}"
                        data-confirm-title="{{ $user->actif ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?' }}"
                        data-confirm-button="{{ $user->actif ? 'Désactiver' : 'Réactiver' }}" @if ($user->actif) data-confirm-danger @endif>
                        @csrf @method('PATCH')
                        <button type="submit" class="{{ $user->actif ? 'btn-secondary text-red-700 hover:border-red-200 hover:bg-red-50' : 'btn-brand' }}">
                            <i class="fa-solid {{ $user->actif ? 'fa-user-lock' : 'fa-user-check' }} text-xs"></i>
                            {{ $user->actif ? 'Désactiver' : 'Réactiver' }}
                        </button>
                    </form>
                </div>
            @endunless
        </div>

        <dl class="mt-6 grid gap-4 border-t border-gray-100 pt-5 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs text-gray-500">Inscrit le</dt>
                <dd class="mt-0.5 text-gray-900">{{ $user->created_at?->locale('fr')->translatedFormat('d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Dernière activité</dt>
                <dd class="mt-0.5 text-gray-900">{{ $user->last_login ? $user->last_login->locale('fr')->diffForHumans() : 'Jamais connecté' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">{{ $user->actif ? 'E-mail' : 'Désactivé' }}</dt>
                <dd class="mt-0.5 text-gray-900">
                    @if ($user->actif)
                        {{ $user->email_verified_at ? 'Vérifié' : 'Non vérifié' }}
                    @else
                        le {{ $user->deactivated_at?->format('d/m/Y') }}{{ $user->deactivatedBy ? ' par ' . $user->deactivatedBy->nom_complet : '' }}
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    {{-- Indicateurs --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-5">
            <p class="stat-label">Biens</p>
            <p class="stat-value">{{ $stats['biens'] }}</p>
            <p class="mt-3 text-xs text-gray-500">{{ $stats['biens_occupes'] }} loué(s) · {{ $stats['locataires'] }} locataire(s)</p>
        </div>
        <div class="card p-5">
            <p class="stat-label">Baux actifs</p>
            <p class="stat-value">{{ $stats['baux_actifs'] }}</p>
            <p class="mt-3 text-xs text-gray-500">{{ $stats['baux'] }} au total</p>
        </div>
        <div class="card p-5">
            <p class="stat-label">Loyers encaissés</p>
            <p class="stat-value">{{ $fcfa($stats['loyers']) }} <span class="text-sm font-normal text-gray-500">FCFA</span></p>
            <p class="mt-3 text-xs text-gray-500">dont {{ $fcfa($stats['loyers_mois']) }} ce mois-ci</p>
        </div>
        <div class="card p-5">
            <p class="stat-label">Incidents ouverts</p>
            <p class="stat-value">{{ $stats['incidents_ouverts'] }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2 [&>*]:min-w-0">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Biens récents</h2></div>
            <ul class="divide-y divide-gray-100">
                @forelse ($biens as $bien)
                    <li class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-900">{{ $bien->titre }}</p>
                            <p class="truncate text-xs text-gray-500">
                                <span class="font-mono">{{ $bien->reference }}</span> · {{ $bien->commune }}
                                @if ($bien->contratActif?->locataire) · {{ $bien->contratActif->locataire->nom }}@endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm tabular text-gray-900">{{ $fcfa($bien->prix_loyer) }} <span class="text-xs text-gray-500">FCFA</span></p>
                            <span class="{{ $bien->statut === 'occupe' ? 'badge-success' : 'badge-neutral' }}">{{ \App\Support\Referentiel::STATUTS_BIEN[$bien->statut] ?? $bien->statut }}</span>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-gray-500">Aucun bien enregistré.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Derniers encaissements</h2></div>
            <ul class="divide-y divide-gray-100">
                @forelse ($derniersPaiements as $p)
                    <li class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-gray-900">{{ $p->locataire?->prenoms }} {{ $p->locataire?->nom }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $p->bien?->titre }} · {{ $p->libelle_periode }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm tabular {{ $p->estAnnule() ? 'text-gray-400 line-through' : 'text-gray-900' }}">{{ $fcfa($p->montant_paye) }} <span class="text-xs text-gray-500">FCFA</span></p>
                            <p class="text-xs text-gray-500">{{ $p->date_paiement?->format('d/m/Y') }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-gray-500">Aucun encaissement.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Zone sensible --}}
    @unless ($moi)
        <section class="mt-6 rounded-xl border border-red-200 bg-white">
            <div class="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-[15px] font-semibold text-gray-900">Supprimer le compte</h2>
                    <p class="mt-0.5 text-sm text-gray-500">
                        @if ($stats['baux_actifs'])
                            Impossible tant que ce compte gère {{ $stats['baux_actifs'] }} bail(aux) en cours : désactivez-le plutôt.
                        @else
                            Le compte est retiré de la plateforme ; ses biens, baux et encaissements restent archivés.
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.utilisateurs.destroy', $user) }}"
                    data-confirm="Le compte de {{ $user->prenoms }} {{ $user->nom }} sera supprimé. Cette action ne peut pas être annulée depuis l'interface."
                    data-confirm-title="Supprimer ce compte ?" data-confirm-button="Supprimer" data-confirm-danger>
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger" @disabled($stats['baux_actifs'] > 0)><i class="fa-regular fa-trash-can text-xs"></i> Supprimer</button>
                </form>
            </div>
        </section>
    @endunless
</div>
@endsection
