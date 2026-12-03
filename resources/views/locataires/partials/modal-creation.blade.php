<x-ui.form-modal name="nouveau-locataire" title="Nouveau dossier locataire" description="Les informations nécessaires au bail et au suivi du locataire."
    icon="fa-user-plus" :action="route('locataires.store')" files
    :steps="['Identité', 'Pièce & contact', 'Situation', 'Urgence & pièces']" submit="Ouvrir le dossier" size="sm:max-w-2xl">

    {{-- 1. Identité --}}
    <x-ui.step :index="0" title="Identité du locataire">
        <div class="flex items-center gap-5" x-data="{ apercu: null }">
            <label class="group relative flex h-20 w-20 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full bg-gray-100 ring-1 ring-gray-200 transition hover:ring-gray-300">
                <img x-show="apercu" :src="apercu" alt="" class="h-full w-full object-cover" x-cloak>
                <i x-show="!apercu" class="fa-solid fa-camera text-gray-400 transition-colors group-hover:text-gray-600"></i>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only"
                    @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null">
            </label>
            <div class="text-sm">
                <p class="font-medium text-gray-900">Photo d'identité</p>
                <p class="text-gray-500">Facultative · JPG, PNG ou WebP, 2 Mo maximum.</p>
                <button type="button" x-show="apercu" x-cloak class="mt-1 text-xs text-red-700 hover:underline"
                    @click="apercu = null; $root.querySelector('input[name=photo]').value = ''">Retirer</button>
            </div>
        </div>
        @error('photo')<p class="field-error">{{ $message }}</p>@enderror

        <fieldset>
            <legend class="field-label">Civilité <span class="text-red-600">*</span></legend>
            <div class="grid grid-cols-3 gap-2">
                @foreach (['M' => 'Monsieur', 'Mme' => 'Madame', 'Mlle' => 'Mademoiselle'] as $cle => $libelle)
                    <label>
                        <input type="radio" name="civilite" value="{{ $cle }}" class="peer sr-only" @checked(old('civilite', 'M') === $cle) required>
                        <span class="choice-card justify-center">{{ $libelle }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Nom" for="loc_nom" error="nom" required>
                <input id="loc_nom" name="nom" type="text" value="{{ old('nom') }}" class="field-input uppercase placeholder:normal-case" required autocomplete="off">
            </x-ui.field>
            <x-ui.field label="Prénoms" for="loc_prenoms" error="prenoms" required>
                <input id="loc_prenoms" name="prenoms" type="text" value="{{ old('prenoms') }}" class="field-input" required autocomplete="off">
            </x-ui.field>
            <x-ui.field label="Date de naissance" for="loc_naissance" error="date_naissance" optional>
                <input id="loc_naissance" name="date_naissance" type="date" max="{{ now()->subYears(16)->toDateString() }}" value="{{ old('date_naissance') }}" class="field-input">
            </x-ui.field>
            <x-ui.field label="Lieu de naissance" for="loc_lieu" error="lieu_naissance" optional>
                <input id="loc_lieu" name="lieu_naissance" type="text" value="{{ old('lieu_naissance') }}" class="field-input">
            </x-ui.field>
        </div>

        <x-ui.field label="Situation matrimoniale" for="loc_situation" error="situation_matrimoniale" optional>
            <select id="loc_situation" name="situation_matrimoniale" class="field-input sm:max-w-xs">
                <option value="">Non précisée</option>
                @foreach (['celibataire' => 'Célibataire', 'marie' => 'Marié(e)', 'divorce' => 'Divorcé(e)', 'veuf' => 'Veuf / veuve'] as $cle => $libelle)
                    <option value="{{ $cle }}" @selected(old('situation_matrimoniale') === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        </x-ui.field>
    </x-ui.step>

    {{-- 2. Pièce & contact --}}
    <x-ui.step :index="1" title="Pièce d'identité et coordonnées" description="La pièce est reprise sur le bail ; le numéro doit être unique.">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Type de pièce" for="loc_type_piece" error="type_piece" required>
                <select id="loc_type_piece" name="type_piece" class="field-input" required>
                    @foreach (['cni' => "Carte nationale d'identité", 'passeport' => 'Passeport', 'attestation_identite' => "Attestation d'identité"] as $cle => $libelle)
                        <option value="{{ $cle }}" @selected(old('type_piece', 'cni') === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field label="Numéro de la pièce" for="loc_num_piece" error="numero_piece" required>
                <input id="loc_num_piece" name="numero_piece" type="text" value="{{ old('numero_piece') }}" class="field-input font-mono uppercase" required autocomplete="off">
            </x-ui.field>
            <x-ui.field label="Délivrée le" for="loc_delivrance" error="date_delivrance_piece" optional>
                <input id="loc_delivrance" name="date_delivrance_piece" type="date" max="{{ now()->toDateString() }}" value="{{ old('date_delivrance_piece') }}" class="field-input">
            </x-ui.field>
            <x-ui.field label="Expire le" for="loc_expiration" error="date_expiration_piece" optional>
                <input id="loc_expiration" name="date_expiration_piece" type="date" value="{{ old('date_expiration_piece') }}" class="field-input">
            </x-ui.field>
        </div>
        <x-ui.field label="Lieu de délivrance" for="loc_lieu_piece" error="lieu_delivrance_piece" optional>
            <input id="loc_lieu_piece" name="lieu_delivrance_piece" type="text" value="{{ old('lieu_delivrance_piece') }}" class="field-input">
        </x-ui.field>

        <div class="form-divider"></div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Téléphone principal" for="loc_tel" error="telephone" required>
                <input id="loc_tel" name="telephone" type="tel" inputmode="tel" value="{{ old('telephone') }}" class="field-input" required placeholder="07 08 09 10 11">
            </x-ui.field>
            <x-ui.field label="Second téléphone" for="loc_tel2" error="telephone_secondaire" optional>
                <input id="loc_tel2" name="telephone_secondaire" type="tel" inputmode="tel" value="{{ old('telephone_secondaire') }}" class="field-input">
            </x-ui.field>
        </div>
        <x-ui.field label="E-mail" for="loc_email" error="email" optional>
            <input id="loc_email" name="email" type="email" value="{{ old('email') }}" class="field-input" autocomplete="off">
        </x-ui.field>
    </x-ui.step>

    {{-- 3. Situation professionnelle --}}
    <x-ui.step :index="2" title="Situation professionnelle" description="Utile pour apprécier la solvabilité. Tout est facultatif.">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Profession" for="loc_profession" error="profession">
                <input id="loc_profession" name="profession" type="text" value="{{ old('profession') }}" class="field-input">
            </x-ui.field>
            <x-ui.field label="Revenus mensuels" for="loc_revenus" error="revenus_mensuels">
                <x-ui.money name="revenus_mensuels" id="loc_revenus" step="1000" />
            </x-ui.field>
            <x-ui.field label="Employeur" for="loc_employeur" error="employeur">
                <input id="loc_employeur" name="employeur" type="text" value="{{ old('employeur') }}" class="field-input">
            </x-ui.field>
            <x-ui.field label="Téléphone de l'employeur" for="loc_tel_employeur" error="telephone_employeur">
                <input id="loc_tel_employeur" name="telephone_employeur" type="tel" value="{{ old('telephone_employeur') }}" class="field-input">
            </x-ui.field>
        </div>
        <x-ui.field label="Adresse de l'employeur" for="loc_adr_employeur" error="adresse_employeur">
            <input id="loc_adr_employeur" name="adresse_employeur" type="text" value="{{ old('adresse_employeur') }}" class="field-input">
        </x-ui.field>
    </x-ui.step>

    {{-- 4. Urgence & pièces --}}
    <x-ui.step :index="3" title="Personne à prévenir et pièces jointes">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.field label="Nom" for="loc_urg_nom" error="personne_urgence_nom" class="sm:col-span-1">
                <input id="loc_urg_nom" name="personne_urgence_nom" type="text" value="{{ old('personne_urgence_nom') }}" class="field-input">
            </x-ui.field>
            <x-ui.field label="Téléphone" for="loc_urg_tel" error="personne_urgence_telephone">
                <input id="loc_urg_tel" name="personne_urgence_telephone" type="tel" value="{{ old('personne_urgence_telephone') }}" class="field-input">
            </x-ui.field>
            <x-ui.field label="Lien" for="loc_urg_lien" error="personne_urgence_lien">
                <select id="loc_urg_lien" name="personne_urgence_lien" class="field-input">
                    <option value="">—</option>
                    @foreach (['Conjoint(e)', 'Parent', 'Frère / sœur', 'Ami(e)', 'Collègue', 'Autre'] as $lien)
                        <option value="{{ $lien }}" @selected(old('personne_urgence_lien') === $lien)>{{ $lien }}</option>
                    @endforeach
                </select>
            </x-ui.field>
        </div>

        <x-ui.field label="Pièces justificatives" error="documents.*" hint="Copie de la pièce, bulletins de salaire, attestation de travail…">
            <x-ui.file-input id="loc-documents" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" />
        </x-ui.field>

        <x-ui.field label="Notes internes" for="loc_notes" error="notes" optional>
            <textarea id="loc_notes" name="notes" rows="2" class="field-input" placeholder="Visible uniquement par vous">{{ old('notes') }}</textarea>
        </x-ui.field>
    </x-ui.step>
</x-ui.form-modal>
