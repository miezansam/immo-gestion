@extends('layouts.app')

@section('title', 'Tableau de bord')

@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $maxHisto = max(1, $historique->max('montant'));
    $repartitionLabels = \App\Support\Referentiel::STATUTS_BIEN;
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">

    {{-- En-tête --}}
    <div class="page-header mb-0">
        <div>
            <p class="page-eyebrow">{{ ucfirst(now()->locale('fr')->translatedFormat('F Y')) }}</p>
            <h1 class="page-title">Bonjour {{ Auth::user()->prenoms }}</h1>
            <p class="page-subtitle">Voici l'état de votre portefeuille aujourd'hui.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('contrats.index', ['ouvrir' => 'nouveau-bail']) }}" class="btn-secondary"><i class="fa-solid fa-file-signature text-xs"></i> Nouveau bail</a>
            <a href="{{ route('paiements.index', ['ouvrir' => 'encaissement']) }}" class="btn-primary"><i class="fa-solid fa-plus text-xs"></i> Encaisser un loyer</a>
        </div>
    </div>

    {{-- Indicateurs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" data-reveal-group="70">
        <div class="card p-5" data-reveal>
            <p class="stat-label">Encaissé ce mois</p>
            <p class="stat-value"><span data-count-to="{{ (int) $stats['encaisse_mois'] }}">{{ $fcfa($stats['encaisse_mois']) }}</span> <span class="text-sm font-normal text-gray-500">FCFA</span></p>
            <div class="mt-4">
                <div class="flex justify-between text-xs text-gray-500">
                    <span>sur {{ $fcfa($stats['attendu_mois']) }} attendus</span>
                    <span class="font-medium text-gray-700">{{ $stats['taux_recouvrement'] }} %</span>
                </div>
                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-gray-100">
                    <div class="h-full rounded-full bg-brand-600 transition-[width] duration-1000 ease-out" style="width: {{ $stats['taux_recouvrement'] }}%"></div>
                </div>
            </div>
        </div>

        <div class="card p-5" data-reveal>
            <p class="stat-label">Loyers impayés</p>
            <p class="stat-value {{ $impayes->count() ? 'text-red-700' : '' }}">{{ $impayes->count() }}</p>
            <p class="mt-4 text-xs text-gray-500">
                @if ($impayes->count())
                    {{ $fcfa($impayes->sum('loyer_mensuel')) }} FCFA en attente ce mois
                @else
                    Aucun retard ce mois-ci
                @endif
            </p>
        </div>

        <div class="card p-5" data-reveal>
            <p class="stat-label">Taux d'occupation</p>
            <p class="stat-value">{{ $stats['taux_occupation'] }} %</p>
            <p class="mt-4 text-xs text-gray-500">{{ $stats['biens_occupes'] }} bien(s) loué(s) sur {{ $stats['total_biens'] }}</p>
        </div>

        <div class="card p-5" data-reveal>
            <p class="stat-label">Incidents ouverts</p>
            <p class="stat-value">{{ $stats['incidents_actifs'] }}</p>
            <p class="mt-4 text-xs {{ $stats['incidents_urgents'] ? 'text-red-700' : 'text-gray-500' }}">
                {{ $stats['incidents_urgents'] ? $stats['incidents_urgents'] . ' prioritaire(s) à traiter' : 'Rien d\'urgent' }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        {{-- Encaissements sur 6 mois --}}
        <section class="card lg:col-span-2" data-reveal>
            <div class="card-header">
                <div>
                    <h2 class="card-title">Encaissements</h2>
                    <p class="text-xs text-gray-500">Six derniers mois, en FCFA</p>
                </div>
                @if ($stats['reliquats'] > 0)
                    <span class="badge-warning">{{ $fcfa($stats['reliquats']) }} FCFA de reliquats</span>
                @endif
            </div>
            <div class="card-body">
                <div class="flex h-52 items-end gap-3 sm:gap-5">
                    @foreach ($historique as $i => $mois)
                        @php($h = $mois['montant'] > 0 ? max(4, round($mois['montant'] / $maxHisto * 100)) : 2)
                        <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-[11px] tabular text-gray-500 opacity-0 transition-opacity duration-200 group-hover:opacity-100">{{ $fcfa($mois['montant']) }}</span>
                            <div class="hero-bar w-full max-w-[56px] rounded-t-md {{ $mois['courant'] ? 'bg-brand-600' : 'bg-brand-200 group-hover:bg-brand-300' }} transition-colors" style="--h: {{ $h }}%; --i: {{ $i }}"></div>
                            <span class="text-xs {{ $mois['courant'] ? 'font-medium text-gray-900' : 'text-gray-500' }}">{{ $mois['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Parc --}}
        <section class="card" data-reveal>
            <div class="card-header">
                <h2 class="card-title">Parc immobilier</h2>
                <a href="{{ route('biens.index') }}" class="text-sm text-brand-700 hover:text-brand-800">Voir</a>
            </div>
            <div class="card-body space-y-4">
                @forelse ($repartitionLabels as $cle => $libelle)
                    @php($n = (int) ($repartition[$cle] ?? 0))
                    @continue($n === 0 && $cle === 'reserve')
                    <div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">{{ $libelle }}</span>
                            <span class="tabular font-medium text-gray-900">{{ $n }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full {{ ['disponible' => 'bg-brand-300', 'occupe' => 'bg-brand-600', 'maintenance' => 'bg-ochre-400', 'reserve' => 'bg-gray-400'][$cle] }}"
                                style="width: {{ $stats['total_biens'] ? round($n / $stats['total_biens'] * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                @endforelse
                <div class="border-t border-gray-100 pt-4 text-sm text-gray-500">
                    {{ $stats['total_locataires'] }} locataire(s) actif(s)
                </div>
            </div>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        {{-- Derniers encaissements --}}
        <section class="card lg:col-span-2" data-reveal>
            <div class="card-header">
                <h2 class="card-title">Derniers encaissements</h2>
                <a href="{{ route('paiements.index') }}" class="text-sm text-brand-700 hover:text-brand-800">Tout voir</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($derniersPaiements as $paiement)
                    <li>
                        <a href="{{ route('paiements.show', $paiement) }}" class="flex items-center gap-4 px-6 py-3.5 transition-colors hover:bg-gray-50/70">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600">
                                {{ mb_strtoupper(mb_substr($paiement->locataire?->prenoms ?? '', 0, 1) . mb_substr($paiement->locataire?->nom ?? '', 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $paiement->locataire?->prenoms }} {{ $paiement->locataire?->nom }}</p>
                                <p class="truncate text-xs text-gray-500">{{ $paiement->bien?->titre }} · {{ $paiement->libelle_periode }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm tabular font-medium text-gray-900">{{ $fcfa($paiement->montant_paye) }} <span class="text-xs font-normal text-gray-500">FCFA</span></p>
                                <p class="text-xs text-gray-500">{{ $paiement->date_paiement?->format('d/m/Y') }}</p>
                            </div>
                            <span class="{{ $paiement->statut === 'paye' ? 'badge-success' : ($paiement->statut === 'partiel' ? 'badge-warning' : 'badge-neutral') }} hidden sm:inline-flex">
                                {{ $paiement->statut_libelle }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-14 text-center">
                        <p class="text-sm font-medium text-gray-900">Aucun encaissement pour l'instant</p>
                        <p class="mt-1 text-sm text-gray-500">Les loyers enregistrés apparaîtront ici.</p>
                    </li>
                @endforelse
            </ul>
        </section>

        {{-- À surveiller --}}
        <section class="card" data-reveal>
            <div class="card-header">
                <h2 class="card-title">À surveiller</h2>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach ($impayes->take(4) as $contrat)
                    <a href="{{ route('contrats.show', $contrat) }}" class="flex items-start gap-3 px-6 py-3.5 transition-colors hover:bg-gray-50/70">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-red-500"></span>
                        <div class="min-w-0">
                            <p class="truncate text-sm text-gray-900">Loyer impayé · {{ $contrat->locataire?->nom }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $contrat->bien?->titre }} · échéance le {{ $contrat->jour_paiement }}</p>
                        </div>
                    </a>
                @endforeach

                @foreach ($contratsAEcheance as $contrat)
                    <a href="{{ route('contrats.show', $contrat) }}" class="flex items-start gap-3 px-6 py-3.5 transition-colors hover:bg-gray-50/70">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-ochre-400"></span>
                        <div class="min-w-0">
                            <p class="truncate text-sm text-gray-900">Bail {{ $contrat->renouvellement_automatique ? 'reconduit' : 'à échéance' }} le {{ $contrat->date_fin->format('d/m/Y') }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $contrat->locataire?->nom }} · {{ $contrat->bien?->titre }}</p>
                        </div>
                    </a>
                @endforeach

                @if ($impayes->isEmpty() && $contratsAEcheance->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <i class="fa-solid fa-circle-check text-xl text-brand-500"></i>
                        <p class="mt-3 text-sm text-gray-600">Rien à signaler pour le moment.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
