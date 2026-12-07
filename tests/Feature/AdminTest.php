<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::forceCreate([
            'name' => 'Coach',
            'email' => 'admin@test.fr',
            'password' => 'motdepasse',
            'is_admin' => true,
        ]);
    }

    private function createClient(string $status = 'to_call'): Client
    {
        return Client::create([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '0612345678',
            'call_at' => '2026-12-08 10:00',
            'status' => $status,
        ]);
    }

    public function test_un_visiteur_ne_peut_pas_acceder_au_panel(): void
    {
        $this->getJson('/api/admin/clients')->assertUnauthorized();
    }

    public function test_un_utilisateur_non_admin_est_refuse(): void
    {
        $user = User::forceCreate(['name' => 'X', 'email' => 'x@test.fr', 'password' => 'motdepasse', 'is_admin' => false]);

        $this->actingAs($user, 'web')->getJson('/api/admin/clients')->assertForbidden();
    }

    public function test_un_client_connecte_ne_peut_pas_acceder_au_panel(): void
    {
        $this->actingAs($this->createClient('paid'), 'client')
            ->getJson('/api/admin/clients')
            ->assertUnauthorized();
    }

    public function test_connexion_admin(): void
    {
        $this->createAdmin();

        $this->postJson('/api/admin/login', ['email' => 'admin@test.fr', 'password' => 'faux'])
            ->assertStatus(422);

        $this->postJson('/api/admin/login', ['email' => 'admin@test.fr', 'password' => 'motdepasse'])
            ->assertOk()
            ->assertJsonPath('admin.email', 'admin@test.fr');
    }

    public function test_liste_des_clients_avec_les_compteurs(): void
    {
        $this->createClient('to_call');
        $this->createClient('to_call');
        $this->createClient('called');
        $this->createClient('paid');

        $response = $this->actingAs($this->createAdmin(), 'web')->getJson('/api/admin/clients');

        $response->assertOk()
            ->assertJsonCount(4, 'clients')
            ->assertJsonPath('stats.to_call', 2)
            ->assertJsonPath('stats.called', 1)
            ->assertJsonPath('stats.paid', 1)
            ->assertJsonPath('clients.0.status', 'to_call');
    }

    public function test_filtrer_par_statut(): void
    {
        $this->createClient('to_call');
        $this->createClient('paid');

        $this->actingAs($this->createAdmin(), 'web')
            ->getJson('/api/admin/clients?status=paid')
            ->assertJsonCount(1, 'clients');
    }

    public function test_generer_un_code_passe_le_client_en_orange(): void
    {
        $client = $this->createClient();

        $response = $this->actingAs($this->createAdmin(), 'web')->postJson("/api/admin/clients/{$client->id}/code");

        $response->assertOk();
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $response->json('code'));
        $this->assertSame('called', $client->fresh()->status);
        $this->assertNotNull($client->fresh()->access_code_hash);
    }

    public function test_le_code_n_est_pas_renvoye_dans_la_fiche_client(): void
    {
        $client = $this->createClient();
        $client->generateAccessCode();

        $this->actingAs($this->createAdmin(), 'web')
            ->getJson("/api/admin/clients/{$client->id}")
            ->assertOk()
            ->assertJsonMissingPath('client.access_code_hash')
            ->assertJsonPath('client.has_code', true);
    }

    public function test_marquer_un_client_comme_paye(): void
    {
        $client = $this->createClient('called');

        $this->actingAs($this->createAdmin(), 'web')
            ->patchJson("/api/admin/clients/{$client->id}", ['status' => 'paid'])
            ->assertOk();

        $this->assertSame('paid', $client->fresh()->status);
        $this->assertNotNull($client->fresh()->paid_at);
    }

    public function test_statut_invalide_refuse(): void
    {
        $client = $this->createClient();

        $this->actingAs($this->createAdmin(), 'web')
            ->patchJson("/api/admin/clients/{$client->id}", ['status' => 'nimporte'])
            ->assertStatus(422);
    }

    public function test_pas_de_seance_si_le_client_n_a_pas_paye(): void
    {
        $client = $this->createClient('called');

        $this->actingAs($this->createAdmin(), 'web')
            ->postJson("/api/admin/clients/{$client->id}/sessions", [
                'title' => 'Séance 1',
                'starts_at' => '2026-12-10 18:00',
                'duration_minutes' => 60,
                'status' => 'planned',
            ])
            ->assertStatus(422);
    }

    public function test_ajouter_modifier_et_supprimer_une_seance(): void
    {
        $client = $this->createClient('paid');
        $admin = $this->createAdmin();

        $session = $this->actingAs($admin, 'web')
            ->postJson("/api/admin/clients/{$client->id}/sessions", [
                'title' => 'Séance 1',
                'starts_at' => '2026-12-10 18:00',
                'duration_minutes' => 60,
                'status' => 'planned',
            ])
            ->assertCreated()
            ->json('session');

        $this->actingAs($admin, 'web')
            ->patchJson("/api/admin/sessions/{$session['id']}", [
                'title' => 'Séance 1',
                'starts_at' => '2026-12-10 19:00',
                'duration_minutes' => 90,
                'status' => 'done',
            ])
            ->assertOk()
            ->assertJsonPath('session.starts_at', '2026-12-10 19:00');

        $this->actingAs($admin, 'web')->deleteJson("/api/admin/sessions/{$session['id']}")->assertOk();

        $this->assertSame(0, $client->sessions()->count());
    }

    public function test_planning_global(): void
    {
        $paid = $this->createClient('paid');
        $paid->sessions()->create(['title' => 'Séance 1', 'starts_at' => '2026-12-10 18:00', 'duration_minutes' => 60]);
        $this->createClient('to_call');

        $this->actingAs($this->createAdmin(), 'web')
            ->getJson('/api/admin/sessions?from=2026-12-07&to=2026-12-13')
            ->assertOk()
            ->assertJsonCount(1, 'sessions')
            ->assertJsonCount(1, 'calls');
    }

    public function test_supprimer_un_client(): void
    {
        $client = $this->createClient();

        $this->actingAs($this->createAdmin(), 'web')->deleteJson("/api/admin/clients/{$client->id}")->assertOk();

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }
}
