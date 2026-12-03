@php
    $contratsData = $contratsActifs->map(fn ($c) => [
        'id' => $c->id,
        'numero' => $c->numero,
        'locataire' => trim(($c->locataire?->nom ?? '') . ' ' . ($c->locataire?->prenoms ?? '')),
        'bien' => $c->bien?->titre,
        'lieu' => trim(($c->bien?->quartier ?? '') . ', ' . ($c->bien?->commune ?? ''), ', '),
        'loyer' => (float) $c->loyer_mensuel,
        'debut' => $c->date_debut->format('Y-m'),
        'fin' => $c->date_fin->format('Y-m'),
    ])->values();

    // { contratId: { 'YYYY-MM': { statut, reste } } }
    $existantsData = $paiementsExistants
        ->filter(fn ($p) => $p->periode_debut)
        ->groupBy('contrat_id')
        ->map(fn ($liste) => $liste->mapWithKeys(fn ($p) => [
            $p->periode_debut->format('Y-m') => ['statut' => $p->statut, 'reste' => (float) $p->reste_a_payer],
        ]));

    $ancien = [
        'contrat_id' => old('contrat_id', request('bail')),
        'type_selection' => old('type_selection'),
        'mois_annee' => old('mois_annee'),
        'mois_multiples' => old('mois_multiples', []),
        'montant_paye' => old('montant_paye'),
    ];
    $modes = \App\Support\Referentiel::MODES_PAIEMENT;
    $icones = ['especes' => 'fa-money-bill-wave', 'mobile_money' => 'fa-mobile-screen', 'virement' => 'fa-building-columns', 'cheque' => 'fa-money-check'];
@endphp

<x-ui.form-modal name="encaissement" title="Encaisser un loyer" description="Un mois, un acompte ou plusieurs mois d'avance."
    icon="fa-receipt" :action="route('paiements.store')" submit="Enregistrer l'encaissement" size="sm:max-w-4xl"
    scope="encaissement({ contrats: {{ Js::from($contratsData) }}, existants: {{ Js::from($existantsData) }}, old: {{ Js::from($ancien) }} })"
    x-bind:disabled="!pret">

    <div class="space-y-6">
        @if ($contratsActifs->isEmpty())
            <div class="flex items-start gap-3 rounded-lg border border-ochre-200 bg-ochre-50 p-4 text-sm text-ochre-800">
                <i class="fa-solid fa-circle-info mt-0.5"></i>
                <p>Aucun bail actif. <a href="{{ route('contrats.index', ['ouvrir' => 'nouveau-bail']) }}" class="font-medium underline">Signer un bail</a> pour pouvoir encaisser des loyers.</p>
            </div>
        @endif

        {{-- Bail --}}
        <x-ui.field label="Bail concerné" for="enc_contrat" error="contrat_id" required>
            <select id="enc_contrat" name="contrat_id" class="field-input" required x-model="contratId">
                <option value="">Choisir un locataire</option>
                @foreach ($contratsActifs as $contrat)
                    <option value="{{ $contrat->id }}">{{ $contrat->locataire?->nom }} {{ $contrat->locataire?->prenoms }} — {{ $contrat->bien?->titre }}</option>
                @endforeach
            </select>
            <p class="field-hint" x-show="contrat" x-cloak>
                Loyer <span class="font-medium text-gray-700" x-text="fcfa(contrat?.loyer)"></span>
                · bail <span class="font-mono" x-text="contrat?.numero"></span>
            </p>
        </x-ui.field>

        {{-- Période --}}
        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                <span class="field-label mb-0">Période <span class="text-red-600">*</span></span>
                <div class="inline-flex rounded-lg bg-gray-100 p-0.5 text-sm" role="radiogroup" aria-label="Type de sélection">
                    <label class="cursor-pointer">
                        <input type="radio" name="type_selection" value="simple" class="peer sr-only" x-model="mode">
                        <span class="block rounded-md px-3 py-1 text-gray-600 transition-all peer-checked:bg-white peer-checked:text-gray-900 peer-checked:shadow-sm">Un mois</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="type_selection" value="multiple" class="peer sr-only" x-model="mode">
                        <span class="block rounded-md px-3 py-1 text-gray-600 transition-all peer-checked:bg-white peer-checked:text-gray-900 peer-checked:shadow-sm">Plusieurs mois</span>
                    </label>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200">
                <div class="flex items-center justify-between border-b border-gray-100 px-3 py-2">
                    <button type="button" class="btn-icon h-8 w-8" @click="changerAnnee(-1)" :disabled="!peutReculer" :class="!peutReculer && 'opacity-30'" aria-label="Année précédente">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </button>
                    <span class="text-sm font-semibold tabular text-gray-900" x-text="annee"></span>
                    <button type="button" class="btn-icon h-8 w-8" @click="changerAnnee(1)" :disabled="!peutAvancer" :class="!peutAvancer && 'opacity-30'" aria-label="Année suivante">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>
                </div>

                <div class="relative p-3">
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6" :class="!contrat && 'pointer-events-none opacity-40'">
                        <template x-for="m in grille" :key="m.cle">
                            <button type="button" @click="choisir(m)"
                                :disabled="m.hors || m.statut === 'paye'"
                                :aria-pressed="m.selectionne"
                                class="relative flex flex-col items-center rounded-lg border px-2 py-2.5 text-center transition-all duration-200"
                                :class="{
                                    'border-transparent bg-gray-50 text-gray-300 cursor-not-allowed': m.hors,
                                    'border-transparent bg-brand-50 text-brand-700 cursor-not-allowed': !m.hors && m.statut === 'paye',
                                    'border-ink bg-ink text-white shadow-sm': !m.hors && m.statut !== 'paye' && m.selectionne,
                                    'border-ochre-300 bg-ochre-50 text-ochre-800 hover:border-ochre-400': !m.hors && m.statut === 'partiel' && !m.selectionne,
                                    'border-gray-200 bg-white text-gray-800 hover:border-gray-400': !m.hors && !m.statut && !m.selectionne,
                                }">
                                <span class="text-sm font-medium" x-text="moisCourt[m.index]"></span>
                                <span class="mt-0.5 text-[11px] leading-none"
                                    :class="m.selectionne ? 'text-white/70' : ''"
                                    x-text="m.hors ? '—' : (m.statut === 'paye' ? 'Soldé' : (m.statut === 'partiel' ? 'Reste ' + Math.round(m.reste / 1000) + 'k' : (m.selectionne ? 'Choisi' : 'À régler')))"></span>
                                <span x-show="m.courant" class="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-ochre-400" title="Mois en cours"></span>
                                <i x-show="!m.hors && m.statut === 'paye'" class="fa-solid fa-check absolute left-1.5 top-1.5 text-[9px]"></i>
                            </button>
                        </template>
                    </div>
                    <p x-show="!contrat" class="absolute inset-0 flex items-center justify-center text-sm text-gray-500">Choisissez d'abord un bail.</p>
                </div>

                <div class="flex flex-wrap gap-x-4 gap-y-1 border-t border-gray-100 px-3 py-2 text-xs text-gray-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-ink"></span> Sélectionné</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-ochre-300"></span> Acompte versé</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-brand-200"></span> Soldé</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-ochre-400"></span> Mois en cours</span>
                </div>
            </div>

            {{-- Valeurs envoyées --}}
            <input type="hidden" name="mois_annee" :value="simple" :disabled="mode !== 'simple'">
            <template x-for="cle in (mode === 'multiple' ? multiples : [])" :key="cle">
                <input type="hidden" name="mois_multiples[]" :value="cle">
            </template>

            @if ($errors->has('mois_annee') || $errors->has('mois_multiples') || $errors->has('mois_multiples.*'))
                <p class="field-error" role="alert">{{ $errors->first('mois_annee') ?: $errors->first('mois_multiples') ?: $errors->first('mois_multiples.*') }}</p>
            @endif

            <template x-if="mode === 'simple' && infoMoisSimple()">
                <p class="mt-2 flex items-center gap-2 text-sm" :class="infoMoisSimple().ton === 'warning' ? 'text-ochre-700' : 'text-gray-600'">
                    <i class="fa-solid text-xs" :class="infoMoisSimple().ton === 'warning' ? 'fa-circle-half-stroke' : 'fa-circle-info'"></i>
                    <span x-text="infoMoisSimple().texte"></span>
                </p>
            </template>

            <div x-show="mode === 'multiple' && multiples.length" x-cloak class="mt-3 flex flex-wrap gap-1.5">
                <template x-for="cle in multiples" :key="cle">
                    <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 bg-white py-0.5 pl-2.5 pr-1 text-xs text-gray-700">
                        <span x-text="libelle(cle)"></span>
                        <button type="button" @click="retirer(cle)" class="flex h-4 w-4 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-700" :aria-label="'Retirer ' + libelle(cle)">
                            <i class="fa-solid fa-xmark text-[9px]"></i>
                        </button>
                    </span>
                </template>
            </div>
        </div>

        {{-- Montant et date --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field label="Montant reçu" for="enc_montant" error="montant_paye" required>
                <x-ui.money name="montant_paye" id="enc_montant" model="montant" required step="500" :apercu="false"
                    x-bind:max="totalDu || null" x-bind:readonly="mode === 'multiple'" x-on:input="montantManuel = true" />
                <p class="mt-1.5 text-xs" x-show="nbMois" x-cloak
                    :class="estAcompte ? 'text-ochre-700' : (Number(montant) > totalDu ? 'text-red-700' : 'text-gray-500')"
                    x-text="Number(montant) > totalDu ? 'Le montant dépasse le reste dû (' + fcfa(totalDu) + ').' : (estAcompte ? fcfa(montant) + ' · acompte, il restera ' + fcfa(reste) + '.' : fcfa(montant) + (nbMois > 1 ? ' · ' + nbMois + ' mois soldés.' : ' · le mois sera soldé.'))"></p>
            </x-ui.field>
            <x-ui.field label="Date d'encaissement" for="enc_date" error="date_paiement" required>
                <input id="enc_date" name="date_paiement" type="date" max="{{ now()->toDateString() }}" value="{{ old('date_paiement', now()->toDateString()) }}" class="field-input" required>
            </x-ui.field>
        </div>

        {{-- Mode --}}
        <fieldset x-data="{ mp: @js(old('mode_paiement', 'mobile_money')) }">
            <legend class="field-label">Moyen de paiement <span class="text-red-600">*</span></legend>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ($icones as $cle => $icone)
                    <label>
                        <input type="radio" name="mode_paiement" value="{{ $cle }}" class="peer sr-only" x-model="mp" required>
                        <span class="choice-card">
                            <span class="choice-icon"><i class="fa-solid {{ $icone }} text-xs"></i></span>
                            {{ $modes[$cle] }}
                        </span>
                    </label>
                @endforeach
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-ui.field label="Référence" for="enc_reference" error="reference_paiement" optional>
                    <input id="enc_reference" name="reference_paiement" type="text" value="{{ old('reference_paiement') }}" class="field-input"
                        :placeholder="{ mobile_money: 'ID de transaction Orange, MTN, Moov ou Wave', virement: 'Référence du virement', cheque: 'N° du chèque et banque', especes: 'N° du reçu manuscrit' }[mp]">
                </x-ui.field>
                <x-ui.field label="Note" for="enc_notes" error="notes" optional>
                    <input id="enc_notes" name="notes" type="text" value="{{ old('notes') }}" class="field-input" placeholder="Ex. : réglé par le conjoint">
                </x-ui.field>
            </div>
        </fieldset>
    </div>

    {{-- Récapitulatif --}}
    <x-slot:aside>
        <p class="text-xs font-medium text-gray-500">Récapitulatif</p>
        <dl class="mt-4 space-y-4 text-sm">
            <div>
                <dt class="text-xs text-gray-500">Locataire</dt>
                <dd class="mt-0.5 font-medium text-gray-900" x-text="contrat ? contrat.locataire : '—'"></dd>
                <dd class="text-xs text-gray-500" x-show="contrat" x-text="contrat ? contrat.bien + ' · ' + contrat.lieu : ''"></dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Période</dt>
                <dd class="mt-0.5 text-gray-900" x-show="nbMois === 0">—</dd>
                <dd class="mt-0.5 text-gray-900" x-show="mode === 'simple' && simple" x-text="libelle(simple)"></dd>
                <dd class="mt-0.5 text-gray-900" x-show="mode === 'multiple' && multiples.length" x-text="multiples.length + ' mois'"></dd>
            </div>
        </dl>

        <div class="mt-6 rounded-xl border border-gray-200 bg-white p-4">
            <dl class="space-y-1.5 text-sm tabular">
                <div class="flex justify-between"><dt class="text-gray-500">Dû</dt><dd x-text="fcfa(totalDu)"></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Reçu</dt><dd x-text="fcfa(montant)"></dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-2 font-semibold text-gray-900"><dt>Reste</dt><dd x-text="fcfa(reste)"></dd></div>
            </dl>
            <p class="mt-3 flex items-center gap-2 text-xs" x-show="pret" x-cloak :class="reste > 0 ? 'text-ochre-700' : 'text-brand-700'">
                <i class="fa-solid" :class="reste > 0 ? 'fa-circle-half-stroke' : 'fa-file-circle-check'"></i>
                <span x-text="reste > 0 ? 'Acompte : pas de quittance avant le solde.' : (nbMois > 1 ? nbMois + ' quittances seront disponibles.' : 'La quittance sera disponible.')"></span>
            </p>
        </div>
    </x-slot:aside>
</x-ui.form-modal>
