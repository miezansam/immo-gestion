@extends('layouts.app')

@section('title', $incident->numero)

@php
    $R = \App\Support\Referentiel::class;
    $prioriteBadge = ['basse' => 'badge-neutral', 'moyenne' => 'badge-info', 'haute' => 'badge-warning', 'urgente' => 'badge-danger'];
    $fcfa = fn ($v) => $v !== null ? number_format((float) $v, 0, ',', ' ') . ' FCFA' : '—';
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">

    <a href="{{ route('incidents.index') }}" class="group mb-6 inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-900">
        <i class="fa-solid fa-arrow-left text-xs transition-transform group-hover:-translate-x-0.5"></i> Maintenance
    </a>

    <div class="page-header">
        <div>
            <p class="page-eyebrow font-mono">{{ $incident->numero }}</p>
            <h1 class="page-title">{{ $incident->titre }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="{{ $prioriteBadge[$incident->priorite] ?? 'badge-neutral' }}">Priorité {{ mb_strtolower($incident->priorite_libelle) }}</span>
                <span class="badge-neutral">{{ $incident->statut_libelle }}</span>
                <span class="badge-neutral">{{ $incident->categorie_libelle }}</span>
            </div>
        </div>
        <form method="POST" action="{{ route('incidents.destroy', $incident) }}" data-confirm="L'incident {{ $incident->numero }} et son historique seront supprimés." data-confirm-title="Supprimer l'incident ?" data-confirm-button="Supprimer" data-confirm-danger>
            @csrf @method('DELETE')
            <button type="submit" class="btn-ghost text-red-700 hover:bg-red-50 hover:text-red-800"><i class="fa-regular fa-trash-can text-xs"></i> Supprimer</button>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Description</h2></div>
                <div class="card-body">
                    <p class="whitespace-pre-line leading-relaxed text-gray-700">{{ $incident->description }}</p>
                    @if ($incident->travaux_effectues)
                        <div class="mt-6 rounded-lg bg-brand-50 p-4">
                            <p class="text-xs font-medium text-brand-800">Travaux effectués</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-brand-900">{{ $incident->travaux_effectues }}</p>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Suivi --}}
            <section class="card">
                <div class="card-header"><h2 class="card-title">Mettre à jour le suivi</h2></div>
                <form method="POST" action="{{ route('incidents.update', $incident) }}" class="card-body space-y-5">
                    @csrf @method('PUT')
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="statut" class="field-label">Statut</label>
                            <select id="statut" name="statut" class="field-input">
                                @foreach ($R::STATUTS_INCIDENT as $cle => $libelle)
                                    <option value="{{ $cle }}" @selected(old('statut', $incident->statut) === $cle)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="priorite" class="field-label">Priorité</label>
                            <select id="priorite" name="priorite" class="field-input">
                                @foreach ($R::PRIORITES_INCIDENT as $cle => $libelle)
                                    <option value="{{ $cle }}" @selected(old('priorite', $incident->priorite) === $cle)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="prestataire_nom" class="field-label">Prestataire</label>
                            <input id="prestataire_nom" name="prestataire_nom" type="text" value="{{ old('prestataire_nom', $incident->prestataire_nom) }}" class="field-input">
                        </div>
                        <div>
                            <label for="prestataire_telephone" class="field-label">Téléphone du prestataire</label>
                            <input id="prestataire_telephone" name="prestataire_telephone" type="tel" value="{{ old('prestataire_telephone', $incident->prestataire_telephone) }}" class="field-input">
                        </div>
                        <div>
                            <label for="date_intervention" class="field-label">Date d'intervention</label>
                            <input id="date_intervention" name="date_intervention" type="date" value="{{ old('date_intervention', $incident->date_intervention?->format('Y-m-d')) }}" class="field-input">
                        </div>
                        <div>
                            <label for="charge_par" class="field-label">À la charge de</label>
                            <select id="charge_par" name="charge_par" class="field-input">
                                <option value="">Non défini</option>
                                @foreach (['proprietaire' => 'Propriétaire', 'locataire' => 'Locataire', 'agence' => 'Agence'] as $cle => $libelle)
                                    <option value="{{ $cle }}" @selected(old('charge_par', $incident->charge_par) === $cle)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="cout_estime" class="field-label">Coût estimé (FCFA)</label>
                            <input id="cout_estime" name="cout_estime" type="number" min="0" step="500" value="{{ old('cout_estime', $incident->cout_estime !== null ? (int) $incident->cout_estime : '') }}" class="field-input">
                        </div>
                        <div>
                            <label for="cout_reel" class="field-label">Coût réel (FCFA)</label>
                            <input id="cout_reel" name="cout_reel" type="number" min="0" step="500" value="{{ old('cout_reel', $incident->cout_reel !== null ? (int) $incident->cout_reel : '') }}" class="field-input">
                        </div>
                    </div>
                    <div>
                        <label for="travaux_effectues" class="field-label">Travaux effectués</label>
                        <textarea id="travaux_effectues" name="travaux_effectues" rows="3" class="field-input">{{ old('travaux_effectues', $incident->travaux_effectues) }}</textarea>
                    </div>
                    <div>
                        <label for="commentaire" class="field-label">Note pour l'historique <span class="font-normal text-gray-400">(facultatif)</span></label>
                        <input id="commentaire" name="commentaire" type="text" class="field-input" placeholder="Ex. : devis validé par le propriétaire">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Enregistrer le suivi</button>
                    </div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Informations</h2></div>
                <dl class="divide-y divide-gray-100 text-sm">
                    @foreach ([
                        'Bien' => $incident->bien ? '<a class="text-brand-700 hover:underline" href="' . route('biens.show', $incident->bien) . '">' . e($incident->bien->titre) . '</a>' : '—',
                        'Locataire' => $incident->locataire ? '<a class="text-brand-700 hover:underline" href="' . route('locataires.show', $incident->locataire) . '">' . e($incident->locataire->nom_complet) . '</a>' : '—',
                        'Signalé le' => e($incident->date_signalement->format('d/m/Y à H:i')),
                        'Résolu le' => e($incident->date_resolution?->format('d/m/Y') ?? '—'),
                        'Délai' => e($incident->delai_resolution . ' jour(s)'),
                        'Coût estimé' => e($fcfa($incident->cout_estime)),
                        'Coût réel' => e($fcfa($incident->cout_reel)),
                    ] as $label => $valeur)
                        <div class="flex justify-between gap-4 px-6 py-3">
                            <dt class="text-gray-500">{{ $label }}</dt>
                            <dd class="text-right text-gray-900">{!! $valeur !!}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="card-title">Historique</h2></div>
                <ol class="card-body space-y-5">
                    @forelse (array_reverse($incident->historique ?? []) as $entree)
                        <li class="relative pl-5">
                            <span class="absolute left-0 top-1.5 h-2 w-2 rounded-full bg-brand-500"></span>
                            <p class="text-sm text-gray-900">{{ $entree['message'] }}</p>
                            @if (!empty($entree['details']))
                                <p class="mt-0.5 text-sm text-gray-600">{{ $entree['details'] }}</p>
                            @endif
                            <p class="mt-0.5 text-xs text-gray-500">{{ \Carbon\Carbon::parse($entree['date'])->format('d/m/Y H:i') }} · {{ $entree['utilisateur'] }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Aucun événement enregistré.</li>
                    @endforelse
                </ol>
            </section>
        </aside>
    </div>
</div>
@endsection
