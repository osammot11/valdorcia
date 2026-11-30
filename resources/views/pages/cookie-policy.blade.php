@extends('layouts.app')

@section('content')
    <main>
        <section class="page-head">
            <div class="inner">
                <span class="kicker">Note legali</span>
                <h1>Cookie Policy</h1>
            <p class="lead">Il sito utilizza cookie tecnici necessari al funzionamento, alla sicurezza e alla gestione delle preferenze espresse dall’utente.</p>
            </div>
        </section>

        <section>
            <div class="inner grid-2">
            <div class="card">
                <h2>Titolare</h2>
                <p class="top-margin-large">{{ config('event.organizer_legal_name') }} (in breve {{ config('event.organizer') }}), con sede in {{ config('event.organizer_address') }}, P.IVA e C.F. {{ config('event.organizer_vat') }}. Email <a class="hyperlink" href="mailto:{{ config('event.email') }}">{{ config('event.email') }}</a>.</p>
            </div>
            <div class="card">
                <h2>Cookie tecnici</h2>
                <p class="top-margin-large">Servono a mantenere attive le funzionalità essenziali del sito, come sessione, consenso cookie e protezioni del form.</p>
            </div>
            <div class="card">
                <h2>Gestione</h2>
                <p class="top-margin-large">Puoi modificare o cancellare i cookie dalle impostazioni del browser. Alcune funzioni potrebbero non essere disponibili senza cookie tecnici.</p>
            </div>
            </div>
        </section>
    </main>
@endsection
