<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Contenuti chiesti da Federico il 2/12/2026: email ufficiale, Pro Loco di Montalcino, merchandising nascosto. */
class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_show_the_official_email_and_the_montalcino_pro_loco(): void
    {
        $this->get('/contatti')->assertOk()
            ->assertSee('info@valdorciagravel.it')
            ->assertSee('Pro Loco di Montalcino')
            ->assertSee('342 852 2080')
            ->assertDontSee("Castiglione d'Orcia", false)
            ->assertDontSee('info@bikemontalcino.it');
    }

    public function test_merchandising_is_hidden_until_it_is_switched_back_on(): void
    {
        config(['event.merchandising_visible' => false]);
        $this->get('/merchandising')->assertRedirect('/');
        $this->get('/')->assertOk()->assertDontSee('href="/merchandising"', false);

        config(['event.merchandising_visible' => true]);
        $this->get('/merchandising')->assertOk();
        $this->get('/')->assertSee('href="/merchandising"', false);
    }
}
