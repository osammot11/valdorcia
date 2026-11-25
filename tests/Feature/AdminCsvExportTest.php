<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_values_that_look_like_formulas_are_exported_as_text(): void
    {
        $order = Order::create(['group_code' => 'WFU_CSVTEST', 'total_amount' => 28, 'payment_method' => 'stripe', 'status' => 'paid']);
        $order->tickets()->create([
            'price_paid' => 28, 'first_name' => '=HYPERLINK("http://evil.example","clic")', 'last_name' => 'Rossi',
            'route_choice' => 'saporito', 'dob' => '1985-04-12', 'birth_place' => 'Siena', 'residence_address' => 'Via di Prova 1',
            'city' => '@SUM(1+1)', 'zip_code' => '53100', 'province' => 'Siena', 'region' => 'Toscana', 'country' => 'Italia',
            'nationality' => 'IT', 'email' => 'test@example.com', 'phone' => '+393330000000', 'status' => 'active',
            'payment_tag' => 'Stripe', 'unique_ticket_code' => 'TKT_CSVTEST',
        ]);

        $csv = $this->actingAs(User::factory()->create())->get('/admin/export-csv')->streamedContent();

        $this->assertStringContainsString(';"\'=HYPERLINK(""HTTP://EVIL.EXAMPLE"",""CLIC"")";', $csv);
        $this->assertStringContainsString(";'@SUM(1+1);", $csv);
        $this->assertStringContainsString(";'+393330000000;", $csv);
        // I valori normali restano com'erano
        $this->assertStringContainsString(';ROSSI;', $csv);
        $this->assertStringContainsString('TKT_CSVTEST;', $csv);
    }
}
