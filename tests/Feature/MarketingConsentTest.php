<?php

namespace Tests\Feature;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Consenso a newsletter e comunicazioni: facoltativo e per ogni partecipante, separato dal regolamento. */
class MarketingConsentTest extends TestCase
{
    use RefreshDatabase;

    private function participant(string $first, ?string $consent): array
    {
        return array_filter([
            'first_name' => $first, 'last_name' => 'Bianchi', 'route_choice' => 'frugale', 'dob' => '1985-04-12',
            'birth_place' => 'Siena', 'residence_address' => 'Via di Prova 1', 'city' => 'Siena', 'zip_code' => '53100',
            'province' => 'Siena', 'region' => 'Toscana', 'country' => 'Italia', 'nationality' => 'IT',
            'email' => strtolower($first) . '@example.com', 'phone' => '3330000000', 'membership' => 'giornaliera',
            'celiac' => '0', 'marketing_consent' => $consent,
        ], fn ($v) => $v !== null);
    }

    public function test_the_consent_is_optional_and_saved_for_each_participant(): void
    {
        $this->travelTo('2027-03-01 09:00:00');

        $this->post('/checkout', [
            'payment_method' => 'paypal',
            'truthful_declaration' => '1',
            'tickets' => [$this->participant('Anna', '1'), $this->participant('Bruno', '0'), $this->participant('Carla', null)],
        ])->assertSessionDoesntHaveErrors(['tickets', 'tickets.*']);

        $this->assertTrue((bool) Ticket::where('first_name', 'Anna')->value('marketing_consent'));
        $this->assertFalse((bool) Ticket::where('first_name', 'Bruno')->value('marketing_consent'));
        $this->assertFalse((bool) Ticket::where('first_name', 'Carla')->value('marketing_consent'));
    }

    public function test_the_form_shows_the_unchecked_optional_box(): void
    {
        $this->travelTo('2027-03-01 09:00:00');

        $this->get('/iscrizione')->assertOk()
            ->assertSee('Voglio ricevere la newsletter', false)
            ->assertDontSee('name="tickets[0][marketing_consent]" value="1" checked', false);
    }
}
