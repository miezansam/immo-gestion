@extends('layouts.app')

@section('title', 'Gestion des Loyers')

@section('content')
    <div class="max-w-7xl mx-auto pb-12 space-y-8 px-4 py-8 ">

        {{-- 1. EN-TÊTE & ACTION --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <h1 class="text-3xl font-semibold text-gray-900 tracking-tight">Flux Financiers</h1>
                <p class="text-indigo-600 font-bold text-xs tracking-normal mt-1 flex items-center">
                    <span class="w-2 h-2 bg-indigo-500 rounded-full mr-2"></span> Historique des encaissements
                </p>
            </div>
            <form action="{{ route('paiements.index') }}" method="GET" class="relative w-full max-w-xl group">
                <div class="relative flex items-center">
                    <span class="absolute left-5 text-slate-400 group-focus-within:text-black-600 transition-colors">
                        <i class="fas fa-search-dollar text-sm"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Rechercher par numéro, mois, locataire, bien..."
                        class="w-full bg-white border border-gray-100 py-5 pl-14 pr-28 rounded-xl shadow-sm focus:ring-4 focus:ring-dark-500/10 focus:border-indigo-500 font-semibold text-xs tracking-wider text-slate-700 placeholder:text-slate-300 transition-all outline-none ">
                    <div class="absolute right-2">
                        <button type="submit"
                            class="bg-gray-900 text-white px-6 py-3 rounded-lg font-semibold text-xs tracking-normal hover:bg-dark-600 transition-all active:scale-95">
                            Rechercher
                        </button>
                    </div>
                </div>
                @if (request('search'))
                    @if ($paiements->isEmpty())
                        <a href="{{ route('paiements.index') }}"
                            class="absolute -bottom-6 left-6 text-xs font-semibold text-red-500 tracking-tight hover:text-red-700 transition-colors">
                            <i class="fas fa-times-circle mr-1"></i> Aucun élément trouvé pour "{{ request('search') }}".
                            Réinitialiser.
                        </a>
                    @else
                        <a href="{{ route('paiements.index') }}"
                            class="absolute -bottom-6 left-6 text-xs font-semibold text-emerald-500 tracking-tight hover:text-emerald-700 transition-colors">
                            <i class="fas fa-check-circle mr-1"></i> {{ $paiements->count() }} résultat(s). Cliquez pour
                            effacer.
                        </a>
                    @endif
                @endif
            </form>
            <button type="button" onclick="openModal('encaissement')" class="btn-primary shrink-0 py-3">
                <i class="fa-solid fa-plus text-xs"></i> Encaisser un loyer
            </button>
        </div>

        {{-- 2. STATS RAPIDES --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <i class="fas fa-hand-holding-usd text-8xl text-emerald-600"></i>
                </div>
                <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Total Encaissé</p>
                <h3 class="text-3xl font-semibold text-emerald-600 tracking-tight">
                    {{ number_format($totalEncaisse, 0, ',', ' ') }} <span class="text-sm">FCFA</span>
                </h3>
            </div>
            <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <i class="fas fa-exclamation-circle text-8xl text-orange-500"></i>
                </div>
                <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Reste à Recouvrer</p>
                <h3 class="text-3xl font-semibold text-orange-500 tracking-tight">
                    {{ number_format($totalReliquat, 0, ',', ' ') }} <span class="text-sm">FCFA</span>
                </h3>
            </div>
            <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 relative overflow-hidden group">
                <div class="absolute -right-4 -bottom-4 opacity-5 group-hover:opacity-10 transition-opacity">
                    <i class="fas fa-exchange-alt text-8xl text-indigo-600"></i>
                </div>
                <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Volume Transactions</p>
                <h3 class="text-3xl font-semibold text-indigo-600 tracking-tight">
                    {{ $totalTransactions }} <span class="text-sm">REÇUS</span>
                </h3>
            </div>
        </div>

        {{-- 3. TABLEAU --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100">
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Référence</th>
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Locataire & Bien
                            </th>
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Période</th>
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Montant</th>
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Statut</th>
                            <th class="p-8 text-xs font-semibold text-gray-400 text-right tracking-normal">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($paiements as $paiement)
                            <tr class="group hover:bg-indigo-50/30 transition-all">

                                {{-- RÉFÉRENCE --}}
                                <td class="p-8">
                                    <span
                                        class="font-mono font-semibold text-gray-400 text-xs bg-gray-100 px-3 py-1.5 rounded-lg group-hover:bg-white transition-colors">
                                        {{ $paiement->numero }}
                                    </span>
                                    @if ($paiement->type_selection === 'multiple')
                                        <span class="block mt-1 text-xs font-semibold text-indigo-400 ">
                                            <i class="fas fa-layer-group mr-1"></i> Multi-mois
                                        </span>
                                    @endif
                                </td>

                                {{-- LOCATAIRE & BIEN --}}
                                <td class="p-8">
                                    <div class="space-y-1">
                                        <span class="block font-semibold text-gray-800 text-xs tracking-tight">
                                            <i class="fas fa-user-circle mr-2 text-indigo-400 text-xs"></i>
                                            {{ $paiement->locataire->nom }} {{ $paiement->locataire->prenoms }}
                                        </span>
                                        <span class="block text-xs text-indigo-400 font-semibold tracking-normal">
                                            <i class="fas fa-home mr-1"></i> {{ $paiement->bien->titre }}
                                        </span>
                                        <span class="block text-xs text-indigo-400 font-semibold tracking-normal">
                                            <i class="fas fa-map-marker-alt mr-1"></i> {{ $paiement->bien->commune }},
                                            {{ $paiement->bien->quartier }}
                                        </span>
                                    </div>
                                </td>

                                {{-- PÉRIODE --}}
                                <td class="p-8">
                                    @if ($paiement->type_selection === 'multiple' && !empty($paiement->tous_les_mois))
                                        {{-- Multi-mois : liste tous les mois --}}
                                        <div class="space-y-1">
                                            @foreach ($paiement->tous_les_mois as $mois)
                                                <span
                                                    class="block text-xs font-semibold text-gray-600 bg-indigo-50 px-2 py-0.5 rounded-lg w-fit">
                                                    {{ \App\Support\Referentiel::moisFr($mois) }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span
                                            class="text-xs font-semibold text-gray-600 ">{{ $paiement->libelle_periode }}</span>
                                    @endif
                                </td>

                                {{-- MONTANT --}}
                                <td class="p-8">
                                    @php
                                        $montantAffiche =
                                            $paiement->type_selection === 'multiple'
                                                ? $paiement->montant_total_groupe ?? $paiement->montant_paye
                                                : $paiement->montant_paye;
                                    @endphp
                                    <div class="font-semibold text-gray-900 text-sm ">
                                        {{ number_format($montantAffiche, 0, ',', ' ') }}
                                        <span class="text-xs opacity-50 tracking-tight">FCFA</span>
                                    </div>
                                    @if ($paiement->type_selection === 'multiple')
                                        <div class="text-xs text-indigo-500 font-semibold mt-1">
                                            Encaissement groupé
                                        </div>
                                    @elseif($paiement->reste_a_payer > 0)
                                        <div class="text-xs text-red-500 font-semibold mt-1">
                                            Reliquat: {{ number_format($paiement->reste_a_payer, 0, ',', ' ') }}
                                        </div>
                                    @endif
                                </td>

                                {{-- STATUT --}}
                                <td class="p-8">
                                    @php
                                        $statusMap = [
                                            'annule' => ['label' => 'Annulé', 'color' => 'bg-gray-100 text-gray-500 line-through'],
                                            'paye' => ['label' => 'Payé', 'color' => 'bg-emerald-100 text-emerald-600'],
                                            'partiel' => [
                                                'label' => 'Partiel',
                                                'color' => 'bg-orange-100 text-orange-600',
                                            ],
                                            'en_attente' => [
                                                'label' => 'Attente',
                                                'color' => 'bg-gray-100 text-gray-500',
                                            ],
                                            'retard' => ['label' => 'Retard', 'color' => 'bg-red-100 text-red-600'],
                                        ];
                                        $current = $statusMap[$paiement->statut] ?? [
                                            'label' => $paiement->statut,
                                            'color' => 'bg-gray-100 text-gray-500',
                                        ];
                                    @endphp
                                    <span
                                        class="px-4 py-2 rounded-xl text-xs font-semibold tracking-normal {{ $current['color'] }}">
                                        {{ $current['label'] }}
                                    </span>

                                    {{-- Badge retard --}}
                                    @if ($paiement->est_en_retard)
                                        <span
                                            class="block mt-1 px-2 py-0.5 rounded-lg text-xs font-semibold bg-red-100 text-red-600 w-fit">
                                            <i class="fas fa-clock mr-1"></i> Tardif
                                        </span>
                                    @endif
                                </td>

                                {{-- ACTIONS --}}
                                <td class="p-8">
                                    <div class="flex items-center justify-end space-x-2">
                                        <a href="{{ route('paiements.show', $paiement) }}"
                                            class="p-3 bg-gray-50 text-gray-500 rounded-xl hover:bg-emerald-500 hover:text-white transition-all shadow-sm">
                                            <i class="fas fa-eye text-xs"></i>
                                        </a>
                                        @if ($paiement->delivreQuittance())
                                        <a href="{{ route('paiements.quittance', $paiement) }}"
                                            class="p-3 bg-gray-50 text-gray-500 rounded-xl hover:bg-orange-500 hover:text-white transition-all shadow-sm">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="p-32 text-center text-gray-300 font-semibold tracking-normal text-xs">
                                    <i class="fas fa-receipt mb-4 text-6xl block opacity-10"></i>
                                    Aucune transaction trouvée
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-8 bg-gray-50/50">{{ $paiements->links() }}</div>
        </div>


        @include('paiements.partials.modal-encaissement')
    </div>
@endsection
