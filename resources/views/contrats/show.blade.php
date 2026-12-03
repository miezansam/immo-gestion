@extends('layouts.app')
@section('title', '' . $contrat->numero)
@section('content')
    <div class="p-4 md:p-8 bg-[#F8FAFC] ">
        <div class="max-w-7xl mx-auto">

            {{-- Header avec Statut --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <a href="{{ route('contrats.index') }}"
                            class="p-2 bg-white rounded-xl border border-gray-100 text-gray-400 hover:text-indigo-600 shadow-sm transition-all">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                        </a>
                        <h1 class="text-2xl font-semibold text-ink tracking-tight">Contrat
                            #{{ $contrat->reference ?? 'BAIL-2026' }}</h1>
                    </div>
                    <p class="text-gray-400 font-bold text-sm ml-12 ">Créé le
                        {{ $contrat->created_at->format('d/m/Y') }}</p>
                </div>

                <div class="flex items-center gap-4">
                    <span
                        class="px-6 py-3 rounded-xl text-xs font-semibold tracking-normal shadow-sm 
 {{ $contrat->statut == 'actif' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' }}">
                        ● Contrat {{ $contrat->statut }}
                        @if($contrat->statut == 'resilie' && $contrat->date_resiliation)
                            <br><span class="text-xs font-bold normal-case mt-1 block">
                                le {{ $contrat->date_resiliation_fr }} à {{ $contrat->date_resiliation->format('H:i') }}
                            </span>
                        @endif
                    </span>
                    <a href="{{ route('contrats.pdf', $contrat->id) }}" class="bg-ink text-white px-6 py-3 rounded-xl font-semibold text-xs tracking-normal hover:bg-indigo-600 transition-all shadow-lift shadow-indigo-900/10">
                        Générer PDF
                    </a> 
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                {{-- COLONNE GAUCHE : LES ACTEURS --}}
                <div class="space-y-8">
                    {{-- LE LOCATAIRE --}}
                    <div class="bg-white rounded-xl p-8 border border-gray-100 shadow-sm relative overflow-hidden">
                        <h3 class="text-xs font-semibold text-gray-400 tracking-normal mb-8">Locataire</h3>
                        <div class="flex items-center gap-5 mb-8">
                            {{-- Photo du Locataire --}}
                            <div
                                class="h-20 w-20 rounded-xl bg-indigo-50 overflow-hidden shadow-inner border border-gray-100">
                                @if ($contrat->locataire->photo)
                                    @php
                                        $cheminPhoto = str_replace('public/', '', $contrat->locataire->photo);
                                    @endphp
                                    <img src="{{ asset('storage/' . $cheminPhoto) }}" class="w-full h-full object-cover"
                                        alt="{{ $contrat->locataire->nom }}"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                                    {{-- Fallback si l'image est introuvable sur le serveur --}}
                                    <div
                                        class="hidden w-full h-full items-center justify-center text-indigo-600 font-semibold text-2xl bg-indigo-50">
                                        {{ substr($contrat->locataire->nom, 0, 1) }}
                                    </div>
                                @else
                                    <div
                                        class="w-full h-full flex items-center justify-center text-indigo-600 font-semibold text-2xl">
                                        {{ substr($contrat->locataire->nom, 0, 1) }}
                                    </div>
                                @endif
                            </div>
                            <div>
                                <p class="text-xl font-semibold text-ink ">{{ $contrat->locataire->nom }} 
                                </p>
                                <p class="text-xs font-bold text-gray-400">{{ $contrat->locataire->telephone }}</p>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex justify-between p-4 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-xs font-bold text-gray-400 ">Email</span>
                                <span
                                    class="text-xs font-semibold text-ink">{{ $contrat->locataire->email ?? 'Non renseigné' }}</span>
                            </div>

                            <div class="flex justify-between p-4 bg-gray-50 rounded-xl border border-gray-100">
                                <span class="text-xs font-bold text-gray-400 ">Profession</span>
                                <span
                                    class="text-xs font-semibold text-ink">{{ $contrat->locataire->profession ?? 'Non renseigné' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- LE BIEN CONCERNÉ --}}
                    <div
                        class="bg-white rounded-xl p-8 border border-gray-100 shadow-sm group cursor-pointer hover:border-indigo-200 transition-all">
                        <h3 class="text-xs font-semibold text-gray-400 tracking-normal mb-8">Bien Immobilier
                        </h3>
                        <div class="aspect-video rounded-xl overflow-hidden mb-6">
                            @php $photoBien = is_array($contrat->bien->photos) ? $contrat->bien->photos[0] : null; @endphp
                            <img src="{{ asset('storage/' . $photoBien) }}"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        </div>
                        <p class="text-lg font-semibold text-ink "> {{ $contrat->bien->titre }}</p>
                        <p class="text-xs font-bold text-gray-400 mb-6">Commune : {{ $contrat->bien->commune }} | Quartier
                            : {{ $contrat->bien->quartier }} <br>
                            Rue , Lot , Ilot : {{ $contrat->bien->adresse }}</p>
                        <a href="{{ route('biens.show', $contrat->bien) }}"
                            class="inline-flex items-center text-xs font-semibold text-indigo-600 tracking-normal">
                            Fiche du bien
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-2" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                {{-- COLONNE DROITE : CONDITIONS & PAIEMENTS --}}
                <div class="lg:col-span-2 space-y-8">

                    {{-- INFOS FINANCIÈRES --}}
                    {{-- Les 4 métriques --}}
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                        <div class="relative pl-4">
                            <p class="text-xs font-semibold text-gray-400 tracking-normal mb-1">Loyer Mensuel</p>
                            <p class="text-xl font-semibold text-indigo-600 ">
                                {{ number_format($contrat->loyer_mensuel, 0, ',', ' ') }}</p>
                            <span class="text-xs font-semibold text-indigo-400 ">FCFA</span>
                        </div>
                        <div class="relative pl-4">
                            <p class="text-xs font-semibold text-gray-400 tracking-normal mb-1">Caution Versée
                            </p>
                            <p class="text-xl font-semibold text-ink ">
                                {{ number_format($contrat->caution, 0, ',', ' ') }}</p>
                            <span class="text-xs font-semibold text-gray-400 ">FCFA</span>
                        </div>
                        <div class="relative pl-4">
                            <p class="text-xs font-semibold text-gray-400 tracking-normal mb-1">Durée du contrat
                            </p>
                            <p class="text-xl font-semibold text-ink ">{{ $contrat->duree_mois ?? '0' }}</p>
                            <span class="text-xs font-semibold text-gray-400 ">Mois</span>
                        </div>
                        <div class="relative pl-4">
                            <p class="text-xs font-semibold text-gray-400 tracking-normal mb-1">Jour de Paiement
                            </p>
                            <p class="text-xl font-semibold text-ink ">{{ $contrat->jour_paiement }}</p>
                            <span class="text-xs font-semibold text-gray-400 ">Du mois</span>
                        </div>
                    </div>

                    {{-- Période d'occupation  --}}
                    @php
                        $dateDebut = \Carbon\Carbon::parse($contrat->date_debut);
                        $dateFin = \Carbon\Carbon::parse($contrat->date_fin);
                        $totalJours = $dateDebut->diffInDays($dateFin);

                        if (now()->lt($dateDebut)) {
                            $joursEcoules = 0;
                        } elseif (now()->gt($dateFin)) {
                            $joursEcoules = $totalJours;
                        } else {
                            $joursEcoules = $dateDebut->diffInDays(now());
                        }

                        $pourcentage = $totalJours > 0 ? min(100, max(0, ($joursEcoules / $totalJours) * 100)) : 0;
                        
                    @endphp

                    <div class="mt-6 p-6 bg-gray-50 rounded-xl border border-gray-100">
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 mb-4">
                            <div>
                                <p class="text-xs font-semibold text-gray-400 tracking-normal mb-1">Période
                                    d'occupation</p>
                                <p class="text-sm font-semibold text-ink">
                                    Du {{ $dateDebut->format('d/m/Y') }} au {{ $dateFin->format('d/m/Y') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="text-2xl font-semibold text-indigo-600 ">{{ number_format($pourcentage, 0) }}%</span>
                                <span class="text-xs font-semibold text-gray-400 tracking-normal">occupé</span>
                            </div>
                        </div>
                        <div class="w-full h-2.5 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500
 {{ $pourcentage >= 80 ? 'bg-red-500' : ($pourcentage >= 50 ? 'bg-orange-400' : 'bg-indigo-600') }}"
                                style="width: {{ $pourcentage }}%">
                            </div>
                        </div>
                        <div class="flex justify-between mt-2">
                            <span class="text-xs font-semibold text-gray-300 ">Début</span>
                            <span class="text-xs font-semibold text-gray-300 ">Fin</span>
                        </div>
                    </div>

                    {{-- HISTORIQUE DES LOYERS --}}
                    <div class="bg-white rounded-xl p-8 border border-gray-100 shadow-sm">
                        <div class="flex items-center justify-between mb-10">
                            <h3 class="text-xs font-semibold text-gray-400 tracking-normal">Historique des
                                Paiements</h3>

                        </div>

                        <div class="overflow-hidden">
                            <table class="w-full text-left">
                                <thead>
                                    <tr
                                        class="text-xs font-semibold text-gray-400 tracking-normal border-b border-gray-50">
                                        <th class="pb-6">Mois / Période</th>
                                        <th class="pb-6">Date</th>
                                        <th class="pb-6">Montant</th>
                                        <th class="pb-6 text-right">Statut</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    @forelse ($paiements as $paiement)
                                        <tr class="group hover:bg-gray-50 transition-colors">
                                            <td class="py-6 font-semibold text-ink ">
                                                {{ $paiement->libelle_periode }}
                                            </td>
                                            <td class="py-6 text-sm text-gray-500 font-bold">
                                                {{ \Carbon\Carbon::parse($paiement->date_paiement)->format('d/m/Y') }}
                                            </td>
                                            <td class="py-6 font-semibold text-ink">
                                                {{ number_format($paiement->montant_paye, 0, ',', ' ') }} CFA
                                                @if ($paiement->reste_a_payer > 0)
                                                    <div class="text-xs text-red-500 font-semibold mt-1">
                                                        Reliquat:
                                                        {{ number_format($paiement->reste_a_payer, 0, ',', ' ') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-6 text-right">
                                                @php
                                                    $statusMap = [
                                                        'annule' => ['label' => 'Annulé', 'color' => 'bg-gray-100 text-gray-500 line-through'],
                                                        'paye' => [
                                                            'label' => 'Payé',
                                                            'color' => 'bg-green-100 text-green-600',
                                                        ],
                                                        'partiel' => [
                                                            'label' => 'Partiel',
                                                            'color' => 'bg-orange-100 text-orange-600',
                                                        ],
                                                        'en_attente' => [
                                                            'label' => 'Attente',
                                                            'color' => 'bg-yellow-100 text-yellow-600',
                                                        ],
                                                        'retard' => [
                                                            'label' => 'Retard',
                                                            'color' => 'bg-red-100 text-red-600',
                                                        ],
                                                    ];
                                                    $s = $statusMap[$paiement->statut] ?? [
                                                        'label' => $paiement->statut,
                                                        'color' => 'bg-gray-100 text-gray-500',
                                                    ];
                                                @endphp
                                                <span
                                                    class="px-4 py-2 rounded-lg text-xs font-semibold tracking-normal {{ $s['color'] }}">
                                                    {{ $s['label'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-12 text-center text-gray-400 font-bold text-sm">
                                                <div class="flex flex-col items-center gap-3">
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="h-10 w-10 text-gray-200" fill="none"
                                                        viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="1.5"
                                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                    </svg>
                                                    Aucun paiement enregistré pour ce contrat.
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-6">
                            {{ $paiements->links() }}
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection
