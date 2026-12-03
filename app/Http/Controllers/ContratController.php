<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Models\Contrat;
use App\Models\Paiement;
use App\Support\Referentiel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContratController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $contrats = $user->contrats()
            ->with(['bien', 'locataire'])
            ->when($request->filled('search'), fn ($q) => $q->recherche($request->search))
            ->when($request->filled('statut') && $request->statut !== 'tous', fn ($q) => $q->where('statut', $request->statut))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $biens = $user->biens()->disponibles()->orderBy('titre')->get();
        $locataires = $user->locataires()->where('actif', true)->orderBy('nom')->get();

        return view('contrats.index', compact('contrats', 'biens', 'locataires'));
    }

    public function store(Request $request)
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'bien_id' => ['required', Rule::exists('biens', 'id')->where('gestionnaire_id', $userId)->whereNull('deleted_at')],
            'locataire_id' => ['required', Rule::exists('locataires', 'id')->where('gestionnaire_id', $userId)->whereNull('deleted_at')],
            'date_debut' => 'required|date',
            'duree_mois' => 'required|integer|min:1|max:120',
            'loyer_mensuel' => 'required|numeric|min:0',
            'caution' => 'required|numeric|min:0',
            'charges_mensuelles' => 'nullable|numeric|min:0',
            'mode_paiement' => 'required|in:' . Referentiel::keys(Referentiel::MODES_PAIEMENT),
            'jour_paiement' => 'required|integer|between:1,28',
            'animaux_autorises' => 'sometimes|boolean',
            'renouvellement_automatique' => 'sometimes|boolean',
            'date_signature' => 'nullable|date',
            'conditions_particulieres' => 'nullable|string|max:5000',
            'date_etat_lieux_entree' => 'nullable|date',
            'frais_agence' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:5000',
            'etat_lieux_entree' => 'nullable|string|max:5000',
            'caution_encaissee' => 'sometimes|boolean',
            'frais_encaisses' => 'sometimes|boolean',
        ], [
            'bien_id.exists' => 'Ce bien ne fait pas partie de votre portefeuille.',
            'locataire_id.exists' => 'Ce locataire ne fait pas partie de votre portefeuille.',
            'jour_paiement.between' => "Le jour d'échéance doit être compris entre le 1er et le 28 du mois.",
        ]);

        $dateDebut = Carbon::parse($validated['date_debut']);

        $validated['date_fin'] = $dateDebut->copy()->addMonthsNoOverflow((int) $validated['duree_mois'])->subDay();
        $validated['gestionnaire_id'] = $userId;
        $validated['statut'] = 'actif';
        $validated['date_signature'] = $validated['date_signature'] ?? now()->toDateString();
        $validated['charges_mensuelles'] = $validated['charges_mensuelles'] ?? 0;
        $validated['frais_agence'] = $validated['frais_agence'] ?? 0;
        $validated['animaux_autorises'] = $request->boolean('animaux_autorises');
        $validated['renouvellement_automatique'] = $request->boolean('renouvellement_automatique');
        $encaissements = [
            'caution' => $request->boolean('caution_encaissee') ? (float) $validated['caution'] : 0,
            'frais_agence' => $request->boolean('frais_encaisses') ? (float) $validated['frais_agence'] : 0,
        ];
        unset($validated['caution_encaissee'], $validated['frais_encaisses']);
        // Le champ texte de l'état des lieux est stocké dans une colonne JSON.
        $validated['etat_lieux_entree'] = filled($validated['etat_lieux_entree'] ?? null)
            ? ['observations' => $validated['etat_lieux_entree']]
            : null;

        $contrat = DB::transaction(function () use ($validated, $dateDebut, $userId, $encaissements) {
            // Verrou sur le bien : deux baux ne peuvent pas être signés en même temps sur le même logement.
            $bien = Bien::whereKey($validated['bien_id'])->lockForUpdate()->firstOrFail();

            if (! $bien->estDisponible()) {
                throw ValidationException::withMessages([
                    'bien_id' => "Le bien « {$bien->titre} » n'est plus disponible.",
                ]);
            }

            $contrat = Contrat::create($validated);
            $bien->update(['statut' => 'occupe']);

            // Le premier loyer est encaissé à la signature.
            Paiement::create([
                'contrat_id' => $contrat->id,
                'locataire_id' => $contrat->locataire_id,
                'bien_id' => $contrat->bien_id,
                'gestionnaire_id' => $userId,
                'type' => 'loyer',
                'type_selection' => 'simple',
                'montant_du' => $contrat->loyer_mensuel,
                'montant_paye' => $contrat->loyer_mensuel,
                'periode_debut' => $dateDebut->copy()->startOfMonth()->toDateString(),
                'periode_fin' => $dateDebut->copy()->endOfMonth()->toDateString(),
                'date_echeance' => $dateDebut->copy()->startOfMonth()->toDateString(),
                'date_paiement' => $validated['date_signature'],
                'mode_paiement' => $contrat->mode_paiement,
                'mois_annee' => ucfirst($dateDebut->locale('fr')->translatedFormat('F Y')),
                'statut' => 'paye',
                'reference_paiement' => 'Premier loyer',
                'notes' => 'Encaissé à la signature du bail.',
            ]);

            // Caution et frais d'agence versés à la signature : tracés comme encaissements distincts.
            foreach ($encaissements as $type => $montant) {
                if ($montant <= 0) {
                    continue;
                }
                Paiement::create([
                    'contrat_id' => $contrat->id,
                    'locataire_id' => $contrat->locataire_id,
                    'bien_id' => $contrat->bien_id,
                    'gestionnaire_id' => $userId,
                    'type' => $type,
                    'type_selection' => 'simple',
                    'montant_du' => $montant,
                    'montant_paye' => $montant,
                    'date_echeance' => $validated['date_signature'],
                    'date_paiement' => $validated['date_signature'],
                    'mode_paiement' => $contrat->mode_paiement,
                    'statut' => 'paye',
                    'reference_paiement' => $type === 'caution' ? 'Dépôt de garantie' : "Frais d'agence",
                    'notes' => 'Versé à la signature du bail.',
                ]);
            }

            return $contrat;
        });

        return redirect()->route('contrats.show', $contrat)
            ->with('success', "Bail {$contrat->numero} signé. Les sommes versées à la signature ont été enregistrées.");
    }

    public function show(Contrat $contrat)
    {
        $this->authorize('view', $contrat);

        $contrat->load(['bien', 'locataire']);

        $paiements = $contrat->paiements()
            ->orderByDesc('periode_debut')
            ->paginate(6);

        return view('contrats.show', compact('contrat', 'paiements'));
    }

    public function generatePDF(Contrat $contrat)
    {
        $this->authorize('view', $contrat);

        $contrat->load(['bien', 'locataire', 'gestionnaire']);

        return Pdf::loadView('contrats.pdf_template', [
            'contrat' => $contrat,
            'date' => now()->format('d/m/Y'),
        ])->download('Contrat_Bail_' . $contrat->numero . '.pdf');
    }

    public function edit(Request $request, Contrat $contrat)
    {
        $this->authorize('update', $contrat);

        $biens = $request->user()->biens()->orderBy('titre')->get();
        $locataires = $request->user()->locataires()->orderBy('nom')->get();

        return view('contrats.edit', compact('contrat', 'biens', 'locataires'));
    }

    public function update(Request $request, Contrat $contrat)
    {
        $this->authorize('update', $contrat);

        $validated = $request->validate([
            'date_debut' => 'required|date',
            'duree_mois' => 'required|integer|min:1|max:120',
            'loyer_mensuel' => 'required|numeric|min:0',
            'caution' => 'required|numeric|min:0',
            'statut' => 'required|in:' . Referentiel::keys(Referentiel::STATUTS_CONTRAT),
            'mode_paiement' => 'required|in:' . Referentiel::keys(Referentiel::MODES_PAIEMENT),
            'jour_paiement' => 'required|integer|between:1,28',
            'animaux_autorises' => 'sometimes|boolean',
            'renouvellement_automatique' => 'sometimes|boolean',
            'frais_agence' => 'nullable|numeric|min:0',
            'etat_lieux_entree' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
            'date_etat_lieux_entree' => 'nullable|date',
            'motif_resiliation' => 'nullable|string|max:2000',
        ]);

        $validated['date_fin'] = Carbon::parse($validated['date_debut'])
            ->addMonthsNoOverflow((int) $validated['duree_mois'])->subDay();
        $validated['renouvellement_automatique'] = $request->boolean('renouvellement_automatique');
        $validated['animaux_autorises'] = $request->boolean('animaux_autorises');
        $validated['frais_agence'] = $validated['frais_agence'] ?? 0;

        if (array_key_exists('etat_lieux_entree', $validated)) {
            $validated['etat_lieux_entree'] = filled($validated['etat_lieux_entree'])
                ? ['observations' => $validated['etat_lieux_entree']]
                : null;
        }

        DB::transaction(function () use ($contrat, $validated) {
            $ancienStatut = $contrat->statut;
            $nouveauStatut = $validated['statut'];
            $bien = $contrat->bien()->lockForUpdate()->first();

            if ($ancienStatut === 'actif' && $nouveauStatut !== 'actif') {
                if ($nouveauStatut === 'resilie') {
                    $validated['date_resiliation'] = now();
                }
                $bien?->update(['statut' => 'disponible']);
            }

            if ($ancienStatut !== 'actif' && $nouveauStatut === 'actif') {
                $autreBailActif = Contrat::where('bien_id', $contrat->bien_id)
                    ->whereKeyNot($contrat->id)
                    ->where('statut', 'actif')
                    ->exists();

                if ($autreBailActif) {
                    throw ValidationException::withMessages([
                        'statut' => 'Un autre bail actif existe déjà sur ce bien.',
                    ]);
                }

                $validated['date_resiliation'] = null;
                $bien?->update(['statut' => 'occupe']);
            }

            $contrat->update($validated);
        });

        return redirect()->route('contrats.show', $contrat)
            ->with('success', 'Le bail a été mis à jour.');
    }

    public function destroy(Contrat $contrat)
    {
        $this->authorize('delete', $contrat);

        DB::transaction(function () use ($contrat) {
            if ($contrat->estActif()) {
                $contrat->bien?->update(['statut' => 'disponible']);
            }

            $contrat->delete();
        });

        return redirect()->route('contrats.index')
            ->with('success', "Le bail {$contrat->numero} a été archivé.");
    }
}
