<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmail;
use App\Models\Order;
use App\Models\RouteChange;
use App\Models\Ticket;
use App\Services\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Tests\TestCase;

/** Cambio verso un percorso con la quota più alta: si paga la differenza, poi il biglietto cambia. */
class RouteChangePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-03-01 09:00:00');
        Queue::fake();
        config(['services.stripe.webhook_secret' => self::WEBHOOK_SECRET]);
    }

    /** Iscritto al Goloso nello scaglione promo (28 €), con la tessera giornaliera da 10 €. */
    private function ticket(string $route = 'goloso'): Ticket
    {
        $order = Order::create(['group_code' => 'WFU_RCH', 'total_amount' => 38, 'payment_method' => 'stripe', 'status' => 'paid', 'discount_code' => 'Prezzo agevolato']);

        return $order->tickets()->create([
            'price_paid' => 38, 'day_card' => true, 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'route_choice' => $route,
            'dob' => '1985-04-12', 'birth_place' => 'Siena', 'residence_address' => 'Via di Prova 1', 'city' => 'Siena',
            'zip_code' => '53100', 'province' => 'Siena', 'region' => 'Toscana', 'country' => 'Italia', 'nationality' => 'IT',
            'email' => 'anna@example.com', 'phone' => '3330000000', 'status' => 'active', 'payment_tag' => 'Stripe',
            'unique_ticket_code' => 'TKT_RCH1', 'medical_certificate_path' => 'certificates/WFU_RCH/agonistico.pdf',
        ]);
    }

    private function url(): string
    {
        return '/ordine/WFU_RCH/biglietto/TKT_RCH1/percorso';
    }

    /** PayPal finto: crea l'ordine PAYPAL_RCH e alla cattura risponde con l'importo indicato. */
    private function fakePaypal(string $captured = '52.00'): void
    {
        $client = Mockery::mock(PayPalClient::class);
        $client->shouldReceive('setApiCredentials', 'getAccessToken');
        $client->shouldReceive('createOrder')->andReturn(['id' => 'PAYPAL_RCH', 'links' => [['rel' => 'approve', 'href' => 'https://paypal.test/approve']]]);
        $client->shouldReceive('capturePaymentOrder')->andReturn([
            'status' => 'COMPLETED',
            'purchase_units' => [['payments' => ['captures' => [['amount' => ['value' => $captured, 'currency_code' => 'EUR']]]]]],
        ]);
        $this->app->instance(PayPalClient::class, $client);
    }

    private function requestLuculliano(): RouteChange
    {
        $this->post($this->url(), ['route_choice' => 'luculliano', 'payment_method' => 'paypal'])
            ->assertRedirect();

        return RouteChange::firstOrFail();
    }

    public function test_the_difference_is_today_s_price_of_the_new_route_minus_what_was_paid(): void
    {
        $this->ticket();

        // Marzo, secondo scaglione: Luculliano 80 € - Goloso pagato in promo 28 € (la tessera giornaliera non conta)
        $this->get($this->url())->assertOk()
            ->assertSee('+ 52,00 € da pagare')
            ->assertSee('Stessa quota')
            ->assertSee('Paga la differenza con');

        // Ottobre, ultimi giorni: Luculliano 90 € - 28 €
        $this->travelTo('2027-10-05 09:00:00');
        $this->get($this->url())->assertSee('+ 62,00 € da pagare');
    }

    public function test_without_a_tier_open_today_only_same_price_changes_are_possible(): void
    {
        $this->ticket();
        $this->travelTo('2026-12-05 09:00:00'); // prima dell'apertura del 10 dicembre: nessuno scaglione aperto

        $this->get($this->url())->assertOk()->assertSee('Per questo cambio scrivici')->assertDontSee('da pagare');
        $this->post($this->url(), ['route_choice' => 'luculliano', 'payment_method' => 'paypal'])->assertSessionHasErrors('route_choice');
        $this->post($this->url(), ['route_choice' => 'saporito'])->assertRedirect();
        $this->assertSame('saporito', Ticket::first()->route_choice);
    }

    public function test_the_promo_lasts_until_january_31(): void
    {
        $this->travelTo('2027-01-31 09:00:00');
        $this->assertSame('Prezzo agevolato', Registration::publicTier()?->name);

        $this->travelTo('2027-02-01 09:00:00');
        $this->assertSame('Secondo scaglione', Registration::publicTier()?->name);
    }

    public function test_a_cheaper_route_still_needs_to_write_to_the_organizers(): void
    {
        $this->ticket('luculliano');

        $this->get($this->url())->assertOk()->assertSee('Quota più bassa: per passare a questo percorso scrivici');
        $this->post($this->url(), ['route_choice' => 'goloso'])->assertSessionHasErrors('route_choice');
        $this->assertSame('luculliano', Ticket::first()->route_choice);
    }

    public function test_a_paid_change_needs_a_payment_method_and_does_not_move_the_ticket_before_paying(): void
    {
        $ticket = $this->ticket();

        $this->post($this->url(), ['route_choice' => 'luculliano'])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, RouteChange::count());

        $change = $this->requestLuculliano();
        $this->assertSame('pending', $change->status);
        $this->assertSame(52.0, $change->amount);
        $this->assertSame('goloso', $ticket->fresh()->route_choice);
        Queue::assertNothingPushed();
    }

    public function test_a_pending_change_holds_a_seat_on_the_new_route(): void
    {
        $this->ticket();
        $before = Registration::remainingByRoute()['luculliano'];

        $this->requestLuculliano();
        $this->assertSame($before - 1, Registration::remainingByRoute()['luculliano']);

        // Una nuova richiesta sostituisce la precedente invece di tenere due posti
        $this->post($this->url(), ['route_choice' => 'luculliano', 'payment_method' => 'paypal']);
        $this->assertSame(1, RouteChange::where('status', 'pending')->count());
        $this->assertSame($before - 1, Registration::remainingByRoute()['luculliano']);

        // Dopo 15 minuti senza pagamento il posto si libera
        $this->travel(16)->minutes();
        $this->assertSame($before, Registration::remainingByRoute()['luculliano']);
    }

    public function test_paypal_payment_applies_the_change_once(): void
    {
        $ticket = $this->ticket();
        $this->fakePaypal();
        $change = $this->requestLuculliano();

        $this->get("/cambio-percorso/{$change->code}/pagamento")->assertRedirect('https://paypal.test/approve');
        $this->assertSame('PAYPAL_RCH', $change->fresh()->paypal_order_id);

        $this->get("/cambio-percorso/{$change->code}/conferma?token=PAYPAL_RCH")
            ->assertRedirect(route('checkout.success', ['order_code' => 'WFU_RCH']))
            ->assertSessionHas('route_changed');

        $ticket->refresh();
        $this->assertSame('luculliano', $ticket->route_choice);
        $this->assertEquals(90, $ticket->price_paid);
        $this->assertEquals(90, $ticket->order->total_amount);
        $this->assertSame('certificates/WFU_RCH/agonistico.pdf', $ticket->medical_certificate_path); // già agonistico
        $this->assertSame('paid', $change->fresh()->status);
        Queue::assertPushed(SendTicketEmail::class, 1);

        // Ritorno ripetuto: niente doppio addebito sul biglietto né email in più
        $this->get("/cambio-percorso/{$change->code}/conferma?token=PAYPAL_RCH")->assertRedirect();
        $this->assertEquals(90, $ticket->fresh()->price_paid);
        Queue::assertPushed(SendTicketEmail::class, 1);
    }

    public function test_a_wrong_paypal_token_or_amount_does_not_change_the_route(): void
    {
        $ticket = $this->ticket();
        $this->fakePaypal('1.00');
        $change = $this->requestLuculliano();
        $this->get("/cambio-percorso/{$change->code}/pagamento");

        $this->get("/cambio-percorso/{$change->code}/conferma?token=ALTRO")->assertRedirect($this->url())->assertSessionHasErrors('route_choice');
        $this->get("/cambio-percorso/{$change->code}/conferma?token=PAYPAL_RCH")->assertRedirect($this->url());

        $this->assertSame('goloso', $ticket->fresh()->route_choice);
        $this->assertSame('pending', $change->fresh()->status);
    }

    public function test_cancelling_on_paypal_frees_the_seat(): void
    {
        $this->ticket();
        $change = $this->requestLuculliano();

        $this->get("/cambio-percorso/{$change->code}/annulla")->assertRedirect($this->url())->assertSessionHasErrors('route_choice');
        $this->assertSame('cancelled', $change->fresh()->status);
        $this->get("/cambio-percorso/{$change->code}/pagamento")->assertRedirect($this->url());
    }

    public function test_the_stripe_webhook_applies_the_change_without_touching_the_order_status(): void
    {
        $ticket = $this->ticket('frugale');
        $ticket->update(['medical_certificate_path' => 'certificates/WFU_RCH/non-agonistico.pdf']);
        $change = RouteChange::create([
            'code' => 'RCH_TEST', 'ticket_id' => $ticket->id, 'from_route' => 'frugale', 'to_route' => 'luculliano',
            'amount' => 47, 'payment_method' => 'stripe', 'stripe_payment_intent_id' => 'pi_rch',
        ]);
        $event = ['id' => 'evt_rch', 'object' => 'event', 'type' => 'payment_intent.succeeded', 'data' => ['object' => [
            'id' => 'pi_rch', 'object' => 'payment_intent', 'metadata' => ['route_change_code' => 'RCH_TEST'],
        ]]];

        $this->sendEvent($event)->assertOk();
        $this->sendEvent($event)->assertOk(); // evento ripetuto

        $ticket->refresh();
        $this->assertSame('luculliano', $ticket->route_choice);
        $this->assertTrue($ticket->missingCertificate()); // il non agonistico non vale per il Luculliano
        $this->assertEquals(85, $ticket->price_paid);
        $this->assertSame('paid', $ticket->order->status);
        $this->assertSame('paid', $change->fresh()->status);
        Queue::assertPushed(SendTicketEmail::class, 1);
    }

    public function test_a_payment_for_a_ticket_that_changed_in_the_meantime_is_not_applied(): void
    {
        $ticket = $this->ticket();
        $change = RouteChange::create([
            'code' => 'RCH_OLD', 'ticket_id' => $ticket->id, 'from_route' => 'frugale', 'to_route' => 'luculliano',
            'amount' => 47, 'payment_method' => 'stripe', 'stripe_payment_intent_id' => 'pi_old',
        ]);

        app(\App\Services\RouteChanger::class)->finalize($change);

        $this->assertSame('goloso', $ticket->fresh()->route_choice);
        $this->assertEquals(38, $ticket->fresh()->price_paid);
        $this->assertSame('paid', $change->fresh()->status); // incassato: va rimborsato a mano (log di errore)
        Queue::assertNothingPushed();
    }

    private function sendEvent(array $event)
    {
        $payload = json_encode($event);
        $time = time();
        $signature = hash_hmac('sha256', "$time.$payload", self::WEBHOOK_SECRET);

        return $this->call('POST', '/webhook/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t=$time,v1=$signature",
        ], $payload);
    }
}
