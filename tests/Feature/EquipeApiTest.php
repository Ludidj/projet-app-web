<?php

namespace Tests\Feature;

use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Match1;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipeApiTest extends TestCase
{
    public function test_les_sports_sont_publics_et_un_administrateur_peut_en_creer(): void
    {
        Sport::factory()->create(['nomSport' => 'Soccer']);
        $this->getJson('/api/sports')
            ->assertOk()
            ->assertJsonPath('data.0.nom', 'Soccer')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin);
        $this->postJson('/api/sports', [
            'nomSport' => 'Volleyball',
            'description' => 'Sport en salle',
        ])->assertCreated()->assertJsonPath('data.nom', 'Volleyball');
    }

    public function test_les_joueurs_et_matchs_demandent_une_authentification(): void
    {
        $this->getJson('/api/joueurs')->assertUnauthorized();
        $this->getJson('/api/matchs')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/joueurs')->assertOk()->assertJsonStructure(['data', 'links', 'meta']);
        $this->getJson('/api/matchs')->assertOk()->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_un_administrateur_peut_creer_un_joueur(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/joueurs', [
            'nom' => 'Roy',
            'prénom' => 'Camille',
            'email' => 'camille@example.test',
            'numero' => 9,
            'age' => 17,
            'sexe' => 'F',
        ])->assertCreated()->assertJsonPath('data.prenom', 'Camille');

        $this->assertDatabaseHas('joueurs', [
            'nom' => 'Roy',
            'prénom' => 'Camille',
            'created_by' => $admin->id,
        ]);
    }

    public function test_un_manager_peut_ajouter_un_joueur_et_le_retirer(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($manager);
        $joueur = Joueur::create([
            'nom' => 'Roy', 'prénom' => 'Camille', 'numero' => 9,
            'age' => 17, 'sexe' => 'F', 'idEquipe' => null,
        ]);
        Sanctum::actingAs($manager);

        $this->postJson("/api/equipes/{$equipe->idEquipe}/joueurs", [
            'idJoueur' => $joueur->idJoueurs,
        ])->assertOk()->assertJsonPath('data.equipe.id', $equipe->idEquipe);

        $this->patchJson("/api/joueurs/{$joueur->idJoueurs}/equipe")
            ->assertOk()->assertJsonPath('data.equipe', null);
    }

    public function test_un_manager_ne_peut_pas_ajouter_un_joueur_a_lequipe_dun_autre(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $other = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($owner);
        $joueur = Joueur::create([
            'nom' => 'Roy', 'prénom' => 'Camille', 'numero' => 9,
            'age' => 17, 'sexe' => 'F', 'idEquipe' => null,
        ]);
        Sanctum::actingAs($other);

        $this->postJson("/api/equipes/{$equipe->idEquipe}/joueurs", [
            'idJoueur' => $joueur->idJoueurs,
        ])->assertForbidden();

        $this->assertDatabaseHas('joueurs', [
            'idJoueurs' => $joueur->idJoueurs,
            'idEquipe' => null,
        ]);
    }

    public function test_un_manager_ne_peut_pas_retirer_un_joueur_de_lequipe_dun_autre(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $other = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($owner);
        $joueur = Joueur::create([
            'nom' => 'Roy', 'prénom' => 'Camille', 'numero' => 9,
            'age' => 17, 'sexe' => 'F', 'idEquipe' => $equipe->idEquipe,
        ]);
        Sanctum::actingAs($other);

        $this->patchJson("/api/joueurs/{$joueur->idJoueurs}/equipe")
            ->assertForbidden();

        $this->assertDatabaseHas('joueurs', [
            'idJoueurs' => $joueur->idJoueurs,
            'idEquipe' => $equipe->idEquipe,
        ]);
    }

    public function test_un_manager_peut_creer_un_match_et_modifier_son_statut(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $sport = Sport::factory()->create();
        $equipe = Equipe::create([
            'idSport' => $sport->idSports,
            'nom' => 'Locale',
            'user_id' => $manager->id,
        ]);
        $adversaire = Equipe::create(['idSport' => $sport->idSports, 'nom' => 'Visiteuse']);
        Sanctum::actingAs($manager);

        $created = $this->postJson('/api/matchs', [
            'idSport' => $sport->idSports,
            'idEquipe' => $equipe->idEquipe,
            'idAdversaire' => $adversaire->idEquipe,
            'date' => now()->addDays(2)->toDateString(),
            'heure' => '18:00',
            'Lieu' => 'Gymnase',
        ])->assertCreated()->assertJsonPath('data.statut', 'a_venir');

        $matchId = $created->json('data.id');
        $this->patchJson("/api/matchs/$matchId", ['statut' => 'annule'])
            ->assertOk()->assertJsonPath('data.statut', 'annule');

        $this->assertDatabaseHas('match', ['idMatch' => $matchId, 'statut' => 'annule']);
    }

    public function test_un_manager_ne_peut_pas_modifier_le_match_dune_autre_equipe(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $other = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $sport = Sport::factory()->create();
        $equipe = $this->createTeam($owner);
        $adversaire = Equipe::create([
            'idSport' => $sport->idSports,
            'nom' => 'Adversaire',
        ]);
        $match = Match1::create([
            'idEquipe' => $equipe->idEquipe,
            'idAdversaire' => $adversaire->idEquipe,
            'date' => now()->addDays(2)->toDateString(),
            'heure' => '18:00',
            'Lieu' => 'Gymnase',
            'statut' => 'a_venir',
        ]);
        Sanctum::actingAs($other);

        $this->patchJson("/api/matchs/{$match->idMatch}", ['statut' => 'annule'])
            ->assertForbidden();

        $this->assertDatabaseHas('match', [
            'idMatch' => $match->idMatch,
            'statut' => 'a_venir',
        ]);
    }

    public function test_la_connexion_api_cree_un_jeton_et_la_deconnexion_le_revoque(): void
    {
        $user = User::factory()->create([
            'email' => 'manager@example.test',
            'password' => Hash::make('secret-password'),
            'role' => User::ROLE_MANAGER,
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'manager@example.test',
            'password' => 'secret-password',
        ])->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'role']]);

        $token = $login->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk();
        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);

        // Laravel réutilise les guards durant un test, contrairement aux requêtes HTTP réelles.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_la_liste_est_publique_paginee_et_limitee_aux_champs_prevus(): void
    {
        $sport = Sport::factory()->create();
        foreach (range(1, 11) as $number) {
            Equipe::create([
                'idSport' => $sport->idSports,
                'nom' => "Équipe $number",
                'Division' => 1,
            ]);
        }

        $this->getJson('/api/equipes')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.sport.nom', $sport->nomSport)
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonMissingPath('data.0.image_path');
    }

    public function test_le_detail_retourne_404_si_lequipe_nexiste_pas(): void
    {
        $this->getJson('/api/equipes/999999')->assertNotFound();
    }

    public function test_un_visiteur_ne_peut_pas_creer_une_equipe(): void
    {
        $this->postJson('/api/equipes', [])->assertUnauthorized();
    }

    public function test_le_manager_proprietaire_peut_modifier_son_equipe(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($manager);
        Sanctum::actingAs($manager);

        $this->putJson("/api/equipes/{$equipe->idEquipe}", ['nom' => 'Nom modifié'])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Nom modifié');

        $this->assertDatabaseHas('equipe', [
            'idEquipe' => $equipe->idEquipe,
            'nom' => 'Nom modifié',
        ]);
    }

    public function test_un_autre_manager_ne_peut_pas_modifier_une_equipe(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $other = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($owner);
        Sanctum::actingAs($other);

        $this->putJson("/api/equipes/{$equipe->idEquipe}", ['nom' => 'Intrusion'])
            ->assertForbidden();

        $this->assertDatabaseHas('equipe', [
            'idEquipe' => $equipe->idEquipe,
            'nom' => $equipe->nom,
        ]);
    }

    public function test_une_modification_invalide_ne_change_pas_lequipe(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($manager);
        Sanctum::actingAs($manager);

        $this->putJson("/api/equipes/{$equipe->idEquipe}", ['nom' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom']);

        $this->assertDatabaseHas('equipe', [
            'idEquipe' => $equipe->idEquipe,
            'nom' => $equipe->nom,
        ]);
    }

    public function test_la_creation_associe_lequipe_au_compte_connecte(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $other = User::factory()->create();
        $sport = Sport::factory()->create();
        Sanctum::actingAs($manager);

        $this->postJson('/api/equipes', [
            'nom' => 'Nouvelle équipe',
            'idSport' => $sport->idSports,
            'Division' => 2,
            'user_id' => $other->id,
        ])->assertCreated()->assertJsonPath('data.nom', 'Nouvelle équipe');

        $this->assertDatabaseHas('equipe', [
            'nom' => 'Nouvelle équipe',
            'user_id' => $manager->id,
        ]);
    }

    public function test_un_manager_proprietaire_peut_supprimer_son_equipe(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $equipe = $this->createTeam($manager);
        Sanctum::actingAs($manager);

        $this->deleteJson("/api/equipes/{$equipe->idEquipe}")->assertNoContent();
        $this->assertDatabaseMissing('equipe', ['idEquipe' => $equipe->idEquipe]);
    }

    public function test_une_creation_invalide_retourne_422(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        Sanctum::actingAs($manager);

        $this->postJson('/api/equipes', ['nom' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'idSport']);

        $this->assertDatabaseCount('equipe', 0);
    }

    public function test_une_image_dequipe_est_stockee_et_exposee_par_url(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $sport = Sport::factory()->create();
        Sanctum::actingAs($manager);

        $response = $this->post('/api/equipes', [
            'nom' => 'Équipe illustrée',
            'idSport' => $sport->idSports,
            'image' => UploadedFile::fake()->image('equipe.png'),
        ], ['Accept' => 'application/json']);
        $response->assertCreated()->assertJsonStructure(['data' => ['image_url']]);
        $this->assertNotEmpty($response->json('data.image_url'));

        $this->assertDatabaseCount('equipe', 1);
        $equipe = Equipe::firstOrFail();
        $this->assertNotNull($equipe->image_path);
        Storage::disk('public')->assertExists($equipe->image_path);
    }

    private function createTeam(User $owner): Equipe
    {
        $sport = Sport::factory()->create();

        return Equipe::create([
            'user_id' => $owner->id,
            'idSport' => $sport->idSports,
            'nom' => 'Équipe propriétaire',
            'Division' => 1,
        ]);
    }
}
