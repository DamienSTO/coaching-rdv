<?php

namespace Tests\Unit;

use App\Models\Client;
use PHPUnit\Framework\TestCase;

class ClientTest extends TestCase
{
    public function test_le_nom_complet(): void
    {
        $client = new Client(['first_name' => 'Jean', 'last_name' => 'Dupont']);

        $this->assertSame('Jean Dupont', $client->full_name);
    }

    public function test_le_hash_du_code_ne_depend_pas_des_majuscules(): void
    {
        $this->assertSame(Client::hashCode('ABCD1234'), Client::hashCode('abcd1234'));
        $this->assertNotSame(Client::hashCode('ABCD1234'), Client::hashCode('ABCD1235'));
    }

    public function test_le_statut_paye(): void
    {
        $this->assertTrue((new Client(['status' => 'paid']))->isPaid());
        $this->assertFalse((new Client(['status' => 'called']))->isPaid());
    }
}
