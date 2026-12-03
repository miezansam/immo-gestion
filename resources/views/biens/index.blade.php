@extends('layouts.app')

@section('title', 'Gestion des Biens')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        {{-- Header avec Bouton Ajouter --}}
        <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-semibold text-gray-900 tracking-tight">Parc Immobilier</h1>
                <p class="flex items-center text-indigo-600 font-bold text-xs tracking-normal mt-2">
                    <span class="w-2 h-2 bg-indigo-500 rounded-full mr-2"></span>
                    Liste des biens enregistrés
                </p>
            </div>
            {{-- Filtres de recherche --}}
            <div class="flex flex-col sm:flex-row gap-4 w-full max-w-2xl">
                {{-- Barre de recherche --}}
                <form action="{{ route('biens.index') }}" method="GET" class="relative flex-1 group">
                    <div class="relative flex items-center">
                        <span class="absolute left-5 text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                            <i class="fas fa-search text-sm"></i>
                        </span>

                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Rechercher un bien, une ville..."
                            class="w-full bg-white border border-gray-100 py-5 pl-14 pr-28 rounded-xl shadow-sm focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 font-semibold text-xs tracking-wider text-slate-700 placeholder:text-slate-300 placeholder:font-bold transition-all outline-none ">

                        <div class="absolute right-2">
                            <button type="submit"
                                class="bg-indigo-600 text-white px-5 py-3 rounded-lg font-semibold text-xs tracking-normal hover:bg-gray-900 transition-all active:scale-95">
                                Rechercher
                            </button>
                        </div>
                    </div>

                    {{-- Garder le paramètre statut si présent --}}
                    @if(request('statut') && request('statut') !== 'tous')
                        <input type="hidden" name="statut" value="{{ request('statut') }}">
                    @endif

                    @if (request('search'))
                        @if ($biens->isEmpty())
                            {{-- Cas : Aucun résultat trouvé --}}
                            <a href="{{ route('biens.index') }}"
                                class="absolute -bottom-6 left-6 text-xs font-semibold text-red-500 tracking-tight hover:text-red-700 transition-colors">
                                <i class="fas fa-times-circle mr-1"></i> Aucun élément trouvé pour
                                "{{ request('search') }}". Réinitialiser la recherche.
                            </a>
                        @else
                            {{-- Cas : Résultats trouvés, on affiche un bouton pour annuler --}}
                            <a href="{{ route('biens.index') }}"
                                class="absolute -bottom-6 left-6 text-xs font-semibold text-emerald-500 tracking-tight hover:text-emerald-700 transition-colors">
                                <i class="fas fa-check-circle mr-1"></i> {{ $biens->count() }} résultat(s) trouvé(s).
                                Cliquez pour effacer.
                            </a>
                        @endif
                    @endif
                </form>

                {{-- Filtre par statut --}}
                <form action="{{ route('biens.index') }}" method="GET" class="relative">
                    <select name="statut" onchange="this.form.submit()"
                        class="bg-white border border-gray-100 py-5 px-6 pr-12 rounded-xl shadow-sm focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 font-semibold text-xs tracking-wider text-slate-700 transition-all outline-none appearance-none">
                        <option value="tous" {{ request('statut') == 'tous' || !request('statut') ? 'selected' : '' }}>
                            Tous les statuts
                        </option>
                        <option value="disponible" {{ request('statut') == 'disponible' ? 'selected' : '' }}>
                            Disponible
                        </option>
                        <option value="occupe" {{ request('statut') == 'occupe' ? 'selected' : '' }}>
                            Occupé
                        </option>
                        <option value="maintenance" {{ request('statut') == 'maintenance' ? 'selected' : '' }}>
                            Maintenance
                        </option>
                    </select>
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </span>
                    {{-- Garder le paramètre search si présent --}}
                    @if(request('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif
                </form>
            </div>

            <button type="button" onclick="openModal('nouveau-bien')" class="btn-primary shrink-0 py-3">
                <i class="fa-solid fa-plus text-xs"></i> Ajouter un bien
            </button>
            
        </div>

        {{-- DATA TABLE (La Vue Principale) --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/50">
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Informations du
                            Bien</th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Localisation
                        </th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Propriétaire
                        </th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal text-center">
                            Statut</th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Loyer Mensuel
                        </th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal text-right">
                            Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($biens as $bien)
                        <tr class="hover:bg-indigo-50/20 transition-colors group">
                            {{-- COLONNE 1 : IMAGE + TITRE + PIÈCES --}}
                            <td class="px-8 py-6">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="w-14 h-14 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 overflow-hidden border border-gray-100 shadow-sm">
                                        @php
                                            $rawPhotos = $bien->photos;
                                            $finalPath = null;
                                            if (!empty($rawPhotos)) {
                                                $flatArray = \Illuminate\Support\Arr::flatten(
                                                    is_array($rawPhotos) ? $rawPhotos : json_decode($rawPhotos, true),
                                                );
                                                $finalPath = $flatArray[0] ?? null;
                                            }
                                        @endphp
                                        @if ($finalPath)
                                            <img src="{{ asset('storage/' . $finalPath) }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            <i class="fas fa-building text-xl"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-semibold text-gray-900 text-[13px] leading-tight mb-1">
                                            {{ $bien->titre }}</div>
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded font-semibold ">{{ $bien->type }}</span>
                                            <span
                                                class="text-xs text-indigo-500 font-bold ">{{ $bien->nombre_pieces }}
                                                Pièces • {{ $bien->superficie }} m²</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- COLONNE 2 : LOCALISATION --}}
                            <td class="px-8 py-6">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-map-marker-alt text-gray-300 mt-1 text-xs"></i>
                                    <div>
                                        <div class="text-xs font-semibold text-gray-700 leading-tight">
                                            {{ $bien->commune }}</div>
                                        <div class="text-xs text-gray-400 font-bold tracking-tight">
                                            {{ $bien->quartier }}, {{ $bien->ville }}</div>
                                    </div>
                                </div>
                            </td>

                            {{-- COLONNE 3 : PROPRIÉTAIRE --}}
                            <td class="px-8 py-6">
                                <div class="font-bold text-gray-900 text-xs">{{ $bien->nom_proprietaire }}</div>
                                <div class="text-xs text-gray-400 font-medium">{{ $bien->telephone_proprietaire }}
                                </div>
                            </td>

                            {{-- COLONNE 4 : STATUT --}}
                            <td class="px-8 py-6 text-center">
                                <span
                                    class="inline-block px-4 py-1.5 rounded-xl text-xs font-semibold tracking-normal {{ $bien->statut == 'disponible' ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-orange-50 text-orange-600 border border-orange-100' }}">
                                    {{ $bien->statut }}
                                </span>
                            </td>

                            {{-- COLONNE 5 : PRIX --}}
                            <td class="px-8 py-6">
                                <div class="text-sm font-semibold text-indigo-600 ">
                                    {{ number_format($bien->prix_loyer, 0, ',', ' ') }} <span
                                        class="text-xs not-italic text-gray-400">CFA</span>
                                </div>
                            </td>

                            {{-- COLONNE 6 : ACTIONS --}}
                            <td class="px-8 py-6 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('biens.show', $bien) }}"
                                        class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-50 text-gray-400 hover:bg-emerald-600 hover:text-white transition-all shadow-sm"><i
                                            class="fas fa-eye text-xs"></i></a>
                                    <a href="{{ route('biens.edit', $bien->id) }}"
                                        class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-50 text-gray-400 hover:bg-indigo-600 hover:text-white transition-all shadow-sm"><i
                                            class="fas fa-edit text-xs"></i></a>
                                    <form action="{{ route('biens.destroy', $bien->id) }}" method="POST" class="inline"
                                        onsubmit="event.preventDefault(); confirmDelete('Êtes-vous sûr de vouloir supprimer ce bien ?').then(confirmed => { if(confirmed) this.submit(); })">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-50 text-gray-300 hover:bg-red-50 hover:text-red-500 transition-all shadow-sm"><i
                                                class="fas fa-trash text-xs"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-6 bg-gray-50 border-t border-gray-100">
            {{ $biens->links() }}
        </div>

        @include('biens.partials.modal-creation')
    </div>
@endsection
