<?php

namespace App\Http\Controllers;

use App\Jobs\SendTicketEmail;
use App\Models\Order;
use App\Models\PriceTier;
use App\Models\RouteChange;
use App\Models\Ticket;
use App\Services\Registration;
use App\Services\RouteChanger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Cambio di percorso fatto dall'iscritto dal link della pagina di conferma, entro la chiusura delle iscrizioni online.
 * Stessa quota: il cambio è immediato. Quota più alta: si paga la differenza (vedi RouteChangePaymentController).
 * Quota più bassa: si scrive all'organizzazione.
 */
class RouteChangeController extends Controller
{
    public function show(string $orderCode, string $ticketCode)
    {
        [$order, $ticket] = $this->find($orderCode, $ticketCode);

        return view('checkout.route-change', [
            'order' => $order,
            'ticket' => $ticket,
            'options' => $this->options($order, $ticket),
            'open' => $this->isOpen(),
        ]);
    }

    public function update(Request $request, string $orderCode, string $ticketCode)
    {
        [$order, $ticket] = $this->find($orderCode, $ticketCode);
        abort_unless($this->isOpen(), 403);

        $options = $this->options($order, $ticket);
        $allowed = collect($options)->filter(fn ($o) => $o['available'])->keys()->all();

        $validated = $request->validate([
            'route_choice' => ['required', Rule::in($allowed)],
            'payment_method' => ['nullable', 'in:stripe,paypal'],
            // Facoltativo: se manca, si carica dopo dal portale del certificato
            'medical_certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'route_choice.in' => 'Questo percorso non si può scegliere: forse nel frattempo è andato al completo.',
            'medical_certificate.mimes' => 'Il certificato medico deve essere un PDF o una foto (JPG, PNG).',
            'medical_certificate.max' => 'Il certificato medico non può superare i 5 MB.',
        ]);

        $previous = $ticket->route_choice;
        $target = $validated['route_choice'];
        $difference = $options[$target]['difference'];

        if ($difference > 0) {
            return $this->startPayment($request, $ticket, $target, $difference);
        }

        try {
            DB::transaction(function () use ($request, $ticket, $target) {
                // Il posto attuale si libera e se ne occupa uno sul nuovo percorso: il totale non cambia
                if (Registration::remainingByRoute()[$target] < 1) {
                    throw new RuntimeException('Il percorso ' . config("event.routes.$target.name") . ' è al completo.');
                }

                RouteChanger::move($ticket, $target, $request->file('medical_certificate'));
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['route_choice' => $e->getMessage()]);
        }

        Log::info('Percorso cambiato dall\'iscritto', ['ticket_id' => $ticket->id, 'from' => $previous, 'to' => $target]);
        SendTicketEmail::dispatch($ticket, $previous);

        return redirect()
            ->route('checkout.success', ['order_code' => $order->group_code])
            ->with('route_changed', 'Fatto: il biglietto di ' . $ticket->first_name . ' ' . $ticket->last_name . ' ora è per il ' . config("event.routes.$target.name") . '. Ti abbiamo mandato via email il PDF aggiornato.');
    }

    /** Quota più alta: si tiene il posto sul nuovo percorso e si passa al pagamento della differenza. */
    private function startPayment(Request $request, Ticket $ticket, string $target, float $difference)
    {
        $method = $request->input('payment_method');
        if (! $method) {
            return back()->withInput()->withErrors(['payment_method' => 'Scegli come pagare la differenza.']);
        }
        if ($method === 'stripe' && (blank(config('services.stripe.secret')) || blank(config('services.stripe.key')))) {
            return back()->withInput()->withErrors(['payment_method' => 'Il pagamento con carta in questo momento non è disponibile: prova con PayPal o scrivici.']);
        }

        try {
            $change = DB::transaction(function () use ($ticket, $target, $difference, $method) {
                // Un solo cambio in attesa per biglietto: una nuova richiesta sostituisce la precedente
                RouteChange::where('ticket_id', $ticket->id)->where('status', 'pending')->update(['status' => 'cancelled']);

                if (Registration::remainingByRoute()[$target] < 1) {
                    throw new RuntimeException('Il percorso ' . config("event.routes.$target.name") . ' è al completo.');
                }

                return RouteChange::create([
                    'code' => 'RCH_' . strtoupper(Str::random(12)),
                    'ticket_id' => $ticket->id,
                    'from_route' => $ticket->route_choice,
                    'to_route' => $target,
                    'amount' => $difference,
                    'payment_method' => $method,
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['route_choice' => $e->getMessage()]);
        }

        return redirect()->route('route-change.pay', $change->code);
    }

    /** @return array{0: Order, 1: Ticket} */
    private function find(string $orderCode, string $ticketCode): array
    {
        $order = Order::where('group_code', $orderCode)->where('status', 'paid')->firstOrFail();
        $ticket = $order->tickets()
            ->where('unique_ticket_code', $ticketCode)
            ->where('status', 'active')
            ->firstOrFail();

        return [$order, $ticket];
    }

    private function isOpen(): bool
    {
        return Registration::today()->lte(Carbon::parse(config('event.online_closes_iso'), 'Europe/Rome'));
    }

    /**
     * Stato di ogni altro percorso per questo biglietto. La differenza si calcola sulle quote
     * dello scaglione in cui ci si è iscritti (senza la tessera giornaliera).
     *
     * @return array<string, array{available: bool, reason: ?string, needs_certificate: bool, difference: float}>
     */
    private function options(Order $order, Ticket $ticket): array
    {
        $routes = config('event.routes');
        $tier = PriceTier::where('name', $order->discount_code)->first();
        $currentPrice = $tier?->priceFor($ticket->route_choice);
        $remaining = Registration::remainingByRoute();

        $options = [];
        foreach ($routes as $key => $route) {
            if ($key === $ticket->route_choice) {
                continue;
            }

            $price = $tier?->priceFor($key);
            $difference = ($currentPrice === null || $price === null) ? 0.0 : round($price - $currentPrice, 2);
            $reason = match (true) {
                $currentPrice === null || $price === null => 'contact',
                $difference < -0.009 => 'cheaper',
                $remaining[$key] < 1 => 'full',
                default => null,
            };

            $options[$key] = [
                'available' => $reason === null,
                'reason' => $reason,
                'needs_certificate' => RouteChanger::needsNewCertificate($ticket, $key),
                'difference' => max(0.0, $difference),
            ];
        }

        return $options;
    }
}
