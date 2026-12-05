@extends('layouts.app')

@section('content')
    <main>
        <section class="page-head">
            <div class="inner">
                <span class="kicker">Chi siamo</span>
                <h1>{{ config('event.organizer') }}.</h1>
                <p class="lead">Dal 1990 a Castelnuovo dell'Abate, nel comune di Montalcino: la prima associazione a credere nel cicloturismo sulle strade bianche della Val d'Orcia.</p>
            </div>
        </section>

        <section>
            <div class="inner intro">
                <div>
                    <span class="kicker">La storia</span>
                    <h2>Dalla mountain bike alle gravel.</h2>
                </div>
                <div class="intro__body">
                    <p>Il Team Orso on Bike nasce nel 1990 dalla passione di Roberto Piccini e Mauro Pieri per il loro territorio e per le mountain bike, allora appena arrivate. Da lì è nata la Granfondo del Brunello, una delle granfondo mtb più partecipate della zona.</p>
                    <p>Nel 2001 la granfondo è entrata in Val d'Orcia ed è diventata la Granfondo del Brunello e della Val d'Orcia, superando molte volte i 1000 iscritti. Il team ha inventato e promosso la Coppa Toscana MTB, poi le Granfondo dei Sapori, il MTB Tour Toscana, il Circuito Umbria Tuscany MTB e Terre di Siena strada &amp; mtb, il circuito che ha anticipato il gravel.</p>
                    <p>Nel 2022 è arrivata {{ config('event.name') }}: centinaia di partecipanti da tutto il mondo già alla prima edizione, su ogni tipo di bici. Nel 2026 gli iscritti sono stati 740 e per la prima volta abbiamo pensato al bikepacking, con il Luculliano.</p>
                </div>
            </div>
        </section>

        <section>
            <div class="inner grid-2 signage">
                <div>
                    <span class="kicker">Segnaletica permanente</span>
                    <h2>Il Luculliano, tutto l'anno.</h2>
                    <p>Nel 2026 l'Amministrazione Provinciale di Siena ha deliberato la segnaletica permanente {{ config('event.name') }} lungo il tracciato del Luculliano, che passa anche dal borgo di Campiglia d'Orcia: 161 km segnalati, pedalabili tutto l'anno.</p>
                </div>
                <figure class="signage__photo">
                    <img src="/images/home/cartello-800.jpg" srcset="/images/home/cartello-800.jpg 800w, /images/home/cartello.jpg 1600w" sizes="(max-width: 960px) 100vw, 50vw" width="1600" height="900" alt="Un ciclista con una gravel rosa davanti al cartello stradale marrone &quot;Val d'Orcia gravel&quot;" loading="lazy">
                </figure>
            </div>
        </section>

        <section class="page-band">
            <div class="inner grid-2">
                <div>
                    <span class="kicker">Dati dell'associazione</span>
                    <h2>Organizzatore.</h2>
                </div>
                <div>
                    <p><strong>{{ config('event.organizer_legal_name') }}</strong><br>{{ config('event.organizer_address') }}<br>P.IVA e C.F. {{ config('event.organizer_vat') }}</p>
                    <p><a class="hyperlink" href="mailto:{{ config('event.email') }}">{{ config('event.email') }}</a> · <a class="hyperlink" href="tel:{{ str_replace(' ', '', config('event.phone')) }}">{{ config('event.phone') }}</a></p>
                </div>
            </div>
        </section>
    </main>
@endsection
