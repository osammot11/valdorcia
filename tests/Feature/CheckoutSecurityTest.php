<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Tests\TestCase;

class CheckoutSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    private function paypalOrder(float $total = 56, string $paypalId = 'PAYPAL_A', array $attributes = []): Order
    {
        $order = Order::create(array_merge([
            'group_code' => 'WFU_' . strtoupper(uniqid()),
            'total_amount' => $total,
            'payment_method' => 'paypal',
            'status' => 'pending',
            'paypal_order_id' => $paypalId,
        ], $attributes));

        $order->tickets()->create([
            'price_paid' => $total, 'first_name' => 'Test', 'last_name' => 'Rossi', 'route_choice' => 'saporito',
            'dob' => '1985-04-12', 'birth_place' => 'Siena', 'residence_address' => 'Via di Prova 1', 'city' => 'Siena',
            'zip_code' => '53100', 'province' => 'Siena', 'region' => 'Toscana', 'country' => 'Italia', 'nationality' => 'IT',
            'email' => 'test@example.com', 'phone' => '3330000000', 'status' => 'pending', 'payment_tag' => 'Paypal',
        ]);

        return $order;
    }

    /** Client PayPal finto che risponde alla cattura con l'importo indicato */
    private function fakePaypalCapture(string $value, string $currency = 'EUR'): void
    {
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldReceive('setApiCredentials', 'getAccessToken');
        $client->shouldReceive('capturePaymentOrder')->andReturn([
            'status' => 'COMPLETED',
            'purchase_units' => [['payments' => ['captures' => [['amount' => ['value' => $value, 'currency_code' => $currency]]]]]],
        ]);
        $this->app->instance(PayPalClient::class, $client);
    }

    public function test_a_paypal_token_from_another_order_does_not_pay_this_one(): void
    {
        $expensive = $this->paypalOrder(560, 'PAYPAL_A');
        $this->paypalOrder(28, 'PAYPAL_B');
        // Il token dell'ordine B non deve nemmeno arrivare alla cattura su PayPal
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldNotReceive('capturePaymentOrder');
        $this->app->instance(PayPalClient::class, $client);

        $this->get("/checkout/success/{$expensive->group_code}?token=PAYPAL_B")
            ->assertRedirect(route('checkout.cancel', ['order' => $expensive->group_code]));

        $this->assertNotSame('paid', $expensive->fresh()->status);
    }

    public function test_the_order_is_paid_with_its_own_token_and_matching_amount(): void
    {
        $order = $this->paypalOrder(56, 'PAYPAL_A');
        $this->fakePaypalCapture('56.00');

        $this->get("/checkout/success/{$order->group_code}?token=PAYPAL_A")->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_a_capture_with_a_different_amount_does_not_pay_the_order(): void
    {
        $order = $this->paypalOrder(56, 'PAYPAL_A');
        $this->fakePaypalCapture('1.00');

        $this->get("/checkout/success/{$order->group_code}?token=PAYPAL_A")
            ->assertRedirect(route('checkout.cancel', ['order' => $order->group_code]));

        $this->assertNotSame('paid', $order->fresh()->status);
    }

    public function test_cancelling_paypal_frees_the_seats_and_the_order_can_no_longer_be_paid(): void
    {
        $order = $this->paypalOrder();
        $this->assertSame(1, Registration::takenByRoute()['saporito']);

        $this->get("/checkout/cancel/{$order->group_code}")->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, Registration::takenByRoute()['saporito']);

        $this->fakePaypalCapture('56.00');
        $this->get("/checkout/success/{$order->group_code}?token=PAYPAL_A")
            ->assertRedirect(route('checkout.cancel', ['order' => $order->group_code]));
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_an_unpaid_order_holds_its_seats_for_fifteen_minutes(): void
    {
        $this->paypalOrder();

        $this->travel(14)->minutes();
        $this->assertSame(1, Registration::takenByRoute()['saporito']);

        $this->travel(2)->minutes();
        $this->assertSame(0, Registration::takenByRoute()['saporito']);
    }

    public function test_guessing_ticket_codes_is_blocked_after_thirty_attempts_per_minute(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get("/ticket/TKT_GUESS{$i}/download")->assertNotFound();
        }

        $this->get('/ticket/TKT_GUESS99/download')->assertStatus(429);
    }

    public function test_login_is_blocked_after_five_failed_attempts_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@example.com', 'password' => 'sbagliata'])->assertRedirect();
        }

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'sbagliata'])->assertStatus(429);
    }
}
