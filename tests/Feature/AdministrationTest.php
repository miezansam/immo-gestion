<?php

namespace Tests\Feature;

use App\Models\Bien;
use App\Models\Contrat;
use App\Models\Locataire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // Le premier compte créé est un gestionnaire : il ne doit bénéficier d'aucun traitement spécial.
        User::factory()->create();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_un_admin_cree_un_compte_avec_un_mot_de_passe_provisoire(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.utilisateurs.store'), [
            'nom' => 'Koné',
            'prenoms' => 'Awa',
            'email' => 'Awa@Exemple.ci',
            'role' => 'gestionnaire',
        ]);

        $nouveau = User::where('email', 'awa@exemple.ci')->firstOrFail();
        $response->assertRedirect(route('admin.utilisateurs.show', $nouveau))->assertSessionHas('identifiants');
        $this->assertSame('KONÉ', $nouveau->nom);

        // Le mot de passe affiché permet réellement de se connecter.
        $motDePasse = session('identifiants')['mot_de_passe'];
        $this->assertTrue(Auth::validate(['email' => 'awa@exemple.ci', 'password' => $motDePasse]));
    }

    public function test_tous_les_comptes_sont_listes_et_gerables_y_compris_le_premier(): void
    {
        $premier = User::orderBy('id')->first();

        $this->actingAs($this->admin)->get(route('admin.utilisateurs'))
            ->assertOk()
            ->assertSee($premier->email);

        $this->actingAs($this->admin)->patch(route('admin.utilisateurs.toggle', $premier))->assertSessionHas('success');
        $this->assertFalse($premier->fresh()->actif);
    }

    public function test_un_admin_ne_peut_pas_agir_sur_son_propre_compte(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.utilisateurs.toggle', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->patch(route('admin.utilisateurs.changeRole', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.utilisateurs.destroy', $this->admin))->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->actif);
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_un_admin_peut_retrograder_un_autre_admin(): void
    {
        $autreAdmin = User::factory()->admin()->create();

        $this->actingAs($autreAdmin)->patch(route('admin.utilisateurs.changeRole', $this->admin))->assertSessionHas('success');

        $this->assertFalse($this->admin->fresh()->isAdmin());
        // Le seul admin restant ne peut pas se retirer lui-même ses droits : la plateforme garde un admin.
        $this->actingAs($autreAdmin)->patch(route('admin.utilisateurs.changeRole', $autreAdmin))->assertSessionHas('error');
        $this->assertTrue($autreAdmin->fresh()->isAdmin());
    }

    public function test_un_compte_desactive_est_deconnecte_immediatement(): void
    {
        $gestionnaire = User::factory()->create();
        $this->actingAs($gestionnaire)->get(route('dashboard'))->assertOk();

        $gestionnaire->update(['actif' => false]);

        $this->actingAs($gestionnaire)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_un_compte_avec_des_baux_en_cours_ne_peut_pas_etre_supprime(): void
    {
        $gestionnaire = User::factory()->create();
        $bien = Bien::factory()->create(['gestionnaire_id' => $gestionnaire->id, 'statut' => 'occupe']);
        Contrat::create([
            'bien_id' => $bien->id,
            'locataire_id' => Locataire::factory()->create(['gestionnaire_id' => $gestionnaire->id])->id,
            'gestionnaire_id' => $gestionnaire->id,
            'date_debut' => now(), 'date_fin' => now()->addYear(), 'duree_mois' => 12,
            'loyer_mensuel' => 100000, 'caution' => 0, 'statut' => 'actif',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.utilisateurs.destroy', $gestionnaire))->assertSessionHas('error');
        $this->assertNotSoftDeleted($gestionnaire);
    }

    public function test_les_pages_d_administration_s_affichent(): void
    {
        $gestionnaire = User::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.utilisateurs', ['role' => 'gestionnaire', 'search' => $gestionnaire->nom]))->assertOk()->assertSee($gestionnaire->email);
        $this->actingAs($this->admin)->get(route('admin.utilisateurs.show', $gestionnaire))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.stats'))->assertOk();
        $this->actingAs($gestionnaire)->get(route('admin.utilisateurs'))->assertRedirect(route('dashboard'));
    }
}
