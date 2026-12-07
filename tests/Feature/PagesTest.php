<?php

namespace Tests\Feature;

use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_les_pages_du_site_renvoient_l_application_vue(): void
    {
        foreach (['/', '/connexion', '/espace/planning', '/admin', '/admin/planning'] as $url) {
            $this->get($url)->assertOk()->assertSee('<div id="app"></div>', false);
        }
    }

    public function test_une_route_api_inconnue_renvoie_404(): void
    {
        $this->getJson('/api/nexiste-pas')->assertNotFound();
    }
}
