<?php

namespace App\Services;

use App\Jobs\SendTicketEmail;
use App\Models\Order;
use App\Models\RouteChange;
use App\Models\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sposta un biglietto su un altro percorso. Lo usano sia il cambio gratuito (stessa quota)
 * sia quello a pagamento, quando la differenza risulta pagata.
 */
class RouteChanger
{
    /** Il percorso di destinazione richiede un certificato agonistico che il biglietto non ha. */
    public static function needsNewCertificate(Ticket $ticket, string $target): bool
    {
        $routes = config('event.routes');
        $hasCompetitive = $ticket->medical_certificate_path
            && ($routes[$ticket->route_choice]['certificate'] ?? null) === 'agonistico';

        return ($routes[$target]['certificate'] ?? null) === 'agonistico' && ! $hasCompetitive;
    }

    /** Da chiamare dentro una transazione. */
    public static function move(Ticket $ticket, string $target, ?UploadedFile $certificate = null, float $extra = 0): void
    {
        $data = ['route_choice' => $target];

        if ($certificate) {
            $data['medical_certificate_path'] = $certificate->store('certificates/' . $ticket->order->group_code, 'local');
            $data['certificate_reminded_at'] = null;
        } elseif (static::needsNewCertificate($ticket, $target)) {
            // Il certificato non agonistico non vale più per il nuovo percorso: torna "da caricare"
            $data['medical_certificate_path'] = null;
            $data['certificate_reminded_at'] = null;
        }

        if ($extra > 0) {
            $data['price_paid'] = round((float) $ticket->price_paid + $extra, 2);
        }

        $ticket->update($data);
    }

    /**
     * Differenza pagata: applica il cambio una volta sola. Può arrivare due volte quasi insieme
     * (webhook Stripe e ritorno sulla pagina), quindi si blocca la riga.
     */
    public function finalize(RouteChange $change): void
    {
        $applied = DB::transaction(function () use ($change) {
            $locked = RouteChange::whereKey($change->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid') {
                return null;
            }

            $locked->update(['status' => 'paid', 'paid_at' => now()]);
            $ticket = Ticket::whereKey($locked->ticket_id)->lockForUpdate()->firstOrFail();

            // Nel frattempo il biglietto è cambiato (altro cambio, annullato dall'admin): il pagamento va rimborsato a mano
            if ($ticket->status !== 'active' || $ticket->route_choice !== $locked->from_route) {
                Log::error('Differenza pagata per un cambio di percorso non più applicabile: da rimborsare', [
                    'route_change' => $locked->code, 'ticket_id' => $ticket->id, 'amount' => $locked->amount,
                ]);

                return null;
            }

            if (Registration::remainingByRoute()[$locked->to_route] < 1) {
                // Posto tenuto scaduto e percorso pieno: il pagamento è già avvenuto, il cambio si applica comunque
                Log::warning('Cambio di percorso pagato oltre il limite dei posti', ['route_change' => $locked->code, 'to' => $locked->to_route]);
            }

            static::move($ticket, $locked->to_route, extra: $locked->amount);
            Order::whereKey($ticket->order_id)->update(['total_amount' => DB::raw('total_amount + ' . number_format($locked->amount, 2, '.', ''))]);

            SendTicketEmail::dispatch($ticket, $locked->from_route)->afterCommit();

            return $ticket;
        });

        if ($applied) {
            Log::info('Percorso cambiato con pagamento della differenza', ['route_change' => $change->code, 'ticket_id' => $applied->id]);
        }

        $change->refresh();
    }
}
