@extends('layouts.app')

@section('title', 'Administration')

@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $maxInscriptions = max(1, $inscriptions->max('total'));
@endphp

@section('content')
<div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">

    <div class="page-header mb-0">
        <div>
            <p class="page-eyebrow">Administration</p>
            <h1 class="page-title">Vue d'ensemble de la plateforme</h1>
            <p class="page-subtitle">Activité de l'ensemble des gestionnaires, tous portefeuilles confondus.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.stats') }}" class="btn-secondary"><i class="fa-solid fa-ranking-star text-xs"></i> Activité par gestionnaire</a>
            <a href="{{ route('admin.utilisateurs', ['ouvrir' => 'nouveau-compte']) }}" class="btn-primary"><i class="fa-solid fa-user-plus text-xs"></i> Créer un compte</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-reveal-group="70">
        <a href="{{ route('admin.utilisateurs') }}" class="card block p-5 transition-shadow hover:shadow-lift" data-reveal>
            <p class="stat-label">Comptes actifs</p>
            <p class="stat-value">{{ $stats['comptes_actifs'] }} <span class="text-base font-normal text-gray-400">/ {{ $stats['comptes'] }}</span></p>
            <p class="mt-3 text-xs text-gray-500">{{ $stats['admins'] }} administrateur(s) · {{ $stats['nouveaux_mois'] }} nouveau(x) ce mois</p>
        </a>
        <div class="card p-5" data-reveal>
            <p class="stat-label">Biens gérés</p>
            <p class="stat-value">{{ $stats['biens'] }}</p>
            <div class="mt-3">
                <div class="flex justify-between text-xs text-gray-500"><span>Occupation</span><span class="font-medium text-gray-700">{{ $stats['taux_occupation'] }} %</span></div>
                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-brand-600" style="width: {{ $stats['taux_occupation'] }}%"></div></div>
            </div>
        </div>
        <div class="card p-5" data-reveal>
            <p class="stat-label">Baux actifs</p>
            <p class="stat-value">{{ $stats['baux_actifs'] }}</p>
            <p class="mt-3 text-xs text-gray-500">{{ $stats['locataires'] }} locataire(s) actif(s) · {{ $stats['incidents_ouverts'] }} incident(s) ouvert(s)</p>
        </div>
        <div class="card p-5" data-reveal>
            <p class="stat-label">Loyers encaissés ce mois</p>
            <p class="stat-value">{{ $fcfa($stats['loyers_mois']) }} <span class="text-sm font-normal text-gray-500">FCFA</span></p>
            <p class="mt-3 text-xs text-gray-500">{{ $fcfa($stats['loyers_total']) }} FCFA depuis l'ouverture</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <section class="card lg:col-span-2" data-reveal>
            <div class="card-header">
                <div>
                    <h2 class="card-title">Derniers comptes créés</h2>
                    <p class="text-xs text-gray-500">Les inscriptions les plus récentes</p>
                </div>
                <a href="{{ route('admin.utilisateurs') }}" class="text-sm text-brand-700 hover:text-brand-800">Tous les comptes</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @foreach ($derniersComptes as $u)
                    <li>
                        <a href="{{ route('admin.utilisateurs.show', $u) }}" class="flex items-center gap-4 px-6 py-3.5 transition-colors hover:bg-gray-50/70">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $u->isAdmin() ? 'bg-ink text-white' : 'bg-brand-100 text-brand-800' }}">
                                {{ mb_strtoupper(mb_substr($u->prenoms, 0, 1) . mb_substr($u->nom, 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $u->prenoms }} {{ $u->nom }}</p>
                                <p class="truncate text-xs text-gray-500">{{ $u->email }}</p>
                            </div>
                            <span class="hidden text-xs text-gray-500 sm:block">{{ $u->created_at?->locale('fr')->diffForHumans() }}</span>
                            <span class="{{ $u->actif ? 'badge-success' : 'badge-neutral' }}">{{ $u->isAdmin() ? 'Admin' : 'Gestionnaire' }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card" data-reveal>
            <div class="card-header">
                <div>
                    <h2 class="card-title">Inscriptions</h2>
                    <p class="text-xs text-gray-500">Six derniers mois</p>
                </div>
            </div>
            <div class="card-body">
                <div class="flex h-40 items-end gap-3">
                    @foreach ($inscriptions as $i => $mois)
                        @php($h = $mois['total'] > 0 ? max(6, round($mois['total'] / $maxInscriptions * 100)) : 2)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-xs tabular text-gray-500">{{ $mois['total'] ?: '' }}</span>
                            <div class="hero-bar w-full rounded-t-md {{ $mois['courant'] ? 'bg-brand-600' : 'bg-brand-200' }}" style="--h: {{ $h }}%; --i: {{ $i }}"></div>
                            <span class="text-xs {{ $mois['courant'] ? 'font-medium text-gray-900' : 'text-gray-500' }}">{{ $mois['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <section class="card" data-reveal>
        <div class="card-header">
            <div>
                <h2 class="card-title">Comptes sans activité depuis 30 jours</h2>
                <p class="text-xs text-gray-500">À relancer, ou à désactiver s'ils ne sont plus utilisés.</p>
            </div>
        </div>
        @if ($comptesDormants->isEmpty())
            <div class="px-6 py-10 text-center text-sm text-gray-500">
                <i class="fa-solid fa-circle-check mr-1.5 text-brand-500"></i> Tous les comptes actifs ont été utilisés récemment.
            </div>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($comptesDormants as $u)
                    <li class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <div class="min-w-0">
                            <a href="{{ route('admin.utilisateurs.show', $u) }}" class="truncate text-sm font-medium text-gray-900 hover:text-brand-700">{{ $u->prenoms }} {{ $u->nom }}</a>
                            <p class="truncate text-xs text-gray-500">{{ $u->email }}</p>
                        </div>
                        <span class="text-xs text-gray-500">{{ $u->last_login ? 'Vu ' . $u->last_login->locale('fr')->diffForHumans() : 'Jamais connecté' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
