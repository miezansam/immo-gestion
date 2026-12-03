@php
    $biensData = $biens->map(fn ($b) => [
        'id' => (string) $b->id,
        'titre' => $b->titre,
        'lieu' => trim($b->quartier . ', ' . $b->commune, ', '),
        'loyer' => (float) $b->prix_loyer,
        'caution' => (float) ($b->prix_caution ?? 0),
    ])->values();
    $locatairesData = $locataires->map(fn ($l) => [
        'id' => (string) $l->id,
        'nom' => trim($l->nom . ' ' . $l->prenoms),
        'tel' => $l->telephone,
    ])->values();
    $modes = \App\Support\Referentiel::MODES_PAIEMENT;
    $icones = ['especes' => 'fa-money-bill-wave', 'mobile_money' => 'fa-mobile-screen', 'virement' => 'fa-building-columns', 'cheque' => 'fa-money-check', 'autre' => 'fa-ellipsis'];
@endphp

<x-ui.form-modal name="nouveau-bail" title="Nouveau bail" description="Le premier loyer est encaissé à la signature et le bien passe en « occupé »."
    icon="fa-file-signature" :action="route('contrats.store')"
    :steps="['Parties', 'Conditions', 'Clauses']" submit="Signer le bail" size="sm:max-w-4xl"
    scope="{
        biens: {{ Js::from($biensData) }},
        locataires: {{ Js::from($locatairesData) }},
        bienId: {{ Js::from((string) old('bien_id', request('bien'))) }},
        locataireId: {{ Js::from((string) old('locataire_id', request('locataire'))) }},
        debut: {{ Js::from(old('date_debut', now()->startOfMonth()->addMonth()->toDateString())) }},
        duree: {{ Js::from((string) old('duree_mois', 12)) }},
        loyer: {{ Js::from((string) old('loyer_mensuel', '')) }},
        caution: {{ Js::from((string) old('caution', '')) }},
        agence: {{ Js::from((string) old('frais_agence', '')) }},
        cautionRecue: {{ Js::from((bool) old('caution_encaissee', ! old('_modal'))) }},
        fraisRecus: {{ Js::from((bool) old('frais_encaisses', ! old('_modal'))) }},
        get bien() { return this.biens.find(b => b.id === this.bienId) || null },
        get locataire() { return this.locataires.find(l => l.id === this.locataireId) || null },
        get fin() {
            if (!this.debut || !(+this.duree > 0)) return null;
            const d = new Date(this.debut + 'T00:00:00');
            const f = new Date(d.getFullYear(), d.getMonth() + (+this.duree), d.getDate());
            f.setDate(f.getDate() - 1);
            return f.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
        },
        get total() { return (+this.loyer || 0) + (this.cautionRecue ? (+this.caution || 0) : 0) + (this.fraisRecus ? (+this.agence || 0) : 0) },
        choisirBien() {
            if (!this.bien) return;
            this.loyer = String(this.bien.loyer || '');
            this.caution = String(this.bien.caution || this.bien.loyer * 2 || '');
        },
    }">

    {{-- 1. Parties --}}
    <x-ui.step :index="0" title="Le bien et le locataire" description="Seuls vos biens disponibles et vos locataires actifs sont proposés.">
        @if ($biens->isEmpty() || $locataires->isEmpty())
            <div class="flex items-start gap-3 rounded-lg border border-ochre-200 bg-ochre-50 p-4 text-sm text-ochre-800">
                <i class="fa-solid fa-circle-info mt-0.5"></i>
                <div>
                    @if ($biens->isEmpty())
                        <p>Aucun bien disponible. <a href="{{ route('biens.index', ['ouvrir' => 'nouveau-bien']) }}" class="font-medium underline">Ajouter un bien</a></p>
                    @endif
                    @if ($locataires->isEmpty())
                        <p>Aucun locataire enregistré. <a href="{{ route('locataires.index', ['ouvrir' => 'nouveau-locataire']) }}" class="font-medium underline">Ouvrir un dossier</a></p>
                    @endif
                </div>
            </div>
        @endif

        <x-ui.field label="Bien loué" for="bail_bien" error="bien_id" required>
            <select id="bail_bien" name="bien_id" class="field-input" required x-model="bienId" @change="choisirBien()">
                <option value="">Choisir un bien disponible</option>
                @foreach ($biens as $bien)
                    <option value="{{ $bien->id }}">{{ $bien->titre }} · {{ $bien->commune }} — {{ number_format($bien->prix_loyer, 0, ',', ' ') }} FCFA</option>
                @endforeach
            </select>
        </x-ui.field>

        <x-ui.field label="Locataire" for="bail_locataire" error="locataire_id" required>
            <select id="bail_locataire" name="locataire_id" class="field-input" required x-model="locataireId">
                <option value="">Choisir un locataire</option>
                @foreach ($locataires as $locataire)
                    <option value="{{ $locataire->id }}">{{ $locataire->nom }} {{ $locataire->prenoms }} · {{ $locataire->telephone }}</option>
                @endforeach
            </select>
        </x-ui.field>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.field label="Prise d'effet" for="bail_debut" error="date_debut" required>
                <input id="bail_debut" name="date_debut" type="date" class="field-input" required x-model="debut">
            </x-ui.field>
            <x-ui.field label="Durée" for="bail_duree" error="duree_mois" required>
                <div class="relative">
                    <input id="bail_duree" name="duree_mois" type="number" min="1" max="120" class="field-input pr-14 tabular" required x-model="duree">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-gray-400">mois</span>
                </div>
                <div class="mt-1.5 flex gap-1.5">
                    @foreach ([6, 12, 24, 36] as $n)
                        <button type="button" @click="duree = '{{ $n }}'" class="rounded-md border px-2 py-0.5 text-xs transition-colors"
                            :class="duree == {{ $n }} ? 'border-ink bg-ink text-white' : 'border-gray-200 text-gray-600 hover:bg-gray-50'">{{ $n }}</button>
                    @endforeach
                </div>
            </x-ui.field>
            <x-ui.field label="Date de signature" for="bail_signature" error="date_signature">
                <input id="bail_signature" name="date_signature" type="date" value="{{ old('date_signature', now()->toDateString()) }}" class="field-input">
            </x-ui.field>
        </div>
        <p class="-mt-2 text-sm text-gray-500" x-show="fin" x-cloak>Fin du bail le <span class="font-medium text-gray-900" x-text="fin"></span>.</p>
    </x-ui.step>

    {{-- 2. Conditions financières --}}
    <x-ui.step :index="1" title="Conditions financières" description="Montants repris depuis la fiche du bien ; vous pouvez les ajuster.">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.field label="Loyer mensuel" for="bail_loyer" error="loyer_mensuel" required>
                <x-ui.money name="loyer_mensuel" id="bail_loyer" model="loyer" required />
            </x-ui.field>
            <x-ui.field label="Caution" for="bail_caution" error="caution" required>
                <x-ui.money name="caution" id="bail_caution" model="caution" required />
            </x-ui.field>
            <x-ui.field label="Frais d'agence" for="bail_agence" error="frais_agence" optional>
                <x-ui.money name="frais_agence" id="bail_agence" model="agence" />
            </x-ui.field>
        </div>

        <div class="divide-y divide-gray-100 rounded-lg border border-gray-200">
            <label class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3">
                <span>
                    <span class="block text-sm font-medium text-gray-900">Caution versée à la signature</span>
                    <span class="block text-xs text-gray-500">Enregistrée comme dépôt de garantie, distinct des loyers.</span>
                </span>
                <input type="checkbox" name="caution_encaissee" value="1" class="peer sr-only" x-model="cautionRecue">
                <span class="switch"></span>
            </label>
            <label class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3" x-show="+agence > 0" x-cloak>
                <span>
                    <span class="block text-sm font-medium text-gray-900">Frais d'agence versés</span>
                    <span class="block text-xs text-gray-500">Enregistrés comme encaissement à part.</span>
                </span>
                <input type="checkbox" name="frais_encaisses" value="1" class="peer sr-only" x-model="fraisRecus">
                <span class="switch"></span>
            </label>
        </div>

        <x-ui.field label="Jour d'échéance" for="bail_jour" error="jour_paiement" required hint="Le loyer est dû chaque mois à cette date (du 1er au 28).">
            <div class="relative sm:max-w-[12rem]">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm text-gray-500">Le</span>
                <input id="bail_jour" name="jour_paiement" type="number" min="1" max="28" value="{{ old('jour_paiement', 5) }}" class="field-input pl-9 pr-20 tabular" required>
                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-sm text-gray-500">du mois</span>
            </div>
        </x-ui.field>

        <fieldset>
            <legend class="field-label">Mode de règlement habituel <span class="text-red-600">*</span></legend>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach (array_slice($modes, 0, 4, true) as $cle => $libelle)
                    <label>
                        <input type="radio" name="mode_paiement" value="{{ $cle }}" class="peer sr-only" @checked(old('mode_paiement', 'mobile_money') === $cle) required>
                        <span class="choice-card">
                            <span class="choice-icon"><i class="fa-solid {{ $icones[$cle] }} text-xs"></i></span>
                            {{ $libelle }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </x-ui.step>

    {{-- 3. Clauses --}}
    <x-ui.step :index="2" title="Clauses et état des lieux" description="Ces éléments figureront sur le contrat PDF.">
        <div class="divide-y divide-gray-100 rounded-lg border border-gray-200">
            <label class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3">
                <span>
                    <span class="block text-sm font-medium text-gray-900">Reconduction tacite</span>
                    <span class="block text-xs text-gray-500">Le bail est renouvelé automatiquement à son terme pour la même durée.</span>
                </span>
                <input type="checkbox" name="renouvellement_automatique" value="1" class="peer sr-only" @checked(old('renouvellement_automatique', true))>
                <span class="switch"></span>
            </label>
            <label class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3">
                <span>
                    <span class="block text-sm font-medium text-gray-900">Animaux autorisés</span>
                    <span class="block text-xs text-gray-500">Le locataire peut détenir des animaux domestiques.</span>
                </span>
                <input type="checkbox" name="animaux_autorises" value="1" class="peer sr-only" @checked(old('animaux_autorises'))>
                <span class="switch"></span>
            </label>
        </div>

        <x-ui.field label="Conditions particulières" for="bail_conditions" error="conditions_particulieres" optional>
            <textarea id="bail_conditions" name="conditions_particulieres" rows="3" class="field-input" placeholder="Ex. : entretien du jardin à la charge du locataire, interdiction de sous-louer…">{{ old('conditions_particulieres') }}</textarea>
        </x-ui.field>

        <div class="grid gap-4 sm:grid-cols-[1fr_12rem]">
            <x-ui.field label="État des lieux d'entrée" for="bail_edl" error="etat_lieux_entree" optional>
                <textarea id="bail_edl" name="etat_lieux_entree" rows="3" class="field-input" placeholder="Peintures, sanitaires, compteurs, clés remises…">{{ old('etat_lieux_entree') }}</textarea>
            </x-ui.field>
            <x-ui.field label="Établi le" for="bail_edl_date" error="date_etat_lieux_entree">
                <input id="bail_edl_date" name="date_etat_lieux_entree" type="date" value="{{ old('date_etat_lieux_entree') }}" class="field-input">
            </x-ui.field>
        </div>

        <x-ui.field label="Notes internes" for="bail_notes" error="notes" optional>
            <textarea id="bail_notes" name="notes" rows="2" class="field-input" placeholder="Visible uniquement par vous">{{ old('notes') }}</textarea>
        </x-ui.field>
    </x-ui.step>

    {{-- Récapitulatif --}}
    <x-slot:aside>
        <p class="text-xs font-medium text-gray-500">Récapitulatif</p>

        <dl class="mt-4 space-y-4 text-sm">
            <div>
                <dt class="text-xs text-gray-500">Bien</dt>
                <dd class="mt-0.5 font-medium text-gray-900" x-text="bien ? bien.titre : '—'"></dd>
                <dd class="text-xs text-gray-500" x-show="bien" x-text="bien?.lieu"></dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Locataire</dt>
                <dd class="mt-0.5 font-medium text-gray-900" x-text="locataire ? locataire.nom : '—'"></dd>
                <dd class="text-xs text-gray-500" x-show="locataire" x-text="locataire?.tel"></dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Durée</dt>
                <dd class="mt-0.5 text-gray-900"><span x-text="duree || '—'"></span> mois</dd>
                <dd class="text-xs text-gray-500" x-show="fin">jusqu'au <span x-text="fin"></span></dd>
            </div>
        </dl>

        <div class="mt-6 rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-xs text-gray-500">À encaisser à la signature</p>
            <dl class="mt-3 space-y-1.5 text-sm tabular">
                <div class="flex justify-between"><dt class="text-gray-500">1er loyer</dt><dd x-text="formatFcfa(loyer)"></dd></div>
                <div class="flex justify-between" :class="!cautionRecue && 'text-gray-400 line-through'"><dt class="text-gray-500">Caution</dt><dd x-text="formatFcfa(caution)"></dd></div>
                <div class="flex justify-between" x-show="+agence > 0" :class="!fraisRecus && 'text-gray-400 line-through'"><dt class="text-gray-500">Frais d'agence</dt><dd x-text="formatFcfa(agence)"></dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-2 text-base font-semibold text-gray-900"><dt>Total</dt><dd x-text="formatFcfa(total)"></dd></div>
            </dl>
        </div>

        <p class="mt-4 text-xs leading-relaxed text-gray-500">Chaque somme cochée est enregistrée comme encaissement. Seul le loyer donne lieu à une quittance.</p>
    </x-slot:aside>
</x-ui.form-modal>
