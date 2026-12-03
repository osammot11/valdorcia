@extends('layouts.app')

@section('title', 'Cambia percorso | ' . config('event.name'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@php
    $routes = config('event.routes');
    $current = $routes[$ticket->route_choice] ?? null;
    $reasons = [
        'cheaper' => 'Quota più bassa: per passare a questo percorso scrivici',
        'contact' => 'Per questo cambio scrivici',
        'full' => 'Al completo',
    ];
    $anyAvailable = collect($options)->contains('available', true);
    $anyPaid = collect($options)->contains(fn ($o) => $o['available'] && $o['difference'] > 0);
    $euro = fn ($v) => number_format($v, 2, ',', '.') . ' €';
@endphp

@section('content')
    <main class="confirm">
        <section class="page-head">
            <div class="inner">
                <span class="kicker">Cambia percorso</span>
                <h1>{{ $ticket->first_name }} {{ $ticket->last_name }}</h1>
                <p class="lead">Ora sei iscritto al <strong>{{ $current['name'] ?? $ticket->route_choice }}</strong>{{ $current ? ' (' . $current['km'] . ' km)' : '' }}. Puoi cambiare percorso fino al {{ config('event.online_closes_label') }}: se il nuovo percorso ha una quota più alta paghi solo la differenza. Il codice del biglietto resta lo stesso e ti mandiamo via email il PDF aggiornato.</p>
            </div>
        </section>

        <section class="confirm__body">
            <div class="inner">
                @if (! $open)
                    <p class="confirm__alert">Il cambio di percorso online è chiuso. Per richieste scrivi a <a class="hyperlink" href="mailto:{{ config('event.email') }}">{{ config('event.email') }}</a> indicando il codice biglietto {{ $ticket->unique_ticket_code }}.</p>
                @else
                    <form method="POST" action="{{ route('route-change.update', [$order->group_code, $ticket->unique_ticket_code]) }}" enctype="multipart/form-data" class="route-change">
                        @csrf

                        @if ($errors->any())
                            <div class="confirm__alert" role="alert">
                                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                            </div>
                        @endif

                        <fieldset class="route-options">
                            <legend class="kicker">Nuovo percorso</legend>
                            @foreach ($options as $key => $option)
                                @php $route = $routes[$key]; @endphp
                                <label @class(['route-option', 'is-disabled' => ! $option['available']])>
                                    <input type="radio" name="route_choice" value="{{ $key }}" data-needs-certificate="{{ $option['needs_certificate'] ? 1 : 0 }}" data-difference="{{ $option['difference'] }}" @disabled(! $option['available']) @checked(old('route_choice') === $key) required>
                                    <span class="route-option__km">{{ $route['km'] }}<small>km</small></span>
                                    <span class="route-option__info">
                                        <strong>{{ $route['name'] }}</strong>
                                        <small>{{ $route['level'] }} · certificato {{ $route['certificate'] }}</small>
                                        @if (! $option['available'])
                                            <em>{{ $reasons[$option['reason']] }}</em>
                                        @elseif ($option['difference'] > 0)
                                            <em class="route-option__price">+ {{ $euro($option['difference']) }} da pagare</em>
                                        @else
                                            <em class="route-option__price">Stessa quota</em>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>

                        @if ($anyPaid)
                            <fieldset class="route-options payment-choice" id="payment-box" hidden>
                                <legend class="kicker">Paga la differenza con</legend>
                                <label class="payment-choice__option"><input type="radio" name="payment_method" value="stripe" @checked(old('payment_method', 'stripe') === 'stripe')> <span>Carta</span></label>
                                <label class="payment-choice__option"><input type="radio" name="payment_method" value="paypal" @checked(old('payment_method') === 'paypal')> <span>PayPal</span></label>
                                <p class="confirm__note" id="paid-certificate-note" hidden>Il percorso scelto richiede il certificato di idoneità agonistica per il ciclismo: dopo il pagamento lo carichi dalla pagina del certificato (ti ricordiamo via email ogni 10 giorni finché manca).</p>
                            </fieldset>
                        @endif

                        <div class="certificate-box" id="certificate-box" @if (! collect($options)->contains('needs_certificate', true)) hidden @endif>
                            <label for="medical_certificate" class="kicker">Certificato medico agonistico</label>
                            <p>Il percorso scelto richiede il certificato di idoneità agonistica per il ciclismo. PDF o foto, massimo 5 MB. Se non l'hai ancora puoi caricarlo dopo dalla pagina del certificato: ti ricordiamo via email ogni 10 giorni.</p>
                            <input type="file" id="medical_certificate" name="medical_certificate" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        </div>

                        <div class="confirm__actions">
                            @if ($anyAvailable)
                                <button type="submit" class="btn" id="route-change-submit">Conferma il cambio</button>
                            @endif
                            <a href="{{ route('checkout.success', ['order_code' => $order->group_code]) }}" class="hyperlink">Torna ai biglietti</a>
                        </div>

                        <p class="confirm__note">Per un percorso con la quota più alta paghi la sua quota di oggi meno quella che hai già versato per il percorso attuale (la tessera giornaliera non conta). La quota versata non è rimborsabile: per passare a un percorso con una quota più bassa scrivi a <a class="hyperlink" href="mailto:{{ config('event.email') }}">{{ config('event.email') }}</a> indicando il codice biglietto {{ $ticket->unique_ticket_code }}.</p>
                    </form>
                @endif
            </div>
        </section>
    </main>

    <script>
        // Certificato da caricare subito solo per i cambi gratuiti; per quelli a pagamento si sceglie come pagare
        // (il server controlla comunque tutto)
        (function () {
            const box = document.getElementById('certificate-box');
            const payment = document.getElementById('payment-box');
            const paidNote = document.getElementById('paid-certificate-note');
            const submit = document.getElementById('route-change-submit');
            if (!box) return;
            function sync() {
                const chosen = document.querySelector('input[name=route_choice]:checked');
                const needed = chosen && chosen.dataset.needsCertificate === '1';
                const paid = chosen && parseFloat(chosen.dataset.difference) > 0;
                box.hidden = !needed || paid;
                if (payment) payment.hidden = !paid;
                if (paidNote) paidNote.hidden = !(needed && paid);
                if (submit) submit.textContent = paid ? 'Vai al pagamento' : 'Conferma il cambio';
            }
            document.querySelectorAll('input[name=route_choice]').forEach(r => r.addEventListener('change', sync));
            sync();
        })();
    </script>
@endsection
