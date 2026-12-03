<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bien;
use App\Models\Contrat;
use App\Models\Incident;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // ─── Vue d'ensemble de la plateforme ───────────────────────────
    public function index()
    {
        $debutMois = now()->startOfMonth();
        $totalBiens = Bien::count();

        $stats = [
            'comptes' => User::count(),
            'comptes_actifs' => User::where('actif', true)->count(),
            'admins' => User::where('role', 'admin')->count(),
            'nouveaux_mois' => User::where('created_at', '>=', $debutMois)->count(),
            'biens' => $totalBiens,
            'taux_occupation' => $totalBiens ? (int) round(Bien::where('statut', 'occupe')->count() / $totalBiens * 100) : 0,
            'locataires' => Locataire::where('actif', true)->count(),
            'baux_actifs' => Contrat::where('statut', 'actif')->count(),
            'loyers_mois' => (float) Paiement::where('type', 'loyer')->where('statut', '!=', 'annule')
                ->where('date_paiement', '>=', $debutMois)->sum('montant_paye'),
            'loyers_total' => (float) Paiement::where('type', 'loyer')->where('statut', '!=', 'annule')->sum('montant_paye'),
            'incidents_ouverts' => Incident::whereNotIn('statut', ['resolu', 'annule'])->count(),
        ];

        // Inscriptions des 6 derniers mois.
        $inscriptions = collect(range(5, 0))->map(function (int $decalage) {
            $mois = now()->startOfMonth()->subMonthsNoOverflow($decalage);

            return [
                'label' => ucfirst($mois->locale('fr')->translatedFormat('M')),
                'courant' => $decalage === 0,
                'total' => User::whereBetween('created_at', [$mois, $mois->copy()->endOfMonth()])->count(),
            ];
        });

        $derniersComptes = User::latest()->take(6)->get();

        // Comptes actifs sans connexion depuis 30 jours : à relancer ou à désactiver.
        $comptesDormants = User::where('actif', true)
            ->where(fn ($q) => $q->whereNull('last_login')->orWhere('last_login', '<', now()->subDays(30)))
            ->where('created_at', '<', now()->subDays(7))
            ->orderBy('last_login')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'inscriptions', 'derniersComptes', 'comptesDormants'));
    }

    // ─── Comptes ───────────────────────────────────────────────────
    public function utilisateurs(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $role = $request->input('role');
        $statut = $request->input('statut');

        $utilisateurs = User::query()
            ->with('deactivatedBy')
            ->withCount(['biens', 'locataires', 'contrats as baux_actifs_count' => fn ($q) => $q->where('statut', 'actif')])
            ->when($search !== '', function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where(fn ($w) => $w->where('nom', 'like', $like)
                    ->orWhere('prenoms', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('telephone', 'like', $like));
            })
            ->when(in_array($role, ['admin', 'gestionnaire'], true), fn ($q) => $q->where('role', $role))
            ->when($statut === 'actif', fn ($q) => $q->where('actif', true))
            ->when($statut === 'inactif', fn ($q) => $q->where('actif', false))
            ->orderByDesc('actif')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $compteurs = [
            'tous' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'gestionnaire' => User::where('role', 'gestionnaire')->count(),
            'inactif' => User::where('actif', false)->count(),
        ];

        return view('admin.utilisateurs', compact('utilisateurs', 'compteurs'));
    }

    public function storeUtilisateur(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);

        $data = $request->validate([
            'nom' => 'required|string|max:255',
            'prenoms' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'telephone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'role' => 'required|in:gestionnaire,admin',
        ], [
            'telephone.regex' => 'Saisissez un numéro valide, par exemple 07 08 09 10 11.',
        ]);

        // Mot de passe provisoire lisible, communiqué une seule fois à l'administrateur.
        $motDePasse = Str::password(12, symbols: false);

        $user = User::create(array_merge($data, [
            'nom' => mb_strtoupper(trim($data['nom'])),
            'prenoms' => trim($data['prenoms']),
            'password' => $motDePasse,
            'actif' => true,
        ]));
        // Compte créé par un administrateur : l'adresse est considérée comme vérifiée.
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('admin.utilisateurs.show', $user)
            ->with('success', "Compte créé pour {$user->prenoms} {$user->nom}.")
            ->with('identifiants', ['email' => $user->email, 'mot_de_passe' => $motDePasse]);
    }

    public function showUtilisateur(User $user)
    {
        $stats = [
            'biens' => $user->biens()->count(),
            'biens_occupes' => $user->biens()->where('statut', 'occupe')->count(),
            'locataires' => $user->locataires()->count(),
            'baux' => $user->contrats()->count(),
            'baux_actifs' => $user->contrats()->where('statut', 'actif')->count(),
            'loyers' => (float) $user->paiements()->where('type', 'loyer')->where('statut', '!=', 'annule')->sum('montant_paye'),
            'loyers_mois' => (float) $user->paiements()->where('type', 'loyer')->where('statut', '!=', 'annule')
                ->where('date_paiement', '>=', now()->startOfMonth())->sum('montant_paye'),
            'incidents_ouverts' => $user->incidents()->whereNotIn('statut', ['resolu', 'annule'])->count(),
        ];

        $user->load('deactivatedBy');
        $biens = $user->biens()->with('contratActif.locataire')->latest()->take(6)->get();
        $derniersPaiements = $user->paiements()->with(['locataire', 'bien'])->latest('date_paiement')->latest('id')->take(6)->get();

        return view('admin.utilisateur-show', compact('user', 'stats', 'biens', 'derniersPaiements'));
    }

    public function toggleActif(Request $request, User $user): RedirectResponse
    {
        if ($erreur = $this->interdit($request, $user, 'désactiver')) {
            return back()->with('error', $erreur);
        }

        if ($user->actif) {
            $user->update(['actif' => false, 'deactivated_at' => now(), 'deactivated_by' => $request->user()->id]);

            return back()->with('success', "Le compte de {$user->prenoms} {$user->nom} est désactivé. Il ne peut plus se connecter.");
        }

        $user->update(['actif' => true, 'deactivated_at' => null, 'deactivated_by' => null]);

        return back()->with('success', "Le compte de {$user->prenoms} {$user->nom} est réactivé.");
    }

    public function changeRole(Request $request, User $user): RedirectResponse
    {
        if ($erreur = $this->interdit($request, $user, 'rétrograder')) {
            return back()->with('error', $erreur);
        }

        $user->update(['role' => $user->isAdmin() ? 'gestionnaire' : 'admin']);

        return back()->with('success', $user->isAdmin()
            ? "{$user->prenoms} {$user->nom} est maintenant administrateur."
            : "{$user->prenoms} {$user->nom} est repassé gestionnaire.");
    }

    public function envoyerReinitialisation(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Modifiez votre propre mot de passe depuis vos paramètres.');
        }

        $statut = Password::sendResetLink(['email' => $user->email]);

        return $statut === Password::RESET_LINK_SENT
            ? back()->with('success', "Un lien de réinitialisation a été envoyé à {$user->email}.")
            : back()->with('error', __($statut));
    }

    public function destroyUtilisateur(Request $request, User $user): RedirectResponse
    {
        if ($erreur = $this->interdit($request, $user, 'supprimer')) {
            return back()->with('error', $erreur);
        }

        if ($user->contrats()->where('statut', 'actif')->exists()) {
            return back()->with('error', "Ce compte gère des baux en cours : désactivez-le plutôt que de le supprimer.");
        }

        $user->update(['actif' => false]);
        $user->delete();

        return redirect()->route('admin.utilisateurs')
            ->with('success', "Le compte de {$user->prenoms} {$user->nom} a été supprimé. Ses données restent archivées.");
    }

    // ─── Activité par gestionnaire ─────────────────────────────────
    public function stats()
    {
        $statsParGestionnaire = User::where('role', 'gestionnaire')
            ->withCount(['biens', 'contrats', 'locataires'])
            ->withCount(['contrats as contrats_actifs_count' => fn ($q) => $q->where('statut', 'actif')])
            ->withSum(['paiements' => function ($q) {
                // Recettes locatives uniquement (hors caution et paiements annulés).
                $q->where('type', 'loyer')->where('statut', '!=', 'annule');
            }], 'montant_paye')
            ->orderByDesc('paiements_sum_montant_paye')
            ->get();

        return view('admin.stats', compact('statsParGestionnaire'));
    }

    /**
     * Garde-fous communs : on n'agit pas sur son propre compte, et la plateforme
     * conserve toujours au moins un administrateur actif.
     */
    private function interdit(Request $request, User $user, string $action): ?string
    {
        if ($user->is($request->user())) {
            return 'Vous ne pouvez pas modifier votre propre compte depuis l\'administration.';
        }

        // Désactiver, rétrograder ou supprimer un admin actif réduit le nombre d'admins actifs.
        if ($user->isAdmin() && $user->actif && User::where('role', 'admin')->where('actif', true)->count() <= 1) {
            return "Impossible de {$action} le dernier administrateur actif.";
        }

        return null;
    }
}
