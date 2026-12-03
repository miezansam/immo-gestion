@extends('layouts.app')

@section('title', 'Gestion des Contrats')


@section('content')
    <div class="max-w-7xl mx-auto pb-12 space-y-8 px-4 py-8 ">

        {{-- 1. EN-TÊTE & ACTION --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div>
                <h1 class="text-3xl font-semibold text-gray-900 tracking-tight">Gestion des Baux</h1>
                <p class="text-indigo-600 font-bold text-xs tracking-normal mt-1 flex items-center">
                    <span class="w-2 h-2 bg-indigo-500 rounded-full mr-2"></span> Registre des contrats
                </p>
            </div>
            {{-- BARRE DE RECHERCHE & FILTRES --}}
            <div class="relative group max-w-2xl">
                <form action="{{ route('contrats.index') }}" method="GET" class="relative flex items-center">
                    <div class="absolute left-6 text-gray-400 group-focus-within:text-dark-500 transition-colors">
                        <i class="fas fa-search"></i>
                    </div>

                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Rechercher un contrat..."
                        class="w-full bg-white border border-gray-100 py-5 pl-14 pr-28 rounded-xl shadow-sm text-sm font-bold text-gray-700 placeholder:text-gray-300 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 transition-all outline-none ">

                    <div class="absolute right-2">
                        <button type="submit"
                            class="bg-gray-900 text-white px-6 py-3 rounded-lg font-semibold text-xs tracking-normal hover:bg-black-600 transition-all active:scale-95">
                            Rechercher
                        </button>
                    </div>

                    @if (request('search'))
                        @if ($contrats->isEmpty())
                            {{-- Cas : Aucun résultat trouvé --}}
                            <a href="{{ route('contrats.index') }}"
                                class="absolute -bottom-6 left-6 text-xs font-semibold text-red-500 tracking-tight hover:text-red-700 transition-colors">
                                <i class="fas fa-times-circle mr-1"></i> Aucun élément trouvé pour
                                "{{ request('search') }}". Réinitialiser la recherche.
                            </a>
                        @else
                            {{-- Cas : Résultats trouvés, on affiche un bouton pour annuler --}}
                            <a href="{{ route('contrats.index') }}"
                                class="absolute -bottom-6 left-6 text-xs font-semibold text-emerald-500 tracking-tight hover:text-emerald-700 transition-colors">
                                <i class="fas fa-check-circle mr-1"></i> {{ $contrats->count() }} résultat(s) trouvé(s).
                                Cliquez pour effacer.
                            </a>
                        @endif
                    @endif
                </form>
            </div>
            <button type="button" onclick="openModal('nouveau-bail')" class="btn-primary shrink-0 py-3">
                <i class="fa-solid fa-plus text-xs"></i> Nouveau bail
            </button>
        </div>

        {{-- 3. REGISTRE DES CONTRATS (TABLEAU PRINCIPAL) --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100">
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Référence & Bail
                            </th>
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Locataire & Bien
                            </th>
                            <th class="p-8 text-xs font-semibold text-gray-400 text-center tracking-normal">
                                Échéance du Contrat</th>
                            <th class="p-8 text-xs font-semibold text-gray-400 tracking-normal">Conditions
                                Financières</th>
                            <th class="p-8 text-xs font-semibold text-gray-400 text-right tracking-normal">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 ">
                        @forelse($contrats as $contrat)
                            <tr class="group hover:bg-indigo-50/30 transition-all">
                                {{-- RÉFÉRENCE --}}
                                <td class="p-8">
                                    <div class="flex items-center">
                                        <div
                                            class="w-12 h-12 rounded-xl bg-indigo-50 flex flex-col items-center justify-center text-indigo-500 mr-4 group-hover:bg-indigo-600 group-hover:text-white transition-all shadow-sm">
                                            <i class="fas fa-file-signature text-xs mb-1"></i>
                                            <span class="text-xs font-semibold">DOC</span>
                                        </div>
                                        <div>
                                            <span
                                                class="font-mono font-semibold text-gray-900 text-sm tracking-tight">{{ $contrat->numero }}</span>
                                            <div class="text-xs text-gray-400 font-bold mt-1">Signé le
                                                {{ $contrat->date_signature->format('d/m/Y') }}</div>
                                        </div>
                                    </div>
                                </td>

                                {{-- LOCATAIRE & BIEN --}}
                                <td class="p-8">
                                    <div class="space-y-1">
                                        <div class="flex items-center text-gray-900">
                                            <i class="fas fa-user-circle mr-2 text-gray-400 text-xs"></i>
                                            <span
                                                class="font-semibold text-xs">{{ $contrat->locataire->nom }}{{ $contrat->locataire->prenoms }}</span>
                                        </div>
                                        <div
                                            class="flex items-center text-xs text-gray-400 font-bold tracking-tight ml-5">
                                            <i class="fas fa-home mr-1.5 opacity-50"></i> {{ $contrat->bien->titre }}
                                        </div>
                                    </div>
                                </td>

                                {{-- ÉCHÉANCE --}}
                                <td class="p-8 text-center">
                                    <div
                                        class="inline-block px-5 py-3 rounded-lg bg-white border border-gray-100 shadow-sm group-hover:border-indigo-200 transition-colors">
                                        <span
                                            class="block text-xs font-semibold text-gray-800 mb-1">{{ $contrat->date_fin_fr }}</span>
                                        <div class="flex items-center justify-center gap-1.5">
                                            <span
                                                class="w-1.5 h-1.5 rounded-full {{ $contrat->jours_restants < 30 ? 'bg-red-500 animate-pulse' : 'bg-emerald-500' }}"></span>
                                            <span
                                                class="text-xs font-semibold {{ $contrat->jours_restants < 30 ? 'text-red-500' : 'text-emerald-500' }} tracking-tight">
                                                {{ floor($contrat->jours_restants) }} jours restants
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                {{-- MODALITÉS --}}
                                <td class="p-8">
                                    <div class="bg-indigo-50/50 p-3 rounded-xl border border-indigo-100/50">
                                        <div class="font-semibold text-indigo-600 text-[13px] flex items-baseline gap-1">
                                            LOYER: {{ number_format($contrat->loyer_mensuel, 0, ',', ' ') }} 
                                            <span class="text-xs ">CFA / mois</span>
                                        </div>
                                        <div class="flex gap-3 mt-1 px-1">
                                            <div class="text-xs font-bold text-gray-400 ">Caution: <span
                                                    class="text-gray-600">{{ number_format($contrat->caution, 0, ',', ' ') }}
                                                    CFA</span></div>
                                            <div class="text-xs font-bold text-gray-400 "> Frais Agence: <span
                                                    class="text-gray-600">{{ number_format($contrat->frais_agence, 0, ',', ' ') }}
                                                    CFA</span></div>
                                        </div>
                                    </div>
                                </td>

                                {{-- ACTIONS --}}
                                <td class="p-8">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('contrats.pdf', $contrat->id) }}"
                                            class="w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-500 rounded-xl hover:bg-orange-500 hover:text-white transition-all shadow-sm group/btn">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                        <a href="{{ route('contrats.show', $contrat->id) }}"
                                            class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-50 text-gray-400 hover:bg-emerald-600 hover:text-white transition-all"><i
                                                class="fas fa-eye text-xs"></i>
                                        </a>
                                        <a href="{{ route('contrats.edit', $contrat->id) }}"
                                            class="w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-500 rounded-xl hover:bg-indigo-500 hover:text-white transition-all shadow-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('contrats.destroy', $contrat->id) }}" method="POST"
                                            class="inline" onsubmit="event.preventDefault(); confirmDelete('Êtes-vous sûr de vouloir annuler ce bail ?').then(confirmed => { if(confirmed) this.submit(); })">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                class="w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-300 rounded-xl hover:bg-red-600 hover:text-white transition-all shadow-sm">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-6 bg-gray-50 border-t border-gray-100">
                {{ $contrats->links() }}
            </div>
        </div>

        @include('contrats.partials.modal-creation')
    </div>
@endsection
