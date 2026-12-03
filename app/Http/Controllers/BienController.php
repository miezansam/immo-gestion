<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Support\Referentiel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BienController extends Controller
{
    private const MAX_PHOTOS = 5;

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $statut = $request->input('statut');

        $biens = $request->user()->biens()
            ->with('contratActif.locataire')
            ->when($search !== '', function ($query) use ($search) {
                $like = "%{$search}%";
                $query->where(function ($q) use ($like) {
                    $q->where('titre', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('ville', 'like', $like)
                        ->orWhere('commune', 'like', $like)
                        ->orWhere('quartier', 'like', $like)
                        ->orWhere('type', 'like', $like)
                        ->orWhere('nom_proprietaire', 'like', $like);
                });
            })
            ->when($statut && $statut !== 'tous', fn ($q) => $q->where('statut', $statut))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('biens.index', compact('biens'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'photos' => 'nullable|array|max:' . self::MAX_PHOTOS,
            'documents' => 'nullable|array|max:10',
            'documents.*' => 'file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $data['photos'] = $this->storeFiles($request, 'photos', 'biens/photos');
        $data['documents'] = $this->storeFiles($request, 'documents', 'biens/documents');
        $data['gestionnaire_id'] = $request->user()->id;
        $data['meuble'] = $request->boolean('meuble');
        $data['ville'] = $data['ville'] ?: 'Abidjan';
        $data['charges'] = $data['charges'] ?? 0;
        // Un bien ne devient « occupé » qu'à la signature d'un bail.
        if ($data['statut'] === 'occupe') {
            $data['statut'] = 'disponible';
        }

        $bien = Bien::create($data);

        return redirect()->route('biens.show', $bien)
            ->with('success', "Le bien {$bien->reference} a été ajouté à votre patrimoine.");
    }

    public function show(Bien $bien)
    {
        $this->authorize('view', $bien);

        $bien->load([
            'contrats' => fn ($q) => $q->where('statut', 'actif')->with('locataire'),
            'incidents' => fn ($q) => $q->latest('date_signalement')->limit(5),
        ]);

        return view('biens.show', compact('bien'));
    }

    public function edit(Bien $bien)
    {
        $this->authorize('update', $bien);

        return view('biens.edit', compact('bien'));
    }

    public function update(Request $request, Bien $bien)
    {
        $this->authorize('update', $bien);

        $data = $request->validate($this->rules() + [
            'old_photos' => 'nullable|array',
            'old_photos.*' => 'string',
            'removed_photos' => 'nullable|array',
            'removed_photos.*' => 'string',
        ]);

        $actuelles = $bien->photos ?? [];

        // Seules les photos appartenant réellement à ce bien peuvent être conservées ou supprimées.
        $conservees = array_values(array_intersect($request->input('old_photos', $actuelles), $actuelles));
        $aSupprimer = array_intersect($request->input('removed_photos', []), $actuelles);
        $conservees = array_values(array_diff($conservees, $aSupprimer));

        $nouvelles = [];
        foreach ($request->file('photos', []) as $photo) {
            if (count($conservees) + count($nouvelles) >= self::MAX_PHOTOS) {
                break;
            }
            $nouvelles[] = $photo->store('biens/photos', 'public');
        }

        Storage::disk('public')->delete(array_values($aSupprimer));

        unset($data['old_photos'], $data['removed_photos']);
        $data['photos'] = array_merge($conservees, $nouvelles);
        $data['ville'] = $data['ville'] ?: 'Abidjan';
        $data['charges'] = $data['charges'] ?? $bien->charges;
        if ($request->has('meuble')) {
            $data['meuble'] = $request->boolean('meuble');
        }

        // Le statut « occupé » est piloté par les baux.
        if ($bien->contratActif()->exists()) {
            $data['statut'] = 'occupe';
        } elseif ($data['statut'] === 'occupe') {
            $data['statut'] = 'disponible';
        }

        $bien->update($data);

        return redirect()->route('biens.show', $bien)
            ->with('success', "« {$bien->titre} » a été mis à jour.");
    }

    public function destroy(Bien $bien)
    {
        $this->authorize('delete', $bien);

        if ($bien->contratActif()->exists()) {
            return back()->with('error', 'Ce bien est sous bail actif : résiliez le contrat avant de le retirer du patrimoine.');
        }

        $bien->delete();

        return redirect()->route('biens.index')
            ->with('success', "Le bien {$bien->reference} a été retiré du patrimoine.");
    }

    private function rules(): array
    {
        return [
            'titre' => 'required|string|max:255',
            'type' => 'required|in:' . Referentiel::keys(Referentiel::TYPES_BIEN),
            'statut' => 'required|in:' . Referentiel::keys(Referentiel::STATUTS_BIEN),
            'superficie' => 'nullable|numeric|min:0',
            'nombre_pieces' => 'nullable|integer|min:0|max:100',
            'nombre_chambres' => 'nullable|integer|min:0|max:100',
            'nombre_salles_bain' => 'nullable|integer|min:0|max:100',
            'etage' => 'nullable|integer|min:-5|max:200',
            'meuble' => 'sometimes|boolean',
            'equipements' => 'nullable|array',
            'equipements.*' => 'string|max:100',
            'description' => 'nullable|string|max:5000',
            'adresse' => 'required|string|max:255',
            'commune' => 'required|string|max:255',
            'quartier' => 'required|string|max:255',
            'ville' => 'nullable|string|max:255',
            'prix_loyer' => 'required|numeric|min:0',
            'prix_caution' => 'nullable|numeric|min:0',
            'charges' => 'nullable|numeric|min:0',
            'nom_proprietaire' => 'required|string|max:255',
            'telephone_proprietaire' => 'nullable|string|max:30',
            'email_proprietaire' => 'nullable|email|max:255',
            'date_acquisition' => 'nullable|date|before_or_equal:today',
            'notes' => 'nullable|string|max:5000',
            'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:2048',
        ];
    }

    private function storeFiles(Request $request, string $field, string $directory): array
    {
        return collect($request->file($field, []))
            ->map(fn ($file) => $file->store($directory, 'public'))
            ->values()
            ->all();
    }
}
