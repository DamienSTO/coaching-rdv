<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['coaching.stripe.webhook_secret' => $this->secret]);
    }

    private function sendWebhook(string $payload, ?string $signature = null)
    {
        if ($signature === null) {
            $time = time();
            $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$payload, $this->secret);
        }

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    private function paymentSucceededPayload(int $clientId): string
    {
        return json_encode([
            'id' => 'evt_test',
            'object' => 'event',
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_test_123',
                    'object' => 'payment_intent',
                    'status' => 'succeeded',
                    'metadata' => ['client_id' => (string) $clientId],
                ],
            ],
        ]);
    }

    public function test_une_signature_invalide_est_refusee(): void
    {
        $client = Client::create(['first_name' => 'Jean', 'last_name' => 'Dupont', 'phone' => '0612345678', 'call_at' => '2026-12-08 10:00', 'status' => 'called']);

        $this->sendWebhook($this->paymentSucceededPayload($client->id), 't=1,v1=faux')->assertStatus(400);

        $this->assertSame('called', $client->fresh()->status);
    }

    public function test_un_paiement_reussi_passe_le_client_en_vert(): void
    {
        $client = Client::create(['first_name' => 'Jean', 'last_name' => 'Dupont', 'phone' => '0612345678', 'call_at' => '2026-12-08 10:00', 'status' => 'called']);

        $this->sendWebhook($this->paymentSucceededPayload($client->id))->assertOk();

        $client->refresh();
        $this->assertSame('paid', $client->status);
        $this->assertNotNull($client->paid_at);
        $this->assertSame('pi_test_123', $client->stripe_payment_intent_id);
    }
}
