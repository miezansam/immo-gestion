@extends('layouts.app')

@section('title', 'Comptes')

@php
    $filtres = [
        ['libelle' => 'Tous', 'params' => [], 'n' => $compteurs['tous']],
        ['libelle' => 'Administrateurs', 'params' => ['role' => 'admin'], 'n' => $compteurs['admin']],
        ['libelle' => 'Gestionnaires', 'params' => ['role' => 'gestionnaire'], 'n' => $compteurs['gestionnaire']],
        ['libelle' => 'Désactivés', 'params' => ['statut' => 'inactif'], 'n' => $compteurs['inactif']],
    ];
    $filtreActif = fn ($params) => request('role') === ($params['role'] ?? null) && request('statut') === ($params['statut'] ?? null);
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">

    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administration</p>
            <h1 class="page-title">Comptes</h1>
            <p class="page-subtitle">Gestionnaires et administrateurs de la plateforme.</p>
        </div>
        <button type="button" onclick="openModal('nouveau-compte')" class="btn-primary">
            <i class="fa-solid fa-user-plus text-xs"></i> Créer un compte
        </button>
    </div>

    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav class="flex gap-1 overflow-x-auto rounded-lg border border-gray-200 bg-white p-1" aria-label="Filtrer les comptes">
            @foreach ($filtres as $f)
                @php($actif = $filtreActif($f['params']))
                <a href="{{ route('admin.utilisateurs', array_filter($f['params'] + ['search' => request('search')])) }}"
                    class="flex items-center gap-2 whitespace-nowrap rounded-md px-3 py-1.5 text-sm transition-colors {{ $actif ? 'bg-ink text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                    {{ $f['libelle'] }}
                    <span class="tabular text-xs {{ $actif ? 'text-gray-300' : 'text-gray-400' }}">{{ $f['n'] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="relative w-full lg:w-80">
            @foreach (['role', 'statut'] as $cle)
                @if (request($cle))<input type="hidden" name="{{ $cle }}" value="{{ request($cle) }}">@endif
            @endforeach
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Nom, e-mail, téléphone…" class="field-input pl-9">
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($utilisateurs->isEmpty())
            <div class="px-6 py-20 text-center">
                <p class="font-medium text-gray-900">Aucun compte ne correspond</p>
                <p class="mt-1 text-sm text-gray-500">Modifiez la recherche ou le filtre.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Compte</th>
                            <th>Rôle</th>
                            <th class="text-right">Portefeuille</th>
                            <th>Dernière activité</th>
                            <th>Statut</th>
                            <th class="text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($utilisateurs as $u)
                            @php($moi = $u->is(Auth::user()))
                            <tr class="{{ $u->actif ? '' : 'bg-gray-50/60' }}">
                                <td>
                                    <a href="{{ route('admin.utilisateurs.show', $u) }}" class="group flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $u->isAdmin() ? 'bg-ink text-white' : 'bg-brand-100 text-brand-800' }} {{ $u->actif ? '' : 'opacity-50' }}">
                                            {{ mb_strtoupper(mb_substr($u->prenoms, 0, 1) . mb_substr($u->nom, 0, 1)) }}
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-gray-900 group-hover:text-brand-700">
                                                {{ $u->prenoms }} {{ $u->nom }}
                                                @if ($moi)<span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-normal text-gray-600">Vous</span>@endif
                                            </span>
                                            <span class="block truncate text-xs text-gray-500">{{ $u->email }}{{ $u->telephone ? ' · ' . $u->telephone : '' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    <span class="{{ $u->isAdmin() ? 'badge-neutral bg-ink text-white ring-ink' : 'badge-neutral' }}">{{ $u->isAdmin() ? 'Administrateur' : 'Gestionnaire' }}</span>
                                </td>
                                <td class="text-right text-sm tabular text-gray-700">
                                    {{ $u->biens_count }} <span class="text-gray-400">biens</span> ·
                                    {{ $u->baux_actifs_count }} <span class="text-gray-400">baux</span>
                                </td>
                                <td class="text-sm text-gray-600">
                                    @if ($u->last_login)
                                        <span title="{{ $u->last_login->format('d/m/Y H:i') }}">{{ $u->last_login->locale('fr')->diffForHumans() }}</span>
                                    @else
                                        <span class="text-gray-400">Jamais connecté</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($u->actif)
                                        <span class="badge-success"><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>Actif</span>
                                    @else
                                        <span class="badge-neutral" title="{{ $u->deactivated_at ? 'Désactivé le ' . $u->deactivated_at->format('d/m/Y') . ($u->deactivatedBy ? ' par ' . $u->deactivatedBy->nom_complet : '') : '' }}">Désactivé</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-0.5">
                                        <a href="{{ route('admin.utilisateurs.show', $u) }}" class="btn-icon" title="Voir le compte" aria-label="Voir le compte"><i class="fa-regular fa-eye text-sm"></i></a>
                                        @unless ($moi)
                                            <form method="POST" action="{{ route('admin.utilisateurs.changeRole', $u) }}"
                                                data-confirm="{{ $u->isAdmin() ? 'Il perdra l\'accès à l\'administration.' : 'Il aura accès à l\'administration de la plateforme.' }}"
                                                data-confirm-title="{{ $u->isAdmin() ? 'Repasser ' . $u->prenoms . ' gestionnaire ?' : 'Nommer ' . $u->prenoms . ' administrateur ?' }}"
                                                data-confirm-button="Confirmer">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn-icon" title="{{ $u->isAdmin() ? 'Repasser gestionnaire' : 'Nommer administrateur' }}" aria-label="Changer le rôle">
                                                    <i class="fa-solid {{ $u->isAdmin() ? 'fa-user-minus' : 'fa-user-shield' }} text-sm"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.utilisateurs.toggle', $u) }}"
                                                data-confirm="{{ $u->actif ? 'Il ne pourra plus se connecter. Ses données sont conservées.' : 'Il pourra de nouveau se connecter.' }}"
                                                data-confirm-title="{{ $u->actif ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?' }}"
                                                data-confirm-button="{{ $u->actif ? 'Désactiver' : 'Réactiver' }}" @if ($u->actif) data-confirm-danger @endif>
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn-icon {{ $u->actif ? 'hover:text-red-700' : 'hover:text-brand-700' }}" title="{{ $u->actif ? 'Désactiver' : 'Réactiver' }}" aria-label="{{ $u->actif ? 'Désactiver' : 'Réactiver' }}">
                                                    <i class="fa-solid {{ $u->actif ? 'fa-user-lock' : 'fa-user-check' }} text-sm"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-6">{{ $utilisateurs->links() }}</div>
</div>

<x-ui.form-modal name="nouveau-compte" title="Créer un compte" icon="fa-user-plus"
    description="Un mot de passe provisoire sera généré et affiché une seule fois."
    :action="route('admin.utilisateurs.store')" submit="Créer le compte" size="sm:max-w-lg">
    <div class="space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Nom" for="cpt_nom" error="nom" required>
                <input id="cpt_nom" name="nom" type="text" value="{{ old('nom') }}" class="field-input uppercase placeholder:normal-case" required autocomplete="off">
            </x-ui.field>
            <x-ui.field label="Prénoms" for="cpt_prenoms" error="prenoms" required>
                <input id="cpt_prenoms" name="prenoms" type="text" value="{{ old('prenoms') }}" class="field-input" required autocomplete="off">
            </x-ui.field>
        </div>
        <x-ui.field label="Adresse e-mail" for="cpt_email" error="email" required hint="Servira d'identifiant de connexion.">
            <input id="cpt_email" name="email" type="email" value="{{ old('email') }}" class="field-input" required autocomplete="off">
        </x-ui.field>
        <x-ui.field label="Téléphone" for="cpt_tel" error="telephone" optional>
            <input id="cpt_tel" name="telephone" type="tel" value="{{ old('telephone') }}" class="field-input" placeholder="07 08 09 10 11">
        </x-ui.field>
        <fieldset>
            <legend class="field-label">Rôle <span class="text-red-600">*</span></legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (['gestionnaire' => ['Gestionnaire', 'Gère son propre portefeuille.'], 'admin' => ['Administrateur', 'Gère aussi les comptes de la plateforme.']] as $cle => [$libelle, $aide])
                    <label>
                        <input type="radio" name="role" value="{{ $cle }}" class="peer sr-only" @checked(old('role', 'gestionnaire') === $cle) required>
                        <span class="choice-card flex-col items-start gap-0.5">
                            <span class="font-medium text-gray-900">{{ $libelle }}</span>
                            <span class="text-xs text-gray-500">{{ $aide }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </div>
</x-ui.form-modal>
@endsection
