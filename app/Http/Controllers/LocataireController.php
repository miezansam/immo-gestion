<?php

namespace App\Http\Controllers;

use App\Models\Locataire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LocataireController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $locataires = $request->user()->locataires()
            ->with('contrats.bien')
            ->when($search !== '', fn ($q) => $q->recherche($search))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('locataires.index', compact('locataires'));
    }

    public function store(Request $request)
    {
        $data = $this->nettoyer($request->validate($this->rules() + [
            'documents' => 'nullable|array|max:10',
        ]));

        $data['photo'] = $request->hasFile('photo')
            ? $request->file('photo')->store('locataires/photos', 'public')
            : null;

        $data['documents'] = collect($request->file('documents', []))
            ->map(fn ($doc) => $doc->store('locataires/documents', 'public'))
            ->all();
        $data['gestionnaire_id'] = $request->user()->id;
        $data['actif'] = true;
        $data['civilite'] = str_replace('.', '', $data['civilite']);

        $locataire = Locataire::create($data);

        return redirect()->route('locataires.show', $locataire)
            ->with('success', "Dossier {$locataire->reference} ouvert pour {$locataire->nom_complet}.");
    }

    public function show(Locataire $locataire)
    {
        $this->authorize('view', $locataire);

        $locataire->load([
            'contrats' => fn ($q) => $q->with('bien')->latest('date_debut'),
            'paiements' => fn ($q) => $q->latest('date_paiement')->limit(6),
        ]);

        return view('locataires.show', compact('locataire'));
    }

    public function edit(Locataire $locataire)
    {
        $this->authorize('update', $locataire);

        return view('locataires.edit', compact('locataire'));
    }

    public function update(Request $request, Locataire $locataire)
    {
        $this->authorize('update', $locataire);

        $data = $this->nettoyer($request->validate($this->rules($locataire) + [
            'remove_documents' => 'nullable|array',
            'remove_documents.*' => 'string',
        ]));

        $documents = $locataire->documents ?? [];

        // On ne supprime que des fichiers rattachés à ce dossier.
        $aSupprimer = array_intersect($request->input('remove_documents', []), $documents);
        Storage::disk('public')->delete(array_values($aSupprimer));
        $documents = array_values(array_diff($documents, $aSupprimer));

        foreach ($request->file('documents', []) as $file) {
            $documents[] = $file->store('locataires/documents', 'public');
        }

        if ($request->hasFile('photo')) {
            if ($locataire->photo) {
                Storage::disk('public')->delete($locataire->photo);
            }
            $data['photo'] = $request->file('photo')->store('locataires/photos', 'public');
        }

        unset($data['remove_documents']);
        if (! $request->hasFile('photo')) {
            unset($data['photo']);
        }
        $data['documents'] = $documents;
        if (isset($data['civilite'])) {
            $data['civilite'] = str_replace('.', '', $data['civilite']);
        }

        $locataire->update($data);

        return redirect()->route('locataires.show', $locataire)
            ->with('success', 'Le dossier locataire a été mis à jour.');
    }

    public function destroy(Locataire $locataire)
    {
        $this->authorize('delete', $locataire);

        if ($locataire->aContratActif()) {
            return back()->with('error', 'Ce locataire a un bail en cours : résiliez-le avant d\'archiver le dossier.');
        }

        $locataire->update(['actif' => false]);
        $locataire->delete();

        return redirect()->route('locataires.index')
            ->with('success', "Le dossier {$locataire->reference} a été archivé.");
    }

    private function rules(?Locataire $locataire = null): array
    {
        return [
            'civilite' => ($locataire ? 'sometimes' : 'required') . '|in:M,Mme,Mlle,M.,Mme.,Mlle.',
            'nom' => 'required|string|max:255',
            'prenoms' => 'required|string|max:255',
            'date_naissance' => 'nullable|date|before:today',
            'lieu_naissance' => 'nullable|string|max:255',
            'situation_matrimoniale' => 'nullable|in:celibataire,marie,divorce,veuf',
            'telephone' => 'required|string|max:30',
            'telephone_secondaire' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'type_piece' => 'required|in:cni,passeport,attestation_identite',
            'numero_piece' => ['required', 'string', 'max:100', Rule::unique('locataires', 'numero_piece')->ignore($locataire)],
            'date_delivrance_piece' => 'nullable|date',
            'date_expiration_piece' => 'nullable|date|after_or_equal:date_delivrance_piece',
            'lieu_delivrance_piece' => 'nullable|string|max:255',
            'profession' => 'nullable|string|max:255',
            'employeur' => 'nullable|string|max:255',
            'adresse_employeur' => 'nullable|string|max:255',
            'telephone_employeur' => 'nullable|string|max:30',
            'revenus_mensuels' => 'nullable|numeric|min:0',
            'personne_urgence_nom' => 'nullable|string|max:255',
            'personne_urgence_telephone' => 'nullable|string|max:30',
            'personne_urgence_lien' => 'nullable|string|max:100',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
            'notes' => 'nullable|string|max:5000',
        ];
    }

    /** Transforme les chaînes vides en null (évite les erreurs de type en base). */
    private function nettoyer(array $data): array
    {
        return array_map(fn ($value) => $value === '' ? null : $value, $data);
    }
}
