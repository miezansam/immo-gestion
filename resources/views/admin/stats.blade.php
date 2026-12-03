@extends('layouts.app')

@section('title', 'Activité par gestionnaire')

@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $max = max(1, (float) $statsParGestionnaire->max('paiements_sum_montant_paye'));
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="page-header">
        <div>
            <p class="page-eyebrow">Administration</p>
            <h1 class="page-title">Activité par gestionnaire</h1>
            <p class="page-subtitle">Portefeuille et loyers encaissés depuis l'ouverture de chaque compte.</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="stat-label">Gestionnaires</p>
            <p class="stat-value">{{ $statsParGestionnaire->count() }}</p>
        </div>
        <div class="card p-5">
            <p class="stat-label">Biens gérés</p>
            <p class="stat-value">{{ $statsParGestionnaire->sum('biens_count') }}</p>
        </div>
        <div class="card p-5">
            <p class="stat-label">Loyers encaissés</p>
            <p class="stat-value">{{ $fcfa($statsParGestionnaire->sum('paiements_sum_montant_paye')) }} <span class="text-sm font-normal text-gray-500">FCFA</span></p>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        @if ($statsParGestionnaire->isEmpty())
            <p class="px-6 py-16 text-center text-sm text-gray-500">Aucun gestionnaire inscrit pour le moment.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Gestionnaire</th>
                            <th class="text-right">Biens</th>
                            <th class="text-right">Locataires</th>
                            <th class="text-right">Baux actifs</th>
                            <th>Loyers encaissés</th>
                            <th class="text-right">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($statsParGestionnaire as $g)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.utilisateurs.show', $g) }}" class="font-medium text-gray-900 hover:text-brand-700">{{ $g->prenoms }} {{ $g->nom }}</a>
                                    <p class="text-xs text-gray-500">{{ $g->email }}</p>
                                </td>
                                <td class="text-right tabular">{{ $g->biens_count }}</td>
                                <td class="text-right tabular">{{ $g->locataires_count }}</td>
                                <td class="text-right tabular">{{ $g->contrats_actifs_count }} <span class="text-gray-400">/ {{ $g->contrats_count }}</span></td>
                                <td class="min-w-[14rem]">
                                    <div class="flex items-center gap-3">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100">
                                            <div class="h-full rounded-full bg-brand-600" style="width: {{ round(((float) $g->paiements_sum_montant_paye) / $max * 100) }}%"></div>
                                        </div>
                                        <span class="w-28 text-right tabular text-gray-900">{{ $fcfa($g->paiements_sum_montant_paye) }}</span>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <span class="{{ $g->actif ? 'badge-success' : 'badge-neutral' }}">{{ $g->actif ? 'Actif' : 'Désactivé' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
