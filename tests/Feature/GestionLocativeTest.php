<?php

namespace Tests\Feature;

use App\Models\Bien;
use App\Models\Contrat;
use App\Models\Incident;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GestionLocativeTest extends TestCase
{
    use RefreshDatabase;

    private User $gestionnaire;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gestionnaire = User::factory()->create();
    }

    private function bien(array $attributs = [], ?User $proprio = null): Bien
    {
        return Bien::factory()->create(['gestionnaire_id' => ($proprio ?? $this->gestionnaire)->id] + $attributs);
    }

    private function locataire(?User $proprio = null): Locataire
    {
        return Locataire::factory()->create(['gestionnaire_id' => ($proprio ?? $this->gestionnaire)->id]);
    }

    private function signerBail(Bien $bien, Locataire $locataire, array $attributs = [])
    {
        return $this->actingAs($this->gestionnaire)->post(route('contrats.store'), $attributs + [
            'bien_id' => $bien->id,
            'locataire_id' => $locataire->id,
            'date_debut' => now()->startOfMonth()->toDateString(),
            'duree_mois' => 12,
            'loyer_mensuel' => 250000,
            'caution' => 500000,
            'mode_paiement' => 'mobile_money',
            'jour_paiement' => 5,
        ]);
    }

    // ─── Cloisonnement des portefeuilles ───────────────────────────

    public function test_un_gestionnaire_ne_peut_pas_acceder_aux_biens_d_un_autre(): void
    {
        $autre = User::factory()->create();
        $bien = $this->bien([], $autre);

        $this->actingAs($this->gestionnaire)->get(route('biens.show', $bien))->assertForbidden();
        $this->actingAs($this->gestionnaire)->get(route('biens.edit', $bien))->assertForbidden();
        $this->actingAs($this->gestionnaire)->delete(route('biens.destroy', $bien))->assertForbidden();

        $this->assertNotSoftDeleted($bien);
    }

    public function test_un_bail_ne_peut_pas_porter_sur_le_bien_d_un_autre_gestionnaire(): void
    {
        $bienEtranger = $this->bien([], User::factory()->create());

        $this->signerBail($bienEtranger, $this->locataire())->assertSessionHasErrors('bien_id');

        $this->assertDatabaseCount('contrats', 0);
    }

    public function test_la_liste_des_paiements_ne_montre_que_le_portefeuille_du_gestionnaire(): void
    {
        $autre = User::factory()->create();
        $bienAutre = $this->bien([], $autre);
        $locAutre = $this->locataire($autre);
        $this->actingAs($autre)->post(route('contrats.store'), [
            'bien_id' => $bienAutre->id, 'locataire_id' => $locAutre->id, 'date_debut' => now()->toDateString(),
            'duree_mois' => 12, 'loyer_mensuel' => 999000, 'caution' => 0, 'mode_paiement' => 'especes', 'jour_paiement' => 5,
        ]);

        $this->actingAs($this->gestionnaire)->get(route('paiements.index'))
            ->assertOk()
            ->assertDontSee($locAutre->nom);
    }

    public function test_les_parametres_exigent_une_connexion(): void
    {
        $this->get(route('settings.index'))->assertRedirect(route('login'));
    }

    // ─── Baux ──────────────────────────────────────────────────────

    public function test_signer_un_bail_occupe_le_bien_et_encaisse_le_premier_loyer(): void
    {
        $bien = $this->bien();

        $this->signerBail($bien, $this->locataire())->assertSessionHasNoErrors();

        $contrat = Contrat::firstOrFail();
        $this->assertSame('actif', $contrat->statut);
        $this->assertSame('occupe', $bien->fresh()->statut);
        $this->assertTrue($contrat->date_fin->equalTo(now()->startOfMonth()->addYear()->subDay()->startOfDay()));

        $premier = $contrat->paiements()->firstOrFail();
        $this->assertSame('paye', $premier->statut);
        $this->assertNotNull($premier->numero_quittance);
    }

    public function test_un_bien_deja_loue_ne_peut_pas_recevoir_un_second_bail(): void
    {
        $bien = $this->bien();
        $this->signerBail($bien, $this->locataire());

        $this->signerBail($bien, $this->locataire())->assertSessionHasErrors('bien_id');

        $this->assertDatabaseCount('contrats', 1);
    }

    public function test_resilier_un_bail_libere_le_bien(): void
    {
        $bien = $this->bien();
        $this->signerBail($bien, $this->locataire());
        $contrat = Contrat::firstOrFail();

        $this->actingAs($this->gestionnaire)->put(route('contrats.update', $contrat), [
            'date_debut' => $contrat->date_debut->toDateString(),
            'duree_mois' => 12,
            'loyer_mensuel' => 250000,
            'caution' => 500000,
            'statut' => 'resilie',
            'mode_paiement' => 'especes',
            'jour_paiement' => 5,
        ])->assertSessionHasNoErrors();

        $this->assertSame('disponible', $bien->fresh()->statut);
        $this->assertNotNull($contrat->fresh()->date_resiliation);
    }

    public function test_un_bien_sous_bail_actif_ne_peut_pas_etre_supprime(): void
    {
        $bien = $this->bien();
        $this->signerBail($bien, $this->locataire());

        $this->actingAs($this->gestionnaire)->delete(route('biens.destroy', $bien))->assertSessionHas('error');

        $this->assertNotSoftDeleted($bien);
    }

    // ─── Loyers et quittances ──────────────────────────────────────

    private function encaisser(Contrat $contrat, float $montant, string $mois)
    {
        return $this->actingAs($this->gestionnaire)->post(route('paiements.store'), [
            'contrat_id' => $contrat->id,
            'montant_paye' => $montant,
            'date_paiement' => now()->toDateString(),
            'mode_paiement' => 'mobile_money',
            'type_selection' => 'simple',
            'mois_annee' => $mois,
        ]);
    }

    public function test_un_acompte_puis_son_complement_soldent_le_mois(): void
    {
        $this->signerBail($this->bien(), $this->locataire());
        $contrat = Contrat::firstOrFail();
        $mois = now()->startOfMonth()->addMonth()->format('Y-m');

        $this->encaisser($contrat, 100000, $mois)->assertSessionHasNoErrors();
        $paiement = Paiement::where('statut', 'partiel')->firstOrFail();
        $this->assertEquals(150000, (float) $paiement->reste_a_payer);
        $this->assertNull($paiement->numero_quittance);

        // Pas de quittance tant que le loyer n'est pas soldé.
        $this->actingAs($this->gestionnaire)->get(route('paiements.quittance', $paiement))->assertSessionHas('error');

        // Un versement supérieur au reste dû est refusé.
        $this->encaisser($contrat, 200000, $mois)->assertSessionHasErrors('montant_paye');

        $this->encaisser($contrat, 150000, $mois)->assertSessionHasNoErrors();
        $paiement->refresh();
        $this->assertSame('paye', $paiement->statut);
        $this->assertEquals(0, (float) $paiement->reste_a_payer);
        $this->assertNotNull($paiement->numero_quittance);
        $this->assertSame(2, Paiement::count(), 'Le complément ne doit pas créer de second paiement.');
    }

    public function test_un_mois_deja_solde_ne_peut_pas_etre_encaisse_deux_fois(): void
    {
        $this->signerBail($this->bien(), $this->locataire());
        $contrat = Contrat::firstOrFail();

        $this->encaisser($contrat, 250000, now()->format('Y-m'))->assertSessionHasErrors('mois_annee');
    }

    public function test_encaissement_de_plusieurs_mois_d_avance(): void
    {
        $this->signerBail($this->bien(), $this->locataire());
        $contrat = Contrat::firstOrFail();

        $this->actingAs($this->gestionnaire)->post(route('paiements.store'), [
            'contrat_id' => $contrat->id,
            'montant_paye' => 750000,
            'date_paiement' => now()->toDateString(),
            'mode_paiement' => 'virement',
            'type_selection' => 'multiple',
            'mois_multiples' => [
                now()->addMonthsNoOverflow(1)->format('Y-m'),
                now()->addMonthsNoOverflow(2)->format('Y-m'),
                now()->format('Y-m'), // déjà soldé : ignoré
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, Paiement::where('statut', 'paye')->count());
        $this->assertSame(3, Paiement::whereNotNull('numero_quittance')->distinct()->count('numero_quittance'));
    }

    // ─── Numérotation ──────────────────────────────────────────────

    public function test_les_references_restent_uniques_apres_une_suppression(): void
    {
        $premier = $this->bien();
        $second = $this->bien();
        $second->delete();

        $troisieme = $this->bien();

        $this->assertNotSame($second->reference, $troisieme->reference);
        $this->assertStringEndsWith('-0003', $troisieme->reference);
        $this->assertStringStartsWith('BIE-' . now()->year . '-', $premier->reference);
    }

    // ─── Échéance des baux ─────────────────────────────────────────

    public function test_la_commande_expire_les_baux_echus_et_renouvelle_les_baux_a_tacite_reconduction(): void
    {
        $bienA = $this->bien(['statut' => 'occupe']);
        $bienB = $this->bien(['statut' => 'occupe']);
        $base = [
            'gestionnaire_id' => $this->gestionnaire->id,
            'date_debut' => now()->subYear()->subMonth(),
            'date_fin' => now()->subMonth(),
            'duree_mois' => 12,
            'loyer_mensuel' => 100000,
            'caution' => 0,
            'statut' => 'actif',
        ];
        $expire = Contrat::create($base + ['bien_id' => $bienA->id, 'locataire_id' => $this->locataire()->id, 'renouvellement_automatique' => false]);
        $renouvele = Contrat::create($base + ['bien_id' => $bienB->id, 'locataire_id' => $this->locataire()->id, 'renouvellement_automatique' => true]);

        $this->artisan('contrats:actualiser')->assertSuccessful();

        $this->assertSame('expire', $expire->fresh()->statut);
        $this->assertSame('disponible', $bienA->fresh()->statut);

        $this->assertSame('actif', $renouvele->fresh()->statut);
        $this->assertTrue($renouvele->fresh()->date_fin->isFuture());
        $this->assertSame('occupe', $bienB->fresh()->statut);
    }

    // ─── Maintenance ───────────────────────────────────────────────

    public function test_un_incident_est_rattache_au_locataire_en_place(): void
    {
        $bien = $this->bien();
        $locataire = $this->locataire();
        $this->signerBail($bien, $locataire);

        $this->actingAs($this->gestionnaire)->post(route('incidents.store'), [
            'bien_id' => $bien->id,
            'categorie' => 'plomberie',
            'priorite' => 'urgente',
            'titre' => 'Fuite',
            'description' => 'Fuite sous l\'évier.',
        ])->assertSessionHasNoErrors();

        $incident = Incident::firstOrFail();
        $this->assertSame($locataire->id, $incident->locataire_id);
        $this->assertSame('critique', $incident->impact);
        $this->assertStringStartsWith('INC-', $incident->numero);

        $this->actingAs($this->gestionnaire)->put(route('incidents.update', $incident), [
            'statut' => 'resolu',
            'priorite' => 'urgente',
            'commentaire' => 'Joint remplacé',
        ])->assertSessionHasNoErrors();

        $incident->refresh();
        $this->assertNotNull($incident->date_resolution);
        $this->assertCount(2, $incident->historique);
    }

    public function test_les_pages_principales_s_affichent(): void
    {
        $bien = $this->bien();
        $this->signerBail($bien, $this->locataire());

        foreach (['dashboard', 'biens.index', 'locataires.index', 'contrats.index', 'paiements.index', 'incidents.index', 'settings.index'] as $route) {
            $this->actingAs($this->gestionnaire)->get(route($route))->assertOk();
        }

        $this->actingAs($this->gestionnaire)->get(route('biens.show', $bien))->assertOk();
        $this->actingAs($this->gestionnaire)->get(route('contrats.show', Contrat::first()))->assertOk();
        $this->actingAs($this->gestionnaire)->get(route('paiements.show', Paiement::first()))->assertOk();
    }

    // ─── Caution, frais et annulations ─────────────────────────────

    public function test_la_caution_et_les_frais_verses_a_la_signature_sont_enregistres_a_part(): void
    {
        $this->signerBail($this->bien(), $this->locataire(), [
            'frais_agence' => 125000,
            'caution_encaissee' => 1,
            'frais_encaisses' => 1,
        ])->assertSessionHasNoErrors();

        $contrat = Contrat::firstOrFail();
        $caution = $contrat->paiements()->where('type', 'caution')->firstOrFail();
        $frais = $contrat->paiements()->where('type', 'frais_agence')->firstOrFail();

        $this->assertEquals(500000, (float) $caution->montant_paye);
        $this->assertEquals(125000, (float) $frais->montant_paye);
        $this->assertNull($caution->numero_quittance, 'Une caution ne donne pas lieu à quittance.');
        $this->assertFalse($caution->delivreQuittance());

        // Les indicateurs de loyers ne comptent pas la caution.
        $this->actingAs($this->gestionnaire)->get(route('paiements.index'))
            ->assertOk()
            ->assertViewHas('totalEncaisse', fn ($total) => (float) $total === 250000.0);

        // La caution n'empêche pas d'encaisser le loyer du mois suivant.
        $this->encaisser($contrat, 250000, now()->addMonthNoOverflow()->format('Y-m'))->assertSessionHasNoErrors();
    }

    public function test_sans_case_cochee_seul_le_premier_loyer_est_enregistre(): void
    {
        $this->signerBail($this->bien(), $this->locataire(), ['frais_agence' => 50000]);

        $this->assertSame(['loyer'], Paiement::pluck('type')->all());
    }

    public function test_annuler_un_encaissement_le_retire_des_totaux_et_libere_le_mois(): void
    {
        $this->signerBail($this->bien(), $this->locataire());
        $contrat = Contrat::firstOrFail();
        $mois = now()->addMonthNoOverflow()->format('Y-m');
        $this->encaisser($contrat, 250000, $mois);
        $paiement = Paiement::latest('id')->firstOrFail();

        // Motif obligatoire.
        $this->actingAs($this->gestionnaire)->patch(route('paiements.annuler', $paiement), [])
            ->assertSessionHasErrors('motif_annulation');

        $this->actingAs($this->gestionnaire)->patch(route('paiements.annuler', $paiement), [
            'motif_annulation' => 'Erreur sur le mois concerné',
        ])->assertSessionHasNoErrors();

        $paiement->refresh();
        $this->assertTrue($paiement->estAnnule());
        $this->assertSame($this->gestionnaire->id, $paiement->annule_par);
        $this->assertNotNull($paiement->annule_le);

        // Plus de quittance, plus dans les totaux.
        $this->actingAs($this->gestionnaire)->get(route('paiements.quittance', $paiement))->assertSessionHas('error');
        $this->actingAs($this->gestionnaire)->get(route('paiements.index'))
            ->assertViewHas('totalEncaisse', fn ($total) => (float) $total === 250000.0);

        // Le mois peut être encaissé de nouveau.
        $this->encaisser($contrat, 250000, $mois)->assertSessionHasNoErrors();
        $this->assertSame(2, Paiement::where('statut', 'paye')->count());
    }

    public function test_un_gestionnaire_ne_peut_pas_annuler_l_encaissement_d_un_autre(): void
    {
        $this->signerBail($this->bien(), $this->locataire());
        $paiement = Paiement::firstOrFail();

        $this->actingAs(User::factory()->create())
            ->patch(route('paiements.annuler', $paiement), ['motif_annulation' => 'Tentative abusive'])
            ->assertForbidden();

        $this->assertSame('paye', $paiement->fresh()->statut);
    }

    public function test_la_fiche_d_un_bail_s_affiche_avec_une_caution(): void
    {
        $this->signerBail($this->bien(), $this->locataire(), ['caution_encaissee' => 1]);

        $this->actingAs($this->gestionnaire)->get(route('contrats.show', Contrat::first()))
            ->assertOk()
            ->assertSee('Caution');
        $this->actingAs($this->gestionnaire)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->gestionnaire)->get(route('paiements.show', Paiement::where('type', 'caution')->first()))->assertOk();
    }

    public function test_toutes_les_pages_de_consultation_et_de_modification_s_affichent(): void
    {
        $bien = $this->bien();
        $locataire = $this->locataire();
        $this->signerBail($bien, $locataire, ['caution_encaissee' => 1]);
        $contrat = Contrat::firstOrFail();
        $this->actingAs($this->gestionnaire)->post(route('incidents.store'), [
            'bien_id' => $bien->id, 'categorie' => 'autre', 'priorite' => 'basse', 'titre' => 'Test', 'description' => 'Test',
        ]);

        $pages = [
            route('biens.edit', $bien),
            route('locataires.show', $locataire),
            route('locataires.edit', $locataire),
            route('contrats.edit', $contrat),
            route('incidents.show', Incident::firstOrFail()),
            route('profile.edit'),
            route('biens.index', ['ouvrir' => 'nouveau-bien']),
            route('contrats.index', ['ouvrir' => 'nouveau-bail']),
            route('paiements.index', ['ouvrir' => 'encaissement']),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->gestionnaire)->get($url)->assertOk();
        }

        $this->get(route('contrats.pdf', $contrat))->assertOk();
        $this->get(route('paiements.quittance', $contrat->paiements()->where('type', 'loyer')->first()))->assertOk();
    }

    public function test_l_administration_s_affiche_et_reste_reservee_aux_admins(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['admin.dashboard', 'admin.utilisateurs', 'admin.stats'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
            $this->actingAs($this->gestionnaire)->get(route($route))->assertRedirect(route('dashboard'));
        }

        $this->actingAs($admin)->get(route('admin.utilisateurs.show', $this->gestionnaire))->assertOk();
    }
}
