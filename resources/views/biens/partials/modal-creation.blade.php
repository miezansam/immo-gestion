@php
    $R = \App\Support\Referentiel::class;
    $equipements = ['Climatisation', 'Groupe électrogène', 'Forage / château d\'eau', 'Gardiennage 24h/24', 'Parking', 'Garage', 'Piscine', 'Jardin', 'Balcon', 'Cuisine équipée', 'Ascenseur', 'Internet / Wi-Fi'];
    $communes = ['Abobo', 'Adjamé', 'Attécoubé', 'Cocody', 'Koumassi', 'Marcory', 'Plateau', 'Port-Bouët', 'Treichville', 'Yopougon', 'Bingerville', 'Anyama', 'Songon'];
@endphp

<x-ui.form-modal name="nouveau-bien" title="Nouveau bien" description="Ajoutez un logement ou un local à votre patrimoine."
    icon="fa-building" :action="route('biens.store')" files
    :steps="['Le bien', 'Adresse', 'Loyer & propriétaire', 'Photos']" submit="Ajouter le bien" size="sm:max-w-2xl">

    {{-- 1. Le bien --}}
    <x-ui.step :index="0" title="Description du bien" description="Ce que verront vos locataires et ce qui figurera sur le bail.">
        <x-ui.field label="Intitulé" for="bien_titre" error="titre" required hint="Ex. : Villa 4 pièces avec jardin, Riviera 3">
            <input id="bien_titre" name="titre" type="text" value="{{ old('titre') }}" class="field-input" required maxlength="255" autocomplete="off">
        </x-ui.field>

        <fieldset>
            <legend class="field-label">Type de bien <span class="text-red-600">*</span></legend>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach ([['villa', 'fa-house'], ['appartement', 'fa-building'], ['studio', 'fa-door-open'], ['bureau', 'fa-briefcase'], ['magasin', 'fa-store'], ['terrain', 'fa-mountain-sun']] as [$cle, $icone])
                    <label>
                        <input type="radio" name="type" value="{{ $cle }}" class="peer sr-only" @checked(old('type', 'appartement') === $cle) required>
                        <span class="choice-card">
                            <span class="choice-icon"><i class="fa-solid {{ $icone }} text-xs"></i></span>
                            {{ $R::TYPES_BIEN[$cle] }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <x-ui.field label="Superficie" for="bien_superficie" error="superficie">
                <div class="relative">
                    <input id="bien_superficie" name="superficie" type="number" min="0" step="0.5" value="{{ old('superficie') }}" class="field-input pr-10 tabular">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-gray-400">m²</span>
                </div>
            </x-ui.field>
            <x-ui.field label="Pièces" for="bien_pieces" error="nombre_pieces">
                <input id="bien_pieces" name="nombre_pieces" type="number" min="0" max="100" value="{{ old('nombre_pieces') }}" class="field-input tabular">
            </x-ui.field>
            <x-ui.field label="Chambres" for="bien_chambres" error="nombre_chambres">
                <input id="bien_chambres" name="nombre_chambres" type="number" min="0" max="100" value="{{ old('nombre_chambres') }}" class="field-input tabular">
            </x-ui.field>
            <x-ui.field label="Salles d'eau" for="bien_sdb" error="nombre_salles_bain">
                <input id="bien_sdb" name="nombre_salles_bain" type="number" min="0" max="100" value="{{ old('nombre_salles_bain') }}" class="field-input tabular">
            </x-ui.field>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Étage" for="bien_etage" error="etage" optional>
                <input id="bien_etage" name="etage" type="number" min="-5" max="200" value="{{ old('etage') }}" class="field-input tabular" placeholder="0 = rez-de-chaussée">
            </x-ui.field>
            <label class="flex cursor-pointer items-center justify-between gap-4 self-end rounded-lg border border-gray-200 px-3.5 py-2.5">
                <span>
                    <span class="block text-sm font-medium text-gray-900">Meublé</span>
                    <span class="block text-xs text-gray-500">Loué avec son mobilier</span>
                </span>
                <input type="checkbox" name="meuble" value="1" class="peer sr-only" @checked(old('meuble'))>
                <span class="switch"></span>
            </label>
        </div>

        <fieldset>
            <legend class="field-label">Équipements</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($equipements as $item)
                    <label>
                        <input type="checkbox" name="equipements[]" value="{{ $item }}" class="peer sr-only" @checked(in_array($item, old('equipements', [])))>
                        <span class="chip">{{ $item }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <x-ui.field label="Description" for="bien_description" error="description" optional>
            <textarea id="bien_description" name="description" rows="3" class="field-input" placeholder="Exposition, état général, points forts…">{{ old('description') }}</textarea>
        </x-ui.field>
    </x-ui.step>

    {{-- 2. Adresse --}}
    <x-ui.step :index="1" title="Où se trouve le bien ?" description="L'adresse figure sur le bail et sur les quittances.">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Commune" for="bien_commune" error="commune" required>
                <input id="bien_commune" name="commune" list="liste-communes" value="{{ old('commune') }}" class="field-input" required autocomplete="off" placeholder="Cocody">
                <datalist id="liste-communes">
                    @foreach ($communes as $commune)
                        <option value="{{ $commune }}">
                    @endforeach
                </datalist>
            </x-ui.field>
            <x-ui.field label="Quartier" for="bien_quartier" error="quartier" required>
                <input id="bien_quartier" name="quartier" type="text" value="{{ old('quartier') }}" class="field-input" required placeholder="Riviera 3">
            </x-ui.field>
        </div>
        <x-ui.field label="Adresse" for="bien_adresse" error="adresse" required hint="Rue, lot, îlot ou repère connu.">
            <input id="bien_adresse" name="adresse" type="text" value="{{ old('adresse') }}" class="field-input" required placeholder="Lot 135, îlot 12, près de la pharmacie">
        </x-ui.field>
        <x-ui.field label="Ville" for="bien_ville" error="ville">
            <input id="bien_ville" name="ville" type="text" value="{{ old('ville', 'Abidjan') }}" class="field-input">
        </x-ui.field>
    </x-ui.step>

    {{-- 3. Loyer & propriétaire --}}
    <x-ui.step :index="2" title="Conditions financières" description="Ces montants seront proposés par défaut lors de la signature du bail."
        x-data="{ loyer: {{ Js::from((string) old('prix_loyer', '')) }}, caution: {{ Js::from((string) old('prix_caution', '')) }} }">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Loyer mensuel" for="bien_loyer" error="prix_loyer" required>
                <x-ui.money name="prix_loyer" id="bien_loyer" model="loyer" required />
            </x-ui.field>
            <x-ui.field label="Caution" for="bien_caution" error="prix_caution">
                <x-ui.money name="prix_caution" id="bien_caution" model="caution" />
                <div class="flex items-center gap-1.5" x-show="Number(loyer) > 0" x-cloak>
                    <span class="text-xs text-gray-500">Proposer :</span>
                    @foreach ([1, 2, 3] as $n)
                        <button type="button" @click="caution = String(loyer * {{ $n }})" class="rounded-md border border-gray-200 px-2 py-0.5 text-xs text-gray-600 hover:border-gray-300 hover:bg-gray-50">{{ $n }} mois</button>
                    @endforeach
                </div>
            </x-ui.field>
            <x-ui.field label="Charges mensuelles" for="bien_charges" error="charges" optional>
                <x-ui.money name="charges" id="bien_charges" :value="old('charges', 0)" />
            </x-ui.field>
            <x-ui.field label="Disponibilité" for="bien_statut" error="statut" required>
                <select id="bien_statut" name="statut" class="field-input" required>
                    <option value="disponible" @selected(old('statut', 'disponible') === 'disponible')>Disponible à la location</option>
                    <option value="reserve" @selected(old('statut') === 'reserve')>Réservé</option>
                    <option value="maintenance" @selected(old('statut') === 'maintenance')>En travaux / maintenance</option>
                </select>
            </x-ui.field>
        </div>

        <div class="form-divider"></div>

        <div>
            <h4 class="text-sm font-semibold text-gray-900">Propriétaire</h4>
            <p class="text-sm text-gray-500">Le bailleur qui vous a confié ce bien.</p>
        </div>
        <x-ui.field label="Nom complet" for="bien_proprietaire" error="nom_proprietaire" required>
            <input id="bien_proprietaire" name="nom_proprietaire" type="text" value="{{ old('nom_proprietaire') }}" class="field-input" required autocomplete="off">
        </x-ui.field>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Téléphone" for="bien_tel_proprio" error="telephone_proprietaire" optional>
                <input id="bien_tel_proprio" name="telephone_proprietaire" type="tel" inputmode="tel" value="{{ old('telephone_proprietaire') }}" class="field-input" placeholder="07 08 09 10 11">
            </x-ui.field>
            <x-ui.field label="E-mail" for="bien_mail_proprio" error="email_proprietaire" optional>
                <input id="bien_mail_proprio" name="email_proprietaire" type="email" value="{{ old('email_proprietaire') }}" class="field-input">
            </x-ui.field>
        </div>
        <x-ui.field label="Date d'acquisition / de mandat" for="bien_acquisition" error="date_acquisition" optional>
            <input id="bien_acquisition" name="date_acquisition" type="date" max="{{ now()->toDateString() }}" value="{{ old('date_acquisition') }}" class="field-input sm:max-w-[14rem]">
        </x-ui.field>
    </x-ui.step>

    {{-- 4. Photos & documents --}}
    <x-ui.step :index="3" title="Photos et documents" description="La première photo sert de couverture. Tout est facultatif et modifiable plus tard.">
        <x-ui.field error="photos.*">
            <x-ui.photo-dropzone id="bien-photos" />
        </x-ui.field>
        <x-ui.field label="Documents" error="documents.*" hint="Titre foncier, ACD, plan, mandat de gestion…">
            <x-ui.file-input id="bien-documents" />
        </x-ui.field>
        <x-ui.field label="Notes internes" for="bien_notes" error="notes" optional>
            <textarea id="bien_notes" name="notes" rows="2" class="field-input" placeholder="Visible uniquement par vous">{{ old('notes') }}</textarea>
        </x-ui.field>
    </x-ui.step>
</x-ui.form-modal>
