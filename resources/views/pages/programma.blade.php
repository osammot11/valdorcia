@extends('layouts.app')

{{-- Programma 2027: partenze, segreteria e parcheggi dalla mail di Federico del 4/12/2026 (config/event.php). Il programma 2026 è nel commit 55ee0bc. --}}

@php($routes = config('event.routes'))

@section('content')
    <main>
        <section class="page-head">
            <div class="inner">
                <span class="kicker">Programma {{ config('event.edition_year') }}</span>
                <h1>Due giorni in Val d'Orcia.</h1>
                <p class="lead">{{ config('event.location') }} e Radicofani, {{ config('event.date_label') }}.</p>
            </div>
        </section>

        @include('partials.page-photo', ['photo' => 'timbro', 'alt' => 'Due bambine timbrano la road map di un ciclista al punto timbro, edizione 2026'])

        <section>
            <div class="inner grid-2">
                <div>
                    <span class="kicker">Partenze</span>
                    <h2>Tutti dalla Fortezza di {{ config('event.location') }}.</h2>
                </div>
                <div>
                    <ul class="schedule">
                        <li><strong>{{ config('event.saturday_label') }}</strong> <span>{{ $routes['luculliano']['name'] }}: ore {{ $routes['luculliano']['start'] }}, {{ $routes['luculliano']['start_note'] }}. Domenica si riparte da Radicofani alle 7:00.</span></li>
                        @foreach (['goloso', 'saporito', 'frugale'] as $key)
                            <li><strong>{{ config('event.sunday_label') }}</strong> <span>{{ $routes[$key]['name'] }}: ore {{ $routes[$key]['start'] }}</span></li>
                        @endforeach
                    </ul>
                    <p>Possiamo già anticipare il tema dell'edizione: il vino. Due percorsi su quattro passeranno sulle strade bianche e tra le vigne più belle delle nostre colline, con il Castello Banfi sullo sfondo. L'azienda Banfi aprirà i cancelli ai partecipanti del Saporito per un tratto esclusivo tra i suoi vigneti.</p>
                    <p>Le iscrizioni online aprono il 10 dicembre 2026: quote e scadenze sono nella pagina <a class="hyperlink" href="/iscrizione">iscrizioni</a>.</p>
                    @unless ($registrationOpen)
                        <p class="top-gap"><a class="btn" href="{{ route('iscrizione.ics') }}" download>Promemoria per l'apertura delle iscrizioni</a></p>
                    @endunless
                </div>
            </div>
        </section>

        <section class="page-band" id="segreteria">
            <div class="inner grid-2">
                <div>
                    <span class="kicker">Segreteria e pacchi gara</span>
                    <h2>{{ config('event.pickup_place') }}, {{ config('event.location') }}.</h2>
                </div>
                <div>
                    <p>Il pacco gara si ritira alla segreteria del {{ config('event.pickup_place') }}, mostrando il biglietto sul telefono o stampato. La segreteria è aperta:</p>
                    <ul class="schedule">
                        @foreach (config('event.office_hours') as $slot)
                            <li><strong>{{ $slot['day'] }}</strong> <span>{{ $slot['hours'] }}@if ($slot['note']) · {{ $slot['note'] }}@endif</span></li>
                        @endforeach
                    </ul>
                    <p>{{ config('event.parking') }} Gli eventi collaterali saranno pubblicati qui appena confermati.</p>
                </div>
            </div>
        </section>

        <section class="photo-pair-section">
            <div class="inner photo-pair">
                <img src="/images/home/luci-800.jpg" srcset="/images/home/luci-800.jpg 800w, /images/home/luci.jpg 1600w" sizes="(max-width: 640px) 100vw, 60vw" width="1600" height="1064" alt="Un gruppo di ciclisti con le luci accese sul selciato di un borgo, la sera" loading="lazy">
                <img src="/images/home/vicolo-800.jpg" srcset="/images/home/vicolo-800.jpg 532w, /images/home/vicolo.jpg 1064w" sizes="(max-width: 640px) 100vw, 30vw" width="1064" height="1600" alt="Un ciclista di notte in un vicolo lastricato, sotto un lampione" loading="lazy">
            </div>
        </section>
    </main>
@endsection
