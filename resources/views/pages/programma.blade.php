@extends('layouts.app')

{{-- Programma 2027 in via di definizione (richiesta di Federico, 3/11/2026). Il programma 2026 è nel commit 55ee0bc. --}}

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
                    <span class="kicker">In via di definizione</span>
                    <h2>Orari e appuntamenti in arrivo.</h2>
                </div>
                <div>
                    <p>Il programma dell'edizione {{ config('event.edition_year') }} è in via di definizione: ritiro dei pacchi gara, partenze ed eventi collaterali saranno pubblicati qui appena confermati dall'organizzazione.</p>
                    <p>Possiamo già anticipare il tema dell'edizione: il vino. Due percorsi su quattro passeranno sulle strade bianche e tra le vigne più belle delle nostre colline, con il Castello Banfi sullo sfondo. L'azienda Banfi aprirà i cancelli ai partecipanti del Saporito per un tratto esclusivo tra i suoi vigneti.</p>
                    <p>Intanto puoi segnare le date: {{ \Illuminate\Support\Str::lower(config('event.saturday_label')) }} e {{ \Illuminate\Support\Str::lower(config('event.sunday_label')) }} 2027, con partenza dalla Fortezza di {{ config('event.location') }}. Le iscrizioni online aprono il 10 dicembre 2026: quote e scadenze sono nella pagina <a class="hyperlink" href="/iscrizione">iscrizioni</a>.</p>
                    @unless ($registrationOpen)
                        <p class="top-gap"><a class="btn" href="{{ route('iscrizione.ics') }}" download>Promemoria per l'apertura delle iscrizioni</a></p>
                    @endunless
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
