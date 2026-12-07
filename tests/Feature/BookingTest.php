<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-07 08:00:00');
    }

    private function bookingData(array $data = []): array
    {
        return array_merge([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '06 12 34 56 78',
            'call_at' => '2026-12-08 10:00',
        ], $data);
    }

    public function test_on_peut_reserver_un_appel(): void
    {
        $response = $this->postJson('/api/bookings', $this->bookingData());

        $response->assertCreated()->assertJson(['first_name' => 'Jean', 'call_at' => '2026-12-08 10:00']);

        $this->assertDatabaseHas('clients', [
            'first_name' => 'Jean',
            'phone' => '0612345678',
            'status' => 'to_call',
        ]);
    }

    public function test_les_champs_sont_obligatoires(): void
    {
        $this->postJson('/api/bookings', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'last_name', 'phone', 'call_at']);
    }

    public function test_un_numero_invalide_est_refuse(): void
    {
        $this->postJson('/api/bookings', $this->bookingData(['phone' => 'abc']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_un_creneau_deja_pris_est_refuse(): void
    {
        $this->postJson('/api/bookings', $this->bookingData())->assertCreated();

        $this->postJson('/api/bookings', $this->bookingData(['first_name' => 'Paul']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('call_at');

        $this->assertSame(1, Client::count());
    }

    public function test_le_week_end_est_refuse(): void
    {
        $this->postJson('/api/bookings', $this->bookingData(['call_at' => '2026-12-12 10:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('call_at');
    }

    public function test_un_creneau_trop_proche_est_refuse(): void
    {
        $this->postJson('/api/bookings', $this->bookingData(['call_at' => '2026-12-07 09:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('call_at');
    }

    public function test_un_horaire_hors_creneaux_est_refuse(): void
    {
        $this->postJson('/api/bookings', $this->bookingData(['call_at' => '2026-12-08 20:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('call_at');
    }

    public function test_la_liste_des_creneaux_indique_ceux_deja_pris(): void
    {
        $this->postJson('/api/bookings', $this->bookingData())->assertCreated();

        $slots = collect($this->getJson('/api/slots?date=2026-12-08')->assertOk()->json('slots'));

        $this->assertCount(18, $slots);
        $this->assertFalse($slots->firstWhere('time', '10:00')['available']);
        $this->assertTrue($slots->firstWhere('time', '10:30')['available']);
    }

    public function test_pas_de_creneaux_le_week_end(): void
    {
        $this->getJson('/api/slots?date=2026-12-12')->assertOk()->assertJson(['slots' => []]);
    }
}
