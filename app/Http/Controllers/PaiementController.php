<?php

namespace App\Http\Controllers;

use App\Models\Contrat;
use App\Models\Paiement;
use App\Support\Referentiel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaiementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->input('search'));

        $paiements = $user->paiements()
            ->with(['locataire', 'bien', 'contrat'])
            ->when($request->filled('statut') && $request->statut !== 'tous', fn ($q) => $q->where('statut', $request->statut))
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($q) use ($like) {
                    $q->where('numero', 'like', $like)
                        ->orWhere('mois_annee', 'like', $like)
                        ->orWhereHas('locataire', fn ($l) => $l->where('nom', 'like', $like)->orWhere('prenoms', 'like', $like))
                        ->orWhereHas('bien', fn ($b) => $b->where('titre', 'like', $like)
                            ->orWhere('commune', 'like', $like)
                            ->orWhere('quartier', 'like', $like));
                });
            })
            ->latest('date_paiement')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $contratsActifs = $user->contrats()->actifs()->with(['locataire', 'bien'])->get();

        $paiementsExistants = Paiement::whereIn('contrat_id', $contratsActifs->pluck('id'))
            ->where('type', 'loyer')
            ->where('statut', '!=', 'annule')
            ->get(['contrat_id', 'periode_debut', 'mois_annee', 'statut', 'reste_a_payer']);

        // Indicateurs sur les loyers uniquement : la caution est un dépôt, pas une recette.
        $base = $user->paiements()->where('type', 'loyer')->where('statut', '!=', 'annule');
        $totalEncaisse = (clone $base)->sum('montant_paye');
        $totalReliquat = (clone $base)->sum('reste_a_payer');
        $totalTransactions = (clone $base)->count();
        $encaisseMois = (clone $base)
            ->whereBetween('date_paiement', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('montant_paye');

        return view('paiements.index', compact(
            'paiements',
            'contratsActifs',
            'paiementsExistants',
            'totalEncaisse',
            'totalReliquat',
            'totalTransactions',
            'encaisseMois'
        ));
    }

    public function store(Request $request)
    {
        $userId = $request->user()->id;

        $request->validate([
            'contrat_id' => ['required', Rule::exists('contrats', 'id')
                ->where('gestionnaire_id', $userId)
                ->where('statut', 'actif')
                ->whereNull('deleted_at')],
            'montant_paye' => 'required|numeric|min:1',
            'date_paiement' => 'required|date|before_or_equal:today',
            'mode_paiement' => 'required|in:' . Referentiel::keys(Referentiel::MODES_PAIEMENT),
            'type_selection' => 'required|in:simple,multiple',
            'mois_annee' => 'required_if:type_selection,simple|nullable|date_format:Y-m',
            'mois_multiples' => 'required_if:type_selection,multiple|array|min:1|max:24',
            'mois_multiples.*' => 'date_format:Y-m',
            'reference_paiement' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ], [
            'contrat_id.exists' => "Ce bail n'est pas actif ou n'appartient pas à votre portefeuille.",
            'date_paiement.before_or_equal' => "La date d'encaissement ne peut pas être dans le futur.",
        ]);

        $contrat = Contrat::findOrFail($request->contrat_id);

        $message = DB::transaction(fn () => $request->type_selection === 'simple'
            ? $this->encaisserUnMois($request, $contrat)
            : $this->encaisserPlusieursMois($request, $contrat));

        return redirect()->route('paiements.index')->with('success', $message);
    }

    /**
     * Encaissement d'un seul mois, éventuellement partiel ou en complément d'un acompte.
     */
    private function encaisserUnMois(Request $request, Contrat $contrat): string
    {
        $mois = Carbon::createFromFormat('Y-m', $request->mois_annee)->startOfMonth();
        $moisAnnee = $this->libelleMois($mois);
        $montant = (float) $request->montant_paye;

        $existant = $this->paiementDuMois($contrat, $moisAnnee);

        if ($existant?->estPaye()) {
            throw ValidationException::withMessages([
                'mois_annee' => "Le loyer de {$moisAnnee} est déjà soldé.",
            ]);
        }

        if ($existant) {
            if ($montant > (float) $existant->reste_a_payer) {
                throw ValidationException::withMessages([
                    'montant_paye' => 'Le montant dépasse le reste à payer pour ' . $moisAnnee
                        . ' (' . number_format($existant->reste_a_payer, 0, ',', ' ') . ' FCFA).',
                ]);
            }

            $this->completer($existant, $montant, $request);

            return $existant->estPaye()
                ? "Loyer de {$moisAnnee} soldé. La quittance est disponible."
                : "Acompte enregistré pour {$moisAnnee}. Reste dû : {$existant->reste_a_payer_format}.";
        }

        $montantDu = (float) $contrat->loyer_mensuel;

        if ($montant > $montantDu) {
            throw ValidationException::withMessages([
                'montant_paye' => 'Le montant dépasse le loyer mensuel (' . $contrat->loyer_mensuel_format
                    . '). Utilisez la sélection de plusieurs mois pour une avance.',
            ]);
        }

        $paiement = $this->creerPaiement($contrat, $mois, $request, [
            'type_selection' => 'simple',
            'montant_paye' => $montant,
            'statut' => $montant >= $montantDu ? 'paye' : 'partiel',
            'reference_paiement' => $request->reference_paiement,
        ]);

        return $paiement->estPaye()
            ? "Loyer de {$moisAnnee} encaissé. La quittance est disponible."
            : "Acompte enregistré pour {$moisAnnee}. Reste dû : {$paiement->reste_a_payer_format}.";
    }

    /**
     * Encaissement groupé : chaque mois est soldé intégralement.
     */
    private function encaisserPlusieursMois(Request $request, Contrat $contrat): string
    {
        $crees = $completes = $ignores = [];

        $moisListe = collect($request->mois_multiples)->unique()->sort()->values();

        foreach ($moisListe as $moisRaw) {
            $mois = Carbon::createFromFormat('Y-m', $moisRaw)->startOfMonth();
            $moisAnnee = $this->libelleMois($mois);
            $existant = $this->paiementDuMois($contrat, $moisAnnee);

            if ($existant?->estPaye()) {
                $ignores[] = $moisAnnee;
                continue;
            }

            if ($existant) {
                $this->completer($existant, (float) $existant->reste_a_payer, $request);
                $completes[] = $moisAnnee;
                continue;
            }

            $this->creerPaiement($contrat, $mois, $request, [
                'type_selection' => 'multiple',
                'mois_concernes' => $moisListe->all(),
                'montant_paye' => $contrat->loyer_mensuel,
                'statut' => 'paye',
                'reference_paiement' => $request->reference_paiement,
            ]);
            $crees[] = $moisAnnee;
        }

        if (empty($crees) && empty($completes)) {
            throw ValidationException::withMessages([
                'mois_multiples' => 'Tous les mois sélectionnés sont déjà soldés : ' . implode(', ', $ignores) . '.',
            ]);
        }

        return collect([
            $crees ? count($crees) . ' mois encaissé(s) : ' . implode(', ', $crees) . '.' : null,
            $completes ? count($completes) . ' solde(s) réglé(s) : ' . implode(', ', $completes) . '.' : null,
            $ignores ? 'Déjà soldé(s), ignoré(s) : ' . implode(', ', $ignores) . '.' : null,
        ])->filter()->implode(' ');
    }

    private function paiementDuMois(Contrat $contrat, string $moisAnnee): ?Paiement
    {
        return Paiement::where('contrat_id', $contrat->id)
            ->where('type', 'loyer')
            ->where('mois_annee', $moisAnnee)
            ->where('statut', '!=', 'annule')
            ->lockForUpdate()
            ->first();
    }

    private function completer(Paiement $paiement, float $montant, Request $request): void
    {
        $nouveauMontant = (float) $paiement->montant_paye + $montant;
        $reste = max(0, (float) $paiement->montant_du - $nouveauMontant);
        $dateComplement = Carbon::parse($request->date_paiement)->format('d/m/Y');

        $historique = trim(($paiement->notes ? $paiement->notes . "\n" : '')
            . "Versement de " . number_format($montant, 0, ',', ' ') . " FCFA le {$dateComplement}"
            . ($request->filled('notes') ? ' — ' . $request->notes : '') . '.');

        $paiement->update([
            'montant_paye' => $nouveauMontant,
            'reste_a_payer' => $reste,
            'statut' => $reste <= 0 ? 'paye' : 'partiel',
            'date_paiement' => $request->date_paiement,
            'mode_paiement' => $request->mode_paiement,
            'notes' => $historique,
        ]);
    }

    private function creerPaiement(Contrat $contrat, Carbon $mois, Request $request, array $attributs): Paiement
    {
        $jour = min((int) ($contrat->jour_paiement ?: 1), $mois->daysInMonth);

        return Paiement::create(array_merge([
            'contrat_id' => $contrat->id,
            'locataire_id' => $contrat->locataire_id,
            'bien_id' => $contrat->bien_id,
            'gestionnaire_id' => $request->user()->id,
            'type' => 'loyer',
            'montant_du' => $contrat->loyer_mensuel,
            'periode_debut' => $mois->copy()->startOfMonth()->toDateString(),
            'periode_fin' => $mois->copy()->endOfMonth()->toDateString(),
            'date_echeance' => $mois->copy()->day($jour)->toDateString(),
            'date_paiement' => $request->date_paiement,
            'mode_paiement' => $request->mode_paiement,
            'mois_annee' => $this->libelleMois($mois),
            'notes' => $request->notes,
        ], $attributs));
    }

    private function libelleMois(Carbon $mois): string
    {
        return ucfirst($mois->copy()->locale('fr')->translatedFormat('F Y'));
    }

    public function show(Paiement $paiement)
    {
        $this->authorize('view', $paiement);

        $paiement->load(['locataire', 'bien', 'contrat', 'gestionnaire', 'annulePar']);

        return view('paiements.show', compact('paiement'));
    }

    /**
     * Annule un encaissement saisi par erreur. Le paiement est conservé pour l'historique,
     * sort des totaux, et le mois concerné redevient payable.
     */
    public function annuler(Request $request, Paiement $paiement)
    {
        $this->authorize('update', $paiement);

        if ($paiement->estAnnule()) {
            return back()->with('error', 'Cet encaissement est déjà annulé.');
        }

        $data = $request->validate([
            'motif_annulation' => 'required|string|min:5|max:1000',
        ], [
            'motif_annulation.required' => "Indiquez le motif de l'annulation.",
            'motif_annulation.min' => 'Le motif doit être un peu plus précis.',
        ]);

        $paiement->annuler($data['motif_annulation'], $request->user());

        return redirect()->route('paiements.show', $paiement)
            ->with('success', "L'encaissement {$paiement->numero} a été annulé." . ($paiement->estLoyer() ? ' Le mois peut être encaissé à nouveau.' : ''));
    }

    public function generateQuittance(Paiement $paiement)
    {
        $this->authorize('view', $paiement);

        if (! $paiement->delivreQuittance()) {
            return back()->with('error', 'Une quittance ne peut être délivrée que pour un loyer entièrement réglé.');
        }

        $paiement->load(['locataire', 'bien', 'contrat']);

        if (! $paiement->quittance_generee) {
            $paiement->update([
                'quittance_generee' => true,
                'numero_quittance' => $paiement->numero_quittance ?: $paiement->genererNumeroQuittance(),
                'date_generation_quittance' => now()->toDateString(),
            ]);
        }

        return Pdf::loadView('paiements.quittance_pdf', [
            'paiement' => $paiement,
            'date' => now()->format('d/m/Y'),
        ])->download('Quittance_' . $paiement->numero_quittance . '.pdf');
    }
}
