@extends('layouts.app')

@section('title', 'Gestion des Locataires')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-10">

        <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold text-gray-900 tracking-tight">Locataires</h1>
                <p class="text-emerald-600 font-bold text-xs tracking-normal mt-2 flex items-center">
                    <span class="w-2 h-2 bg-emerald-500 rounded-full mr-2"></span> liste des dossiers et
                    gestion des locataires
                </p>
            </div>
            {{-- Barre de recherche Locataires --}}
            <form action="{{ route('locataires.index') }}" method="GET" class="relative w-full max-w-lg group">
                <div class="relative flex items-center">
                    <span class="absolute left-5 text-slate-400 group-focus-within:text-emerald-500 transition-colors">
                        <i class="fas fa-search"></i>
                    </span>

                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Nom, prénom ou téléphone..."
                        class="w-full bg-white border border-gray-100 py-5 pl-14 pr-28 rounded-xl shadow-sm focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 font-semibold text-xs tracking-wider text-slate-700 placeholder:text-slate-300 placeholder:font-bold transition-all outline-none ">

                    <div class="absolute right-2">
                        <button type="submit"
                            class="bg-emerald-500 text-white px-5 py-3 rounded-lg font-semibold text-xs tracking-normal hover:bg-emerald-600 transition-all active:scale-95">
                            Rechercher
                        </button>
                    </div>
                </div>

                @if (request('search'))
                    @if ($locataires->isEmpty())
                        {{-- Cas : Aucun résultat trouvé --}}
                        <a href="{{ route('locataires.index') }}"
                            class="absolute -bottom-6 left-6 text-xs font-semibold text-red-500 tracking-tight hover:text-red-700 transition-colors">
                            <i class="fas fa-times-circle mr-1"></i> Aucun élément trouvé pour "{{ request('search') }}".
                            Réinitialiser la recherche.
                        </a>
                    @else
                        {{-- Cas : Résultats trouvés, on affiche un bouton pour annuler --}}
                        <a href="{{ route('locataires.index') }}"
                            class="absolute -bottom-6 left-6 text-xs font-semibold text-emerald-500 tracking-tight hover:text-emerald-700 transition-colors">
                            <i class="fas fa-check-circle mr-1"></i> {{ $locataires->count() }} résultat(s) trouvé(s).
                            Cliquez pour effacer.
                        </a>
                    @endif
                @endif
            </form>

            <button type="button" onclick="openModal('nouveau-locataire')" class="btn-primary shrink-0 py-3">
                <i class="fa-solid fa-plus text-xs"></i> Nouveau locataire
            </button>

        </div>

        {{-- Liste des Locataires (Tableau de ta capture) --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/50">
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Locataire</th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Contact</th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal">Bail Actif</th>
                        <th class="px-8 py-6 text-xs font-semibold text-gray-400 tracking-normal text-right">
                            Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach ($locataires as $locataire)
                        <tr class="hover:bg-emerald-50/30 transition-colors group">
                            <td class="px-8 py-6">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 font-semibold text-xs border border-gray-100 shadow-sm overflow-hidden">
                                        @if ($locataire->photo)
                                            <img src="{{ asset('storage/' . $locataire->photo) }}"
                                                class="w-full h-full object-cover">
                                        @else
                                            {{ substr($locataire->nom, 0, 1) }}{{ substr($locataire->prenoms, 0, 1) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-semibold text-gray-900 text-sm ">
                                            {{ $locataire->nom }} {{ $locataire->prenoms }}</div>
                                        <div class="text-xs text-gray-400 font-bold tracking-tight">
                                            {{ $locataire->profession }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-8 py-6">
                                <div class="text-sm font-bold text-gray-700">{{ $locataire->telephone }}</div>
                                <div class="text-xs text-gray-400 font-medium">{{ $locataire->email }}</div>
                            </td>
                            <td class="px-8 py-6">
                                @php $contratActif = $locataire->contrats->where('statut', 'actif')->first() @endphp
                                @if ($contratActif)
                                    <span
                                        class="inline-block px-3 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-semibold tracking-tight border border-emerald-100">
                                        {{ $contratActif->bien->titre }}
                                    </span>
                                @else
                                    <span class="text-xs font-bold text-gray-300 tracking-normal">En
                                        attente</span>
                                @endif
                            </td>
                            <td class="px-8 py-6 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('locataires.show', $locataire) }}"
                                        class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-50 text-gray-400 hover:bg-emerald-600 hover:text-white transition-all"><i
                                            class="fas fa-eye text-xs"></i></a>
                                    <a href="{{ route('locataires.edit', $locataire) }}"
                                        class="w-9 h-9 flex items-center justify-center rounded-xl bg-gray-50 text-gray-400 hover:bg-indigo-600 hover:text-white transition-all"><i
                                            class="fas fa-edit text-xs"></i></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-6 bg-gray-50 border-t border-gray-100">
            {{ $locataires->links() }}
        </div>

        @include('locataires.partials.modal-creation')
    </div>
@endsection
