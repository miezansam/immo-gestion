@extends('layouts.app')

@section('title', 'Modifier le Bien Patrimonial')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-10 space-y-8">

        {{-- ENTÊTE & NAVIGATION --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <a href="{{ route('biens.index') }}"
                    class="text-xs font-semibold text-indigo-500 tracking-normal flex items-center mb-2 hover:text-indigo-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> Retour au patrimoine
                </a>
                <h1 class="text-4xl font-semibold text-gray-900 tracking-tight">Modifier la fiche Technique</h1>
                <p class="text-emerald-600 font-bold text-xs tracking-normal mt-2 flex items-center">
                    <span class="w-2 h-2 bg-emerald-500 rounded-full mr-2"></span>
                    Référence : <span class="font-mono ml-1">BIE-{{ $bien->id }}</span>
                </p>
            </div>
            <div class="bg-white px-6 py-4 rounded-xl shadow-sm border border-gray-100 flex items-center gap-4">
                <div class="text-right">
                    <p class="text-xs font-semibold text-gray-400 tracking-normal">Dernière mise à jour</p>
                    <p class="text-xs font-bold text-gray-600">{{ $bien->updated_at->format('d/m/Y') }} A
                        {{ $bien->updated_at->format('H:i') }}</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600">
                    <i class="fas fa-history"></i>
                </div>
            </div>
        </div>

        <form action="{{ route('biens.update', $bien->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

                {{-- COLONNE GAUCHE : CARACTÉRISTIQUES --}}
                <div class="lg:col-span-8 space-y-8">

                    {{-- Localisation & Type --}}
                    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                        <h3 class="text-xs font-semibold text-indigo-600 tracking-normal mb-8 flex items-center">
                            <span class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center mr-3"><i
                                    class="fas fa-map-marker-alt"></i></span>
                            Localisation & Identité
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-6 gap-6">
                            <div class="md:col-span-6">
                                <label class="block text-xs font-semibold text-gray-400 mb-2 ml-1">Désignation du
                                    Bien *</label>
                                <input type="text" name="titre" value="{{ old('titre', $bien->titre) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold text-gray-700 focus:ring-2 focus:ring-indigo-500"
                                    required>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 mb-2 ml-1">Commune
                                    *</label>
                                <input type="text" name="commune" value="{{ old('commune', $bien->commune) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold" required>
                            </div>

                            <div class="md:col-span-2">
                                <label
                                    class="block text-xs font-semibold text-gray-400 mb-2 ml-1">Quartier</label>
                                <input type="text" name="quartier" value="{{ old('quartier', $bien->quartier) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-400 mb-2 ml-1">Ville</label>
                                <input type="text" name="ville" value="{{ old('ville', $bien->ville) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                            </div>

                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-400 mb-2 ml-1">Type de
                                    Bien</label>
                                <select name="type"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                                    @foreach (['villa', 'appartement', 'studio', 'magasin', 'bureau', 'terrain'] as $t)
                                        <option value="{{ $t }}" {{ $bien->type == $t ? 'selected' : '' }}>
                                            {{ ucfirst($t) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="md:col-span-3">
                                <label
                                    class="block text-xs font-semibold text-gray-400 mb-2 ml-1">RUE/LOT/ILOT</label>
                                <input type="text" name="adresse" value="{{ old('adresse', $bien->adresse) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                            </div>
                        </div>
                    </div>

                    {{-- Détails Techniques --}}
                    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                        <h3 class="text-xs font-semibold text-emerald-600 tracking-normal mb-8 flex items-center">
                            <span class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center mr-3"><i
                                    class="fas fa-ruler-combined"></i></span>
                            Configuration Technique
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 mb-2">Nombre de
                                    pièces</label>
                                <input type="number" name="nombre_pieces"
                                    value="{{ old('nombre_pieces', $bien->nombre_pieces) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                            </div>
                            <!-- <div>
                                    <label class="block text-xs font-semibold text-gray-400 mb-2">Chambres</label>
                                    <input type="number" name="nombre_chambres" value="{{ old('nombre_chambres', $bien->nombre_chambres) }}" class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                                </div> -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-400 mb-2">Superficie
                                    (m²)</label>
                                <input type="number" name="superficie" value="{{ old('superficie', $bien->superficie) }}"
                                    class="w-full px-5 py-4 bg-gray-50 border-none rounded-xl font-bold">
                            </div>
                        </div>

                        <div class="mt-8">
                            <label
                                class="block text-xs font-semibold text-gray-400 mb-4 tracking-normal">Équipements
                                inclus</label>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                @php $mesEquips = is_array($bien->equipements) ? $bien->equipements : json_decode($bien->equipements, true) ?? []; @endphp
                                @foreach (['Piscine', 'Garage', 'Groupe Élec.', 'Ascenseur', 'Climatisation', 'Sécurité 24h/7', 'Wifi', 'Balcon', 'Cuisine Équipée'] as $item)
                                    <label
                                        class="flex items-center p-3 bg-gray-50 rounded-xl cursor-pointer hover:bg-emerald-50 transition-all border border-transparent has-[:checked]:border-emerald-200 has-[:checked]:bg-emerald-50/50 group">
                                        <input type="checkbox" name="equipements[]" value="{{ $item }}"
                                            {{ in_array($item, $mesEquips) ? 'checked' : '' }}
                                            class="w-4 h-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                        <span
                                            class="ml-2 text-xs font-bold text-gray-400 group-hover:text-emerald-700 ">{{ $item }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Description --}}
                    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100">
                        <label class="block text-xs font-semibold text-gray-400 mb-4 flex items-center">
                            <i class="fas fa-align-left mr-2 text-indigo-500"></i> Description détaillée
                        </label>
                        <textarea name="description" rows="4"
                            class="w-full bg-gray-50 border-none rounded-xl p-6 font-medium text-sm text-gray-600 focus:ring-2 focus:ring-indigo-500">{{ old('description', $bien->description) }}</textarea>
                    </div>
                </div>

                {{-- COLONNE DROITE : STATUT / PRIX / PHOTO --}}
                <div class="lg:col-span-4 space-y-8">

                    {{-- Bloc Financier --}}
                    <div class="bg-gray-900 p-8 rounded-xl shadow-lift text-white relative overflow-hidden">

                        <div class="relative space-y-6">
                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-500 mb-2 tracking-normal">Loyer
                                    Mensuel (HT)</label>
                                <div class="flex items-center bg-white/5 rounded-xl p-4 border border-white/10">
                                    <input type="number" name="prix_loyer"
                                        value="{{ old('prix_loyer', $bien->prix_loyer) }}"
                                        class="bg-transparent border-none w-full p-0 text-3xl font-semibold text-indigo-400 focus:ring-0"
                                        required>
                                    <span class="text-xs font-semibold opacity-30 ml-2">FCFA</span>
                                </div>
                            </div>

                            {{-- <div>
                                <label
                                    class="block text-xs font-semibold text-gray-500 mb-2 tracking-normal">Caution
                                </label>
                                <input type="number" name="prix_caution"
                                    value="{{ old('prix_caution', $bien->prix_caution) }}"
                                    class="w-full bg-white/5 border-none rounded-xl p-4 font-bold text-sm text-gray-300 focus:ring-2 focus:ring-indigo-500">

                                <span class="text-xs text-gray-400 mt-1 block">L'équivalent de 1 à 2 mois de loyer est généralement requis.</span> 

                            </div> --}}

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-500 mb-2 tracking-normal">Statut
                                    du Bien</label>
                                <select name="statut"
                                    class="w-full bg-indigo-600 border-none rounded-xl p-4 font-semibold text-xs tracking-normal cursor-pointer hover:bg-indigo-500 transition-colors">
                                    <option value="disponible" {{ $bien->statut == 'disponible' ? 'selected' : '' }}>✅
                                        Disponible</option>
                                    <option value="occupe" {{ $bien->statut == 'occupe' ? 'selected' : '' }}>🏠 Occupé
                                    </option>
                                    <option value="maintenance" {{ $bien->statut == 'maintenance' ? 'selected' : '' }}>🛠️
                                        Maintenance</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Propriétaire --}}
                    <div class="bg-indigo-50/50 p-8 rounded-xl border border-indigo-100">
                        <h3 class="text-xs font-semibold text-indigo-600 tracking-normal mb-4">Propriétaire
                        </h3>
                        <div class="space-y-3">
                            <input type="text" name="nom_proprietaire"
                                value="{{ old('nom_proprietaire', $bien->nom_proprietaire) }}" placeholder="Nom complet"
                                class="w-full px-5 py-3 bg-white border-none rounded-xl font-bold text-xs shadow-sm">
                            <input type="text" name="telephone_proprietaire"
                                value="{{ old('telephone_proprietaire', $bien->telephone_proprietaire) }}"
                                placeholder="Téléphone"
                                class="w-full px-5 py-3 bg-white border-none rounded-xl font-bold text-xs shadow-sm">
                        </div>
                    </div>

                    {{-- Bloc Photo --}}
                    <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100" x-data="{
                        {{-- On récupère les photos existantes depuis la base de données --}}
                        existingPhotos: {{ json_encode(is_array($bien->photos) ? $bien->photos : json_decode($bien->photos, true) ?? []) }},
                            newPhotos: [],
                            photosToDelete: [],
                            maxPhotos: 5,
                    
                            handleNewFiles(event) {
                                const files = Array.from(event.target.files);
                                const remainingSlot = this.maxPhotos - (this.existingPhotos.length + this.newPhotos.length);
                    
                                files.slice(0, remainingSlot).forEach(file => {
                                    const reader = new FileReader();
                                    reader.onload = (e) => {
                                        this.newPhotos.push({ src: e.target.result, file: file });
                                    };
                                    reader.readAsDataURL(file);
                                });
                            },
                            removeExisting(index) {
                                {{-- On l'ajoute à la liste des suppressions pour le serveur --}}
                                this.photosToDelete.push(this.existingPhotos[index]);
                                {{-- On l'enlève de l'affichage --}}
                                this.existingPhotos.splice(index, 1);
                            },
                            removeNew(index) {
                                this.newPhotos.splice(index, 1);
                            }
                    }">

                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-sm font-semibold text-ink tracking-normal flex items-center">

                                Galerie Photos (Max 5)
                            </h3>
                            <span class="text-xs font-bold text-gray-400"
                                x-text="(existingPhotos.length + newPhotos.length) + '/5 photos'"></span>
                        </div>

                        {{-- Inputs cachés pour communiquer avec le Controller --}}
                        <template x-for="path in photosToDelete">
                            <input type="hidden" name="removed_photos[]" :value="path">
                        </template>

                        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
                            {{-- 1. Affichage des photos déjà présentes sur le serveur --}}
                            <template x-for="(photo, index) in existingPhotos" :key="'old-' + index">
                                <div class="relative aspect-square group">
                                    <img :src="'/storage/' + photo"
                                        class="w-full h-full object-cover rounded-xl border border-gray-100 shadow-sm">
                                    <button type="button" @click="removeExisting(index)"
                                        class="absolute -top-2 -right-2 bg-red-500 text-white w-6 h-6 rounded-full flex items-center justify-center shadow-sm hover:bg-red-600 transition-all opacity-0 group-hover:opacity-100">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                    {{-- On garde une trace des photos maintenues --}}
                                    <input type="hidden" name="old_photos[]" :value="photo">

                                    <template x-if="index === 0">
                                        <span
                                            class="absolute -top-2 -left-2 bg-emerald-500 text-white text-xs font-semibold px-2 py-1 rounded-lg shadow-sm">Icône</span>
                                    </template>
                                </div>
                            </template>

                            {{-- 2. Prévisualisation des nouvelles photos sélectionnées --}}
                            <template x-for="(img, index) in newPhotos" :key="'new-' + index">
                                <div class="relative aspect-square group border-2 border-indigo-200 rounded-xl p-1">
                                    <img :src="img.src" class="w-full h-full object-cover rounded-xl shadow-sm">
                                    <button type="button" @click="removeNew(index)"
                                        class="absolute -top-2 -right-2 bg-red-500 text-white w-6 h-6 rounded-full flex items-center justify-center shadow-sm hover:bg-red-600 transition-all">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                    <template x-if="existingPhotos.length === 0 && index === 0">
                                        <span
                                            class="absolute -top-2 -left-2 bg-emerald-500 text-white text-xs font-semibold px-2 py-1 rounded-lg shadow-sm">Nouvelle
                                            Icône</span>
                                    </template>
                                </div>
                            </template>

                            {{-- 3. Bouton Ajouter (si < 5) --}}
                            <template x-if="(existingPhotos.length + newPhotos.length) < maxPhotos">
                                <label
                                    class="relative aspect-square flex flex-col items-center justify-center border-2 border-dashed border-indigo-100 rounded-xl cursor-pointer hover:bg-indigo-50 transition-all group">
                                    <i
                                        class="fas fa-plus text-indigo-300 group-hover:text-indigo-500 transition-colors"></i>
                                    <span class="text-xs font-semibold text-indigo-300 mt-2">Ajouter</span>
                                    <input type="file" name="photos[]" multiple accept="image/*" class="hidden"
                                        @change="handleNewFiles">
                                </label>
                            </template>
                        </div>
                    </div>

                    {{-- Zone d'upload --}}
                    <!-- <div class="relative group" x-show="existingPhotos.length < maxPhotos">
                            <label class="flex flex-col items-center justify-center w-full py-8 border-2 border-dashed border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition-colors">
                                <i class="fas fa-plus-circle text-gray-300 text-2xl mb-2 group-hover:text-indigo-400"></i>
                                <span class="text-xs font-semibold text-gray-400 tracking-tight">Ajouter des photos</span>
                                <input type="file" name="photos[]" multiple accept="image/*" class="hidden" @change="handleNewFiles">
                            </label>
                        </div> -->

                    <p class="text-xs text-gray-400 text-center">
                        Note : La première photo de la liste reste l'icône principale.
                        <br>Pour changer l'icône, téléchargez une nouvelle galerie complète.
                    </p>

                </div>
            </div>
            <br>
            {{-- Section Actions --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                <div class="flex flex-col lg:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600">
                            <i class="fas fa-save text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-ink tracking-tight">
                                Prêt à mettre à jour ?
                            </h3>
                            <p class="text-sm text-gray-500">
                                Vérifiez vos modifications avant de sauvegarder
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 w-full lg:w-auto">
                        {{-- Bouton Annuler --}}
                        <a href="{{ route('biens.index') }}"
                            class="flex-1 lg:flex-none px-8 py-4 bg-gray-100 text-gray-700 rounded-xl font-semibold text-sm tracking-normal hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-times"></i>
                            Annuler
                        </a>

                        {{-- Bouton Aperçu --}}
                        {{-- <button type="button"
                                onclick="alertWithSweetAlert('Fonctionnalité d\'aperçu à venir', 'info')"
                                class="flex-1 lg:flex-none px-8 py-4 bg-blue-500 text-white rounded-xl font-semibold text-sm tracking-normal hover:bg-blue-600 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-eye"></i>
                            Aperçu
                        </button> --}}

                        {{-- Bouton Principal --}}
                        <button type="submit"
                            class="flex-1 lg:flex-none px-8 py-4 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl font-semibold text-sm tracking-normal shadow-lift shadow-emerald-100 hover:shadow-lift hover:shadow-emerald-200 hover:-translate-y-1 transition-all duration-300 flex items-center justify-center gap-2 group">
                            <i class="fas fa-save group-hover:scale-110 transition-transform"></i>
                            Mettre à jour le bien
                            <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                        </button>
                    </div>
                </div>

                {{-- Informations supplémentaires --}}
                {{-- <div class="mt-6 pt-6 border-t border-gray-100">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
                        <div class="flex items-center justify-center gap-2 text-sm text-gray-500">
                            <i class="fas fa-clock text-indigo-400"></i>
                            <span>Dernière sauvegarde: {{ $bien->updated_at->diffForHumans() }}</span>
                        </div>
                        <div class="flex items-center justify-center gap-2 text-sm text-gray-500">
                            <i class="fas fa-user text-emerald-400"></i>
                            <span>Modifié par: {{ auth()->user()->nom }} {{ auth()->user()->prenoms }}</span>
                        </div>
                        <div class="flex items-center justify-center gap-2 text-sm text-gray-500">
                            <i class="fas fa-shield-alt text-orange-400"></i>
                            <span>Modifications sauvegardées automatiquement</span>
                        </div>
                    </div>
                </div> --}}
            </div>
    </div>
    </div>
    </form>
    </div>
@endsection
