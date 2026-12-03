@extends('layouts.app')
@section('title', $paiement->numero)
@section('content')
    <div class="p-6 bg-[#F8FAFC] ">
        <div class="max-w-4xl mx-auto">

            {{-- Barre d'actions --}}
            <div class="flex justify-between items-center mb-8">
                <a href="{{ route('paiements.index') }}"
                    class="text-gray-500 hover:text-gray-700 font-bold flex items-center gap-2 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    RETOUR
                </a>
                <div class="flex gap-3">
                    @unless ($paiement->estAnnule())
                        <button type="button" onclick="openModal('annuler-paiement')" class="btn-secondary text-red-700 hover:border-red-200 hover:bg-red-50">
                            <i class="fa-solid fa-ban text-xs"></i> Annuler l'encaissement
                        </button>
                    @endunless
                    @if ($paiement->delivreQuittance())
                    <a href="{{ route('paiements.quittance', $paiement) }}"
                        class="bg-indigo-600 text-white px-6 py-2 rounded-xl font-bold shadow-sm shadow-indigo-100 hover:bg-indigo-700 transition-all flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        IMPRIMER LA QUITTANCE
                    </a>
                    @endif
                </div>
            </div>

            @if ($paiement->estAnnule())
                <div class="mb-6 flex items-start gap-3 rounded-xl border border-gray-200 bg-white p-4 text-sm" role="status">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500"><i class="fa-solid fa-ban text-xs"></i></span>
                    <div>
                        <p class="font-medium text-gray-900">Encaissement annulé le {{ $paiement->annule_le?->format('d/m/Y à H:i') }}{{ $paiement->annulePar ? ' par ' . $paiement->annulePar->nom_complet : '' }}</p>
                        <p class="mt-0.5 text-gray-600">Motif : {{ $paiement->motif_annulation }}</p>
                        <p class="mt-1 text-xs text-gray-500">Il n'est plus compté dans les encaissements{{ $paiement->estLoyer() ? ' et le mois peut être encaissé à nouveau' : '' }}.</p>
                    </div>
                </div>
            @endif

            {{-- Carte principale --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

                {{-- Header --}}
                <div
                    class="bg-ink p-8 text-white flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <p class="text-indigo-300 text-xs font-semibold tracking-normal mb-1">Référence
                            Transaction</p>
                        <h2 class="text-2xl font-semibold">{{ $paiement->numero }}</h2>
                        @if ($paiement->type_selection === 'multiple')
                            <span
                                class="mt-2 inline-block bg-indigo-500/30 text-indigo-200 text-xs font-semibold tracking-normal px-3 py-1 rounded-full">
                                <i class="fas fa-layer-group mr-1"></i> Paiement Multi-Mois
                            </span>
                        @endif
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        @php
                            $statusMap = [
                                'annule' => [
                                    'label' => 'Annulé',
                                    'color' => 'bg-white/10 text-gray-300 border-white/20 line-through',
                                ],
                                'paye' => [
                                    'label' => 'Payé',
                                    'color' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                                ],
                                'partiel' => [
                                    'label' => 'Partiel',
                                    'color' => 'bg-orange-500/20 text-orange-300 border-orange-500/30',
                                ],
                                'en_attente' => [
                                    'label' => 'En attente',
                                    'color' => 'bg-gray-500/20 text-gray-300 border-gray-500/30',
                                ],
                                'retard' => [
                                    'label' => 'En retard',
                                    'color' => 'bg-red-500/20 text-red-300 border-red-500/30',
                                ],
                            ];
                            $s = $statusMap[$paiement->statut] ?? [
                                'label' => $paiement->statut,
                                'color' => 'bg-white/10 text-white border-white/20',
                            ];
                        @endphp
                        <span class="px-4 py-2 rounded-full text-xs font-semibold border {{ $s['color'] }}">
                            {{ $s['label'] }}
                        </span>
                        @if ($paiement->est_en_retard)
                            <span
                                class="px-3 py-1 rounded-full text-xs font-semibold bg-red-500/20 text-red-300 border border-red-500/30">
                                <i class="fas fa-clock mr-1"></i> Paiement tardif
                            </span>
                        @endif
                    </div>
                </div>

                <div class="p-8 grid grid-cols-1 md:grid-cols-2 gap-8">

                    {{-- Infos Locataire & Bien --}}
                    <div class="space-y-5">
                        <div>
                            <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Locataire</p>
                            <p class="font-bold text-lg text-gray-800 ">{{ $paiement->locataire->nom }}
                                {{ $paiement->locataire->prenoms }}</p>
                            <p class="text-sm text-gray-500">{{ $paiement->locataire->telephone }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Bien Immobilier
                            </p>
                            <p class="font-bold text-gray-800">{{ $paiement->bien->titre }}</p>
                            {{-- <p class="text-sm text-gray-500">{{ $paiement->bien->adresse }}</p> --}}
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Contrat</p>
                            <a href="{{ route('contrats.show', $paiement->contrat) }}"
                                class="font-bold text-indigo-600 hover:underline">
                                {{ $paiement->contrat->numero }}
                            </a>
                            <p class="text-xs text-gray-400 mt-1">
                                Jour de paiement défini : <strong>le {{ $paiement->contrat->jour_paiement ?? 5 }} du
                                    mois</strong>
                            </p>
                        </div>
                    </div>

                    {{-- Infos financières --}}
                    <div class="bg-gray-50 rounded-xl p-6 space-y-4">

                        {{-- Période --}}
                        <div class="border-b border-gray-200 pb-3">
                            <p class="text-xs font-semibold text-gray-400 mb-2 tracking-normal">Période concernée
                            </p>
                            @if ($paiement->type_selection === 'multiple' && !empty($paiement->mois_concernes))
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($paiement->mois_concernes as $moisRaw)
                                        @php
                                            $moisFr = [
                                                'January' => 'Janvier',
                                                'February' => 'Février',
                                                'March' => 'Mars',
                                                'April' => 'Avril',
                                                'May' => 'Mai',
                                                'June' => 'Juin',
                                                'July' => 'Juillet',
                                                'August' => 'Août',
                                                'September' => 'Septembre',
                                                'October' => 'Octobre',
                                                'November' => 'Novembre',
                                                'December' => 'Décembre',
                                            ];
                                            $d = \Carbon\Carbon::parse($moisRaw . '-01');
                                            $moisNom =
                                                ($moisFr[$d->format('F')] ?? $d->format('F')) . ' ' . $d->format('Y');
                                        @endphp
                                        <span
                                            class="px-3 py-1 bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-lg">
                                            {{ $moisNom }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="font-bold text-gray-800">{{ $paiement->libelle_periode }}</span>
                            @endif
                        </div>

                        <div class="flex justify-between border-b border-gray-200 pb-3">
                            <span class="text-gray-500 font-medium">Montant Dû</span>
                            <span class="font-bold text-gray-800">
                                {{ number_format($paiement->montant_du, 0, ',', ' ') }} FCFA
                            </span>
                        </div>

                        <div class="flex justify-between border-b border-gray-200 pb-3">
                            <span class="text-indigo-600 font-medium">Montant Payé</span>
                            <span class="font-semibold text-indigo-600 text-lg">
                                {{ number_format($paiement->montant_paye, 0, ',', ' ') }} FCFA
                            </span>
                        </div>

                        @if ($paiement->reste_a_payer > 0)
                            <div class="flex justify-between text-red-500 pt-2">
                                <span class="font-bold text-xs">Reste à Payer</span>
                                <span class="font-semibold">{{ number_format($paiement->reste_a_payer, 0, ',', ' ') }}
                                    FCFA</span>
                            </div>
                        @endif

                        {{-- Retard info --}}
                        @if ($paiement->est_en_retard)
                            @php
                                $jourPaiement = $paiement->contrat->jour_paiement ?? 5;
                                $dateLimite = \Carbon\Carbon::parse($paiement->periode_debut)->setDay(
                                    min($jourPaiement, \Carbon\Carbon::parse($paiement->periode_debut)->daysInMonth),
                                );
                                $joursRetard = $dateLimite->diffInDays($paiement->date_paiement);
                            @endphp
                            <div class="p-3 bg-red-50 rounded-xl border border-red-100">
                                <p class="text-xs font-semibold text-red-600 ">
                                    <i class="fas fa-clock mr-1"></i>
                                    Payé avec {{ $joursRetard }} jour(s) de retard
                                    (échéance : le {{ $dateLimite->format('d/m/Y') }})
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer --}}
                <div class="p-8 border-t border-gray-50 bg-gray-50/30 grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-400 mb-1 tracking-normal">Mode de règlement</p>
                        <p class="font-bold text-gray-700 capitalize">{{ str_replace('_', ' ', $paiement->mode_paiement) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-400 mb-1 tracking-normal">Date d'encaissement
                        </p>
                        <p class="font-bold text-gray-700">
                            {{ \Carbon\Carbon::parse($paiement->date_paiement)->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-400 mb-1 tracking-normal">enregistré
                            par</p>
                        <p class="font-bold text-gray-700">{{ $paiement->gestionnaire->nom ?? 'Système' }}
                            {{ $paiement->gestionnaire->prenoms ?? 'Système' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-400 mb-1 tracking-normal">N°
                            quittance : </p>
                        <p class="font-bold text-gray-700">{{ $paiement->numero_quittance }}</p>
                    </div>
                    @if ($paiement->reference_paiement)
                        <div>
                            <p class="text-xs font-semibold text-gray-400 mb-1 tracking-normal">Référence</p>
                            <p class="font-bold text-gray-700 font-mono text-sm">{{ $paiement->reference_paiement }}</p>
                        </div>
                    @endif
                    @if ($paiement->notes)
                        <div class="col-span-2 md:col-span-4">
                            <p class="text-xs font-semibold text-gray-400 mb-1 tracking-normal">Notes</p>
                            <p class="text-sm text-gray-600 ">{{ $paiement->notes }}</p>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
@unless ($paiement->estAnnule())
    @push('scripts')
        <x-ui.form-modal name="annuler-paiement" title="Annuler cet encaissement ?" icon="fa-ban"
            description="L'encaissement {{ $paiement->numero }} sera conservé dans l'historique mais retiré des totaux."
            :action="route('paiements.annuler', $paiement)" method="PATCH" submit="Confirmer l'annulation" size="sm:max-w-lg">
            <div class="space-y-5">
                <dl class="grid grid-cols-2 gap-3 rounded-lg bg-gray-50 p-4 text-sm">
                    <div><dt class="text-xs text-gray-500">Locataire</dt><dd class="font-medium text-gray-900">{{ $paiement->locataire?->nom }} {{ $paiement->locataire?->prenoms }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Montant</dt><dd class="font-medium tabular text-gray-900">{{ number_format($paiement->montant_paye, 0, ',', ' ') }} FCFA</dd></div>
                    <div><dt class="text-xs text-gray-500">{{ $paiement->estLoyer() ? 'Période' : 'Nature' }}</dt><dd class="text-gray-900">{{ $paiement->libelle_periode }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Quittance</dt><dd class="text-gray-900">{{ $paiement->numero_quittance ?: '—' }}</dd></div>
                </dl>

                @if ($paiement->numero_quittance)
                    <p class="flex items-start gap-2 text-sm text-ochre-700">
                        <i class="fa-solid fa-triangle-exclamation mt-0.5 text-xs"></i>
                        La quittance {{ $paiement->numero_quittance }} ne sera plus téléchargeable. Si elle a déjà été remise au locataire, pensez à la récupérer.
                    </p>
                @endif

                <x-ui.field label="Motif de l'annulation" for="motif_annulation" error="motif_annulation" required hint="Ex. : erreur sur le mois, montant mal saisi, chèque rejeté…">
                    <textarea id="motif_annulation" name="motif_annulation" rows="3" class="field-input" required minlength="5" maxlength="1000">{{ old('motif_annulation') }}</textarea>
                </x-ui.field>
            </div>
        </x-ui.form-modal>
    @endpush
@endunless
@endsection
