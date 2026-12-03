<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $debutMois = now()->startOfMonth();
        $finMois = now()->endOfMonth();

        $contratsActifs = $user->contrats()->actifs()->with(['locataire', 'bien'])->get();

        // Loyers du mois courant déjà soldés, par bail.
        $soldesDuMois = $user->paiements()
            ->where('type', 'loyer')
            ->where('statut', 'paye')
            ->whereDate('periode_debut', $debutMois->toDateString())
            ->pluck('contrat_id')
            ->all();

        // Un loyer est impayé s'il n'est pas soldé et que son jour d'échéance est passé.
        $impayes = $contratsActifs
            ->filter(fn ($c) => $c->date_debut->lte($finMois))
            ->reject(fn ($c) => in_array($c->id, $soldesDuMois, true))
            ->filter(fn ($c) => now()->day > min((int) $c->jour_paiement, $debutMois->daysInMonth))
            ->values();

        $attenduMois = (float) $contratsActifs->sum('loyer_mensuel');
        $encaisseMois = (float) $user->paiements()
            ->where('type', 'loyer')
            ->where('statut', '!=', 'annule')
            ->whereBetween('date_paiement', [$debutMois, $finMois])
            ->sum('montant_paye');

        $totalBiens = $user->biens()->count();
        $biensOccupes = $user->biens()->occupes()->count();

        $stats = [
            'total_biens' => $totalBiens,
            'biens_occupes' => $biensOccupes,
            'taux_occupation' => $totalBiens > 0 ? (int) round($biensOccupes / $totalBiens * 100) : 0,
            'encaisse_mois' => $encaisseMois,
            'attendu_mois' => $attenduMois,
            'taux_recouvrement' => $attenduMois > 0 ? (int) min(100, round($encaisseMois / $attenduMois * 100)) : 0,
            'total_locataires' => $user->locataires()->where('actif', true)->count(),
            'incidents_actifs' => $user->incidents()->whereNotIn('statut', ['resolu', 'annule'])->count(),
            'incidents_urgents' => $user->incidents()->whereNotIn('statut', ['resolu', 'annule'])->whereIn('priorite', ['haute', 'urgente'])->count(),
            'reliquats' => (float) $user->paiements()->where('type', 'loyer')->where('statut', 'partiel')->sum('reste_a_payer'),
        ];

        $contratsAEcheance = $user->contrats()->aRenouveler(90)
            ->with(['locataire', 'bien'])
            ->orderBy('date_fin')
            ->limit(5)
            ->get();

        // Encaissements des 6 derniers mois.
        $historique = collect(range(5, 0))->map(function (int $decalage) use ($user) {
            $mois = now()->startOfMonth()->subMonthsNoOverflow($decalage);

            return [
                'label' => ucfirst($mois->locale('fr')->translatedFormat('M')),
                'annee' => $mois->year,
                'courant' => $decalage === 0,
                'montant' => (float) $user->paiements()
                    ->where('type', 'loyer')
                    ->where('statut', '!=', 'annule')
                    ->whereBetween('date_paiement', [$mois->copy(), $mois->copy()->endOfMonth()])
                    ->sum('montant_paye'),
            ];
        });

        $derniersPaiements = $user->paiements()
            ->with(['locataire', 'bien'])
            ->latest('date_paiement')
            ->latest('id')
            ->take(6)
            ->get();

        $repartition = $user->biens()
            ->selectRaw('statut, count(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut');

        return view('dashboard', compact(
            'stats',
            'impayes',
            'contratsAEcheance',
            'historique',
            'derniersPaiements',
            'repartition'
        ));
    }
}
