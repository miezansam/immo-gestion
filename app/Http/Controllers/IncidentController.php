<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Support\Referentiel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $statut = $request->input('statut', 'ouverts');

        $incidents = $user->incidents()
            ->with(['bien', 'locataire'])
            ->when($request->filled('search'), fn ($q) => $q->recherche($request->search))
            ->when($statut === 'ouverts', fn ($q) => $q->whereIn('statut', ['nouveau', 'en_attente', 'en_cours', 'reporte']))
            ->when($statut !== 'ouverts' && $statut !== 'tous', fn ($q) => $q->where('statut', $statut))
            ->orderByRaw("CASE priorite WHEN 'urgente' THEN 0 WHEN 'haute' THEN 1 WHEN 'moyenne' THEN 2 ELSE 3 END")
            ->latest('date_signalement')
            ->paginate(12)
            ->withQueryString();

        $compteurs = $user->incidents()
            ->select('statut', DB::raw('count(*) as total'))
            ->groupBy('statut')
            ->pluck('total', 'statut');

        $biens = $user->biens()->with('contratActif')->orderBy('titre')->get();

        return view('incidents.index', compact('incidents', 'compteurs', 'biens', 'statut'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'bien_id' => ['required', Rule::exists('biens', 'id')->where('gestionnaire_id', $user->id)->whereNull('deleted_at')],
            'categorie' => 'required|in:' . Referentiel::keys(Referentiel::CATEGORIES_INCIDENT),
            'priorite' => 'required|in:' . Referentiel::keys(Referentiel::PRIORITES_INCIDENT),
            'titre' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'cout_estime' => 'nullable|numeric|min:0',
            'prestataire_nom' => 'nullable|string|max:255',
            'prestataire_telephone' => 'nullable|string|max:30',
        ], [
            'bien_id.exists' => 'Ce bien ne fait pas partie de votre portefeuille.',
        ]);

        $bien = $user->biens()->with('contratActif')->findOrFail($data['bien_id']);

        $incident = new Incident($data + [
            'gestionnaire_id' => $user->id,
            'contrat_id' => $bien->contratActif?->id,
            'locataire_id' => $bien->contratActif?->locataire_id,
            'statut' => 'nouveau',
            'impact' => $this->impactPour($data['priorite']),
        ]);
        $incident->ajouterHistorique('Incident signalé');
        $incident->save();

        return redirect()->route('incidents.show', $incident)
            ->with('success', "Incident {$incident->numero} enregistré.");
    }

    public function show(Incident $incident)
    {
        $this->authorize('view', $incident);

        $incident->load(['bien', 'locataire', 'contrat']);

        return view('incidents.show', compact('incident'));
    }

    public function update(Request $request, Incident $incident)
    {
        $this->authorize('update', $incident);

        $data = $request->validate([
            'statut' => 'required|in:' . Referentiel::keys(Referentiel::STATUTS_INCIDENT),
            'priorite' => 'required|in:' . Referentiel::keys(Referentiel::PRIORITES_INCIDENT),
            'prestataire_nom' => 'nullable|string|max:255',
            'prestataire_telephone' => 'nullable|string|max:30',
            'date_intervention' => 'nullable|date',
            'cout_estime' => 'nullable|numeric|min:0',
            'cout_reel' => 'nullable|numeric|min:0',
            'charge_par' => 'nullable|in:proprietaire,locataire,agence',
            'travaux_effectues' => 'nullable|string|max:5000',
            'commentaire' => 'nullable|string|max:1000',
        ]);

        $ancienStatut = $incident->statut;
        $commentaire = $data['commentaire'] ?? null;
        unset($data['commentaire']);

        $incident->fill($data);

        if ($ancienStatut !== $incident->statut) {
            $incident->date_resolution = $incident->statut === 'resolu' ? now() : null;
            $incident->ajouterHistorique(
                'Statut : ' . Referentiel::STATUTS_INCIDENT[$ancienStatut] . ' → ' . Referentiel::STATUTS_INCIDENT[$incident->statut],
                $commentaire
            );
        } elseif ($commentaire) {
            $incident->ajouterHistorique('Note de suivi', $commentaire);
        } elseif ($incident->isDirty()) {
            $incident->ajouterHistorique('Fiche mise à jour');
        }

        $incident->impact = $this->impactPour($incident->priorite);
        $incident->save();

        return redirect()->route('incidents.show', $incident)
            ->with('success', 'Le suivi de l\'incident a été mis à jour.');
    }

    public function destroy(Incident $incident)
    {
        $this->authorize('delete', $incident);

        $incident->delete();

        return redirect()->route('incidents.index')
            ->with('success', "Incident {$incident->numero} supprimé.");
    }

    private function impactPour(string $priorite): string
    {
        return match ($priorite) {
            'urgente' => 'critique',
            'haute' => 'majeur',
            'basse' => 'mineur',
            default => 'moyen',
        };
    }
}
