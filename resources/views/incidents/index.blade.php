@extends('layouts.app')

@section('title', 'Maintenance')

@php
    $filtres = ['ouverts' => 'Ouverts', 'nouveau' => 'Nouveaux', 'en_cours' => 'En cours', 'resolu' => 'Résolus', 'tous' => 'Tous'];
    $ouverts = collect(['nouveau', 'en_attente', 'en_cours', 'reporte'])->sum(fn ($s) => $compteurs[$s] ?? 0);
    $prioriteBadge = ['basse' => 'badge-neutral', 'moyenne' => 'badge-info', 'haute' => 'badge-warning', 'urgente' => 'badge-danger'];
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">

    <div class="page-header">
        <div>
            <p class="page-eyebrow">Gestion</p>
            <h1 class="page-title">Maintenance</h1>
            <p class="page-subtitle">Pannes et interventions sur vos biens, classées par priorité.</p>
        </div>
        <button type="button" class="btn-primary" onclick="openModal('nouvel-incident')" @disabled($biens->isEmpty())>
            <i class="fa-solid fa-plus text-xs"></i> Signaler un incident
        </button>
    </div>

    {{-- Filtres --}}
    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav class="flex gap-1 overflow-x-auto rounded-lg border border-gray-200 bg-white p-1" aria-label="Filtrer par statut">
            @foreach ($filtres as $cle => $libelle)
                @php($n = $cle === 'ouverts' ? $ouverts : ($cle === 'tous' ? $compteurs->sum() : ($compteurs[$cle] ?? 0)))
                <a href="{{ route('incidents.index', array_filter(['statut' => $cle, 'search' => request('search')])) }}"
                    class="flex items-center gap-2 whitespace-nowrap rounded-md px-3 py-1.5 text-sm transition-colors {{ $statut === $cle ? 'bg-ink text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                    {{ $libelle }}
                    <span class="tabular text-xs {{ $statut === $cle ? 'text-gray-300' : 'text-gray-400' }}">{{ $n }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="relative w-full lg:w-80">
            <input type="hidden" name="statut" value="{{ $statut }}">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="N°, titre, bien…" class="field-input pl-9">
        </form>
    </div>

    {{-- Liste --}}
    <div class="card overflow-hidden">
        @if ($incidents->isEmpty())
            <div class="px-6 py-20 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                <p class="mt-4 font-medium text-gray-900">Aucun incident dans cette vue</p>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($biens->isEmpty())
                        Ajoutez d'abord un bien pour pouvoir y rattacher un incident.
                    @else
                        Signalez une panne dès qu'un locataire vous la remonte.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Incident</th>
                            <th>Bien</th>
                            <th>Priorité</th>
                            <th>Statut</th>
                            <th class="text-right">Signalé</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($incidents as $incident)
                            <tr class="cursor-pointer" onclick="window.location='{{ route('incidents.show', $incident) }}'">
                                <td>
                                    <a href="{{ route('incidents.show', $incident) }}" class="font-medium text-gray-900 hover:text-brand-700">{{ $incident->titre }}</a>
                                    <p class="text-xs text-gray-500"><span class="font-mono">{{ $incident->numero }}</span> · {{ $incident->categorie_libelle }}</p>
                                </td>
                                <td>
                                    <p class="text-gray-900">{{ $incident->bien?->titre }}</p>
                                    <p class="text-xs text-gray-500">{{ $incident->bien?->commune }}{{ $incident->locataire ? ' · ' . $incident->locataire->nom : '' }}</p>
                                </td>
                                <td><span class="{{ $prioriteBadge[$incident->priorite] ?? 'badge-neutral' }}">{{ $incident->priorite_libelle }}</span></td>
                                <td><span class="badge-neutral">{{ $incident->statut_libelle }}</span></td>
                                <td class="text-right text-gray-600">
                                    {{ $incident->date_signalement->format('d/m/Y') }}
                                    <p class="text-xs text-gray-400">{{ $incident->date_signalement->locale('fr')->diffForHumans() }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-6">{{ $incidents->links() }}</div>

    <x-ui.form-modal name="nouvel-incident" title="Signaler un incident" description="Le locataire en place est rattaché automatiquement."
        icon="fa-screwdriver-wrench" :action="route('incidents.store')" submit="Enregistrer l'incident" size="sm:max-w-xl">
        <div class="space-y-5">
            <x-ui.field label="Bien concerné" for="inc_bien" error="bien_id" required>
                <select id="inc_bien" name="bien_id" class="field-input" required>
                    <option value="">Choisir un bien</option>
                    @foreach ($biens as $bien)
                        <option value="{{ $bien->id }}" @selected(old('bien_id', request('bien')) == $bien->id)>{{ $bien->titre }} · {{ $bien->commune }}{{ $bien->contratActif ? ' (loué)' : '' }}</option>
                    @endforeach
                </select>
            </x-ui.field>

            <x-ui.field label="Intitulé" for="inc_titre" error="titre" required>
                <input id="inc_titre" name="titre" type="text" value="{{ old('titre') }}" class="field-input" placeholder="Fuite sous l'évier de la cuisine" required maxlength="255">
            </x-ui.field>

            <fieldset>
                <legend class="field-label">Priorité <span class="text-red-600">*</span></legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (['basse' => 'bg-gray-400', 'moyenne' => 'bg-brand-500', 'haute' => 'bg-ochre-400', 'urgente' => 'bg-red-500'] as $cle => $pastille)
                        <label>
                            <input type="radio" name="priorite" value="{{ $cle }}" class="peer sr-only" @checked(old('priorite', 'moyenne') === $cle) required>
                            <span class="choice-card justify-center"><span class="h-2 w-2 rounded-full {{ $pastille }}"></span>{{ \App\Support\Referentiel::PRIORITES_INCIDENT[$cle] }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <x-ui.field label="Catégorie" for="inc_categorie" error="categorie" required>
                <select id="inc_categorie" name="categorie" class="field-input" required>
                    @foreach (\App\Support\Referentiel::CATEGORIES_INCIDENT as $cle => $libelle)
                        <option value="{{ $cle }}" @selected(old('categorie') === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </x-ui.field>

            <x-ui.field label="Description" for="inc_description" error="description" required>
                <textarea id="inc_description" name="description" rows="4" class="field-input" placeholder="Ce qui a été constaté, depuis quand, par qui…" required>{{ old('description') }}</textarea>
            </x-ui.field>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Prestataire" for="inc_presta" error="prestataire_nom" optional>
                    <input id="inc_presta" name="prestataire_nom" type="text" value="{{ old('prestataire_nom') }}" class="field-input">
                </x-ui.field>
                <x-ui.field label="Téléphone" for="inc_presta_tel" error="prestataire_telephone" optional>
                    <input id="inc_presta_tel" name="prestataire_telephone" type="tel" value="{{ old('prestataire_telephone') }}" class="field-input">
                </x-ui.field>
            </div>

            <x-ui.field label="Coût estimé" for="inc_cout" error="cout_estime" optional>
                <x-ui.money name="cout_estime" id="inc_cout" />
            </x-ui.field>
        </div>
    </x-ui.form-modal>
</div>
@endsection
