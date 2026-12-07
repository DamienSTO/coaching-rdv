<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAreaTest extends TestCase
{
    use RefreshDatabase;

    private function createClient(string $status = 'called', string $firstName = 'Jean'): Client
    {
        return Client::create([
            'first_name' => $firstName,
            'last_name' => 'Dupont',
            'phone' => '0612345678',
            'call_at' => '2026-12-08 10:00',
            'status' => $status,
        ]);
    }

    public function test_connexion_avec_le_code(): void
    {
        $client = $this->createClient();
        $code = $client->generateAccessCode();

        $this->postJson('/api/client/login', ['code' => strtolower($code)])
            ->assertOk()
            ->assertJsonPath('client.id', $client->id);

        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_un_mauvais_code_est_refuse(): void
    {
        $this->postJson('/api/client/login', ['code' => 'AAAA-BBBB'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_l_ancien_code_ne_marche_plus_apres_regeneration(): void
    {
        $client = $this->createClient();
        $oldCode = $client->generateAccessCode();
        $client->generateAccessCode();

        $this->postJson('/api/client/login', ['code' => $oldCode])->assertStatus(422);
    }

    public function test_un_visiteur_ne_peut_pas_voir_un_planning(): void
    {
        $this->getJson('/api/client/planning')->assertUnauthorized();
        $this->getJson('/api/client/payment')->assertUnauthorized();
    }

    public function test_le_client_voit_uniquement_ses_seances(): void
    {
        $client = $this->createClient('paid');
        $other = $this->createClient('paid', 'Paul');

        $client->sessions()->create(['title' => 'Ma séance', 'starts_at' => '2026-12-10 18:00', 'duration_minutes' => 60]);
        $client->sessions()->create(['title' => 'Annulée', 'starts_at' => '2026-12-11 18:00', 'duration_minutes' => 60, 'status' => 'cancelled']);
        $other->sessions()->create(['title' => 'Séance de Paul', 'starts_at' => '2026-12-10 18:00', 'duration_minutes' => 60]);

        $this->actingAs($client, 'client')
            ->getJson('/api/client/planning')
            ->assertOk()
            ->assertJsonCount(1, 'sessions')
            ->assertJsonPath('sessions.0.title', 'Ma séance');
    }

    public function test_envoyer_un_message_au_coach(): void
    {
        $client = $this->createClient();

        $this->actingAs($client, 'client')
            ->postJson('/api/client/contact', ['subject' => 'Question', 'body' => 'Bonjour !'])
            ->assertCreated();

        $this->assertDatabaseHas('contact_messages', ['client_id' => $client->id, 'subject' => 'Question']);
    }

    public function test_infos_de_paiement(): void
    {
        $client = $this->createClient();
        $client->update(['price_cents' => 9900]);

        $this->actingAs($client, 'client')
            ->getJson('/api/client/payment')
            ->assertOk()
            ->assertJson(['amount_cents' => 9900, 'paid' => false]);
    }

    public function test_un_client_qui_a_deja_paye_ne_peut_pas_repayer(): void
    {
        $client = $this->createClient('paid');

        $this->actingAs($client, 'client')->postJson('/api/client/payment/intent')->assertStatus(409);
    }

    public function test_deconnexion(): void
    {
        $client = $this->createClient();

        $this->actingAs($client, 'client')->postJson('/api/client/logout')->assertOk();

        $this->assertGuest('client');
    }
}
