<?php

namespace App\Http\Controllers;

use App\Models\RouteChange;
use App\Services\RouteChanger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Throwable;

/**
 * Pagamento della differenza per un cambio verso un percorso con la quota più alta.
 * Il cambio si applica solo dopo aver verificato il pagamento sul server (o dal webhook Stripe).
 */
class RouteChangePaymentController extends Controller
{
    /** Avvia il pagamento: pagina della carta (Stripe) o approvazione su PayPal. */
    public function pay(string $code)
    {
        $change = $this->find($code);
        if ($redirect = $this->alreadyHandled($change)) {
            return $redirect;
        }

        try {
            if ($change->payment_method === 'paypal') {
                return $this->startPaypal($change);
            }

            $intent = $this->stripeIntent($change);
            if ($intent->status === 'succeeded') {
                return $this->confirm(request(), $code);
            }
        } catch (Throwable $e) {
            Log::error('Errore avvio pagamento cambio percorso', ['route_change' => $change->code, 'message' => $e->getMessage()]);

            return $this->backToForm($change, 'Non siamo riusciti ad avviare il pagamento. Riprova tra poco.');
        }

        $ticket = $change->ticket;
        $routes = config('event.routes');

        return view('checkout.payment', [
            'kicker' => 'Biglietto ' . $ticket->unique_ticket_code,
            'heading' => 'Cambio di percorso',
            'intro' => 'Paga la differenza con carta: il cambio vale appena il pagamento è confermato.',
            'rows' => [
                'Partecipante' => $ticket->first_name . ' ' . $ticket->last_name,
                'Percorso' => ($routes[$change->from_route]['name'] ?? $change->from_route) . ' → ' . ($routes[$change->to_route]['name'] ?? $change->to_route),
            ],
            'amount' => $change->amount,
            'totalLabel' => 'Differenza',
            'clientSecret' => $intent->client_secret,
            'stripeKey' => config('services.stripe.key'),
            'returnUrl' => route('route-change.confirm', $change->code),
            'backUrl' => route('route-change.show', [$ticket->order->group_code, $ticket->unique_ticket_code]),
            'backLabel' => 'Torna alla scelta del percorso',
            'billingName' => trim($ticket->first_name . ' ' . $ticket->last_name),
            'billingEmail' => $ticket->email,
        ]);
    }

    /** Ritorno dal pagamento: si verifica sul server prima di applicare il cambio. */
    public function confirm(Request $request, string $code)
    {
        $change = $this->find($code);
        if ($redirect = $this->alreadyHandled($change)) {
            return $redirect;
        }

        try {
            $paid = $change->payment_method === 'paypal'
                ? $this->capturePaypal($change, (string) $request->query('token'))
                : $this->stripeSucceeded($change);
        } catch (Throwable $e) {
            Log::error('Errore verifica pagamento cambio percorso', ['route_change' => $change->code, 'message' => $e->getMessage()]);
            $paid = false;
        }

        if (! $paid) {
            return $this->backToForm($change, 'Il pagamento della differenza non è stato completato: il percorso non è cambiato.');
        }

        app(RouteChanger::class)->finalize($change);

        return $this->alreadyHandled($change->fresh());
    }

    /** PayPal annullato: il posto sul nuovo percorso si libera subito. */
    public function cancel(string $code)
    {
        $change = $this->find($code);
        if ($change->status === 'pending') {
            $change->update(['status' => 'cancelled']);
        }

        return $this->backToForm($change, 'Pagamento annullato: il percorso non è cambiato.');
    }

    private function find(string $code): RouteChange
    {
        return RouteChange::with('ticket.order')->where('code', $code)->firstOrFail();
    }

    /** Cambio già pagato o annullato: si torna ai biglietti o alla scelta del percorso. */
    private function alreadyHandled(RouteChange $change)
    {
        $ticket = $change->ticket;

        if ($change->status === 'paid') {
            $name = config("event.routes.{$change->to_route}.name");
            $message = $ticket->route_choice === $change->to_route
                ? "Fatto: il biglietto di {$ticket->first_name} {$ticket->last_name} ora è per il {$name}. Ti abbiamo mandato via email il PDF aggiornato."
                : 'Abbiamo ricevuto il pagamento, ma il biglietto nel frattempo è cambiato: ti contattiamo noi per il rimborso.';

            return redirect()->route('checkout.success', ['order_code' => $ticket->order->group_code])->with('route_changed', $message);
        }

        if ($change->status === 'cancelled') {
            return $this->backToForm($change, 'Questa richiesta di cambio non è più valida: scegli di nuovo il percorso.');
        }

        return null;
    }

    private function backToForm(RouteChange $change, string $message)
    {
        return redirect()
            ->route('route-change.show', [$change->ticket->order->group_code, $change->ticket->unique_ticket_code])
            ->withErrors(['route_choice' => $message]);
    }

    private function stripeIntent(RouteChange $change)
    {
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

        if ($change->stripe_payment_intent_id) {
            $intent = \Stripe\PaymentIntent::retrieve($change->stripe_payment_intent_id);
            if ($intent->status !== 'canceled') {
                return $intent;
            }
        }

        $ticket = $change->ticket;
        $intent = \Stripe\PaymentIntent::create([
            'amount' => (int) round($change->amount * 100),
            'currency' => 'eur',
            'payment_method_types' => ['card'],
            'description' => 'Cambio percorso ' . config('event.name') . ' - Biglietto ' . $ticket->unique_ticket_code,
            'receipt_email' => $ticket->email,
            // Niente group_code: il webhook deve riconoscerlo come cambio di percorso, non come ordine
            'metadata' => ['route_change_code' => $change->code],
        ]);
        $change->update(['stripe_payment_intent_id' => $intent->id]);

        return $intent;
    }

    private function stripeSucceeded(RouteChange $change): bool
    {
        if (! $change->stripe_payment_intent_id) {
            return false;
        }

        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
        $intent = \Stripe\PaymentIntent::retrieve($change->stripe_payment_intent_id);

        return $intent->status === 'succeeded'
            && ($intent->metadata->route_change_code ?? null) === $change->code
            && (int) $intent->amount === (int) round($change->amount * 100);
    }

    private function startPaypal(RouteChange $change)
    {
        $provider = app(PayPalClient::class);
        $provider->setApiCredentials(config('paypal'));
        $provider->getAccessToken();

        $response = $provider->createOrder([
            'intent' => 'CAPTURE',
            'application_context' => [
                'return_url' => route('route-change.confirm', $change->code),
                'cancel_url' => route('route-change.cancel', $change->code),
            ],
            'purchase_units' => [[
                'description' => 'Cambio percorso ' . config('event.name') . ' - Biglietto ' . $change->ticket->unique_ticket_code,
                'amount' => ['currency_code' => 'EUR', 'value' => number_format($change->amount, 2, '.', '')],
            ]],
        ]);

        foreach ($response['links'] ?? [] as $link) {
            if (($link['rel'] ?? null) === 'approve' && ! empty($response['id'])) {
                $change->update(['paypal_order_id' => $response['id']]);

                return redirect()->away($link['href']);
            }
        }

        return $this->backToForm($change, 'Qualcosa è andato storto con PayPal: riprova o scegli la carta.');
    }

    private function capturePaypal(RouteChange $change, string $token): bool
    {
        // Il token deve essere quello creato per questo cambio, altrimenti si potrebbe pagare un importo diverso
        if ($token === '' || $token !== $change->paypal_order_id) {
            Log::warning('Token PayPal che non corrisponde al cambio di percorso', ['route_change' => $change->code]);

            return false;
        }

        $provider = app(PayPalClient::class);
        $provider->setApiCredentials(config('paypal'));
        $provider->getAccessToken();
        $response = $provider->capturePaymentOrder($token);

        $captured = $response['purchase_units'][0]['payments']['captures'][0]['amount'] ?? null;
        $amountMatches = $captured
            && ($captured['currency_code'] ?? null) === 'EUR'
            && abs((float) $captured['value'] - $change->amount) < 0.005;

        if (($response['status'] ?? null) === 'COMPLETED' && ! $amountMatches) {
            Log::error('Importo PayPal del cambio percorso diverso dalla differenza', ['route_change' => $change->code, 'captured' => $captured]);
        }

        return ($response['status'] ?? null) === 'COMPLETED' && $amountMatches;
    }
}
