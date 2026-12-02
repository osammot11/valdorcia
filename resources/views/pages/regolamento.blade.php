@extends('layouts.app')

{{--
    Regolamento 2027 dell'organizzazione (materiali-cliente/Regolamento Val d'Orcia Gravel 2027.docx, aggiornato al 1/12/2026).
    Testo ufficiale riportato fedelmente, con i soli refusi corretti; km, dislivelli, orari, posti, quote, contatti e titolare
    vengono da config/event.php e dagli scaglioni dell'admin, così restano allineati al resto del sito.
--}}

@php
    $routes = config('event.routes');
    $euro = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
    $num = fn ($v) => number_format((int) $v, 0, ',', '.');
    $onsiteRoutes = 'Goloso, Saporito e Frugale';
@endphp

@section('content')
    <main>
        <section class="page-head">
            <div class="inner">
                <span class="kicker">Regolamento {{ config('event.edition_year') }}</span>
                <h1>Le regole della strada.</h1>
                <p class="lead">{{ config('event.name') }} è una manifestazione cicloturistica internazionale che si svolge in Val d'Orcia, in provincia di Siena, a {{ config('event.location') }} e Radicofani il {{ config('event.date_label') }}.</p>
            </div>
        </section>

        <section>
            <div class="inner rules">
                <article class="rule">
                    <span class="rule__num">00</span>
                    <div>
                        <h2>Percorsi</h2>
                        <p>Sono previsti {{ count($routes) }} percorsi:</p>
                        <ul>
                            <li><strong>Frugale</strong>: circa {{ $routes['frugale']['km'] }} km e {{ $num($routes['frugale']['elevation']) }} m di dislivello, {{ \Illuminate\Support\Str::lower(config('event.sunday_label')) }}.</li>
                            <li><strong>Saporito</strong>: circa {{ $routes['saporito']['km'] }} km e {{ $num($routes['saporito']['elevation']) }} m di dislivello, {{ \Illuminate\Support\Str::lower(config('event.sunday_label')) }}.</li>
                            <li><strong>Goloso</strong>: circa {{ $routes['goloso']['km'] }} km e {{ $num($routes['goloso']['elevation']) }} m di dislivello, {{ \Illuminate\Support\Str::lower(config('event.sunday_label')) }}.</li>
                            <li><strong>{{ $routes['luculliano']['name'] }}</strong>: {{ $routes['luculliano']['km'] }} km e {{ $num($routes['luculliano']['elevation']) }} m di dislivello, suddiviso in due giorni: circa 100 km il 16 ottobre e 115 km il 17 ottobre.</li>
                        </ul>
                        <p>I percorsi sono aperti a qualsiasi tipo di bicicletta: strada, gravel, mtb, e-bike.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">01</span>
                    <div>
                        <h2>Requisiti di partecipazione</h2>
                        <h3>A) Tessera sportiva per il ciclismo</h3>
                        <p>{{ config('event.name') }} è aperta a tutti i tesserati F.C.I. o di enti convenzionati con F.C.I. (ACSI, US ACLI, CSI, CSAIN, AICS, LIBERTAS, CSEN e UISP); i tesserati OPES e ASI dovranno attivare la Bike Card. Le categorie di tesseramento sono: cicloamatore (agonista) e cicloturista (non agonista).</p>
                        <p>I ciclisti italiani e stranieri non in possesso di tessera sportiva per il ciclismo possono iscriversi effettuando il pagamento di {{ $euro(config('event.day_card_price')) }} con l'attivazione automatica della tessera assicurativa Race One "C.S.I.", che comprende la polizza assicurativa giornaliera.</p>

                        <h3>B) Certificato di idoneità alla pratica sportiva</h3>
                        <p>Per tutti i partecipanti, anche per i possessori di tessera sportiva per il ciclismo, è obbligatorio presentare all'organizzazione un certificato medico in corso di validità. Il certificato richiesto dipende dal tipo di percorso scelto e dalla tipologia di tesseramento, come definito dalle Norme Attuative F.C.I.</p>
                        <p>La partecipazione ai percorsi <strong>Luculliano, Goloso e Saporito</strong> è subordinata al regolare possesso del seguente requisito:</p>
                        <ul>
                            <li>per gli atleti tesserati alla F.C.I. e a Enti di promozione sportiva: certificato di idoneità alla pratica agonistica per il ciclismo (non sono validi certificati per altre tipologie di sport quali triathlon, duathlon, atletica leggera, ecc.);</li>
                            <li>per i soggetti di residenza italiana ma non tesserati alla F.C.I. e a Enti di promozione sportiva: certificato di idoneità alla pratica di attività sportiva di particolare ed elevato impegno cardiovascolare (come da ex D.M. del 24.04.2013);</li>
                            <li>per i soggetti di residenza straniera: certificato di idoneità alla partecipazione a gare ciclistiche agonistiche, rilasciato anche da un medico del proprio paese di residenza.</li>
                        </ul>
                        <p>La partecipazione al percorso <strong>Frugale</strong> è subordinata al regolare possesso del seguente requisito:</p>
                        <ul>
                            <li>per gli atleti tesserati alla F.C.I. e a Enti di promozione sportiva: certificato di idoneità alla pratica sportiva non agonistica (come da ex D.M. del 24.04.2013);</li>
                            <li>per i soggetti di residenza italiana ma non tesserati alla F.C.I. e a Enti di promozione sportiva: certificato di idoneità alla pratica non agonistica (come da ex D.M. del 24.04.2013);</li>
                            <li>per i soggetti di residenza straniera: certificato di idoneità alla pratica sportiva non agonistica, rilasciato anche da un medico del proprio paese di residenza.</li>
                        </ul>
                        <p>Ogni partecipante dovrà dichiarare, ai sensi del D.P.R. n. 445 del 28 dicembre 2000, che i documenti da lui caricati sul sistema sono veritieri e corrispondono agli originali in suo possesso.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">02</span>
                    <div>
                        <h2>Iscrizioni</h2>
                        <p>Le iscrizioni vanno perfezionate utilizzando la <a class="hyperlink" href="/iscrizione">sezione dedicata</a> di questo sito. Limitazione a {{ $num(config('event.capacity')) }} iscrizioni, di cui solo {{ $routes['goloso']['limit'] }} nel percorso Goloso e {{ $routes['luculliano']['limit'] }} nel percorso Luculliano.</p>
                        <p>Le iscrizioni online si chiuderanno il giorno {{ config('event.online_closes_label') }} alle ore 23:59, con i seguenti prezzi e date:</p>
                        @if ($tiers->isNotEmpty())
                            <ul>
                                @foreach ($tiers as $tier)
                                    <li>dal {{ $tier->starts_on->translatedFormat('j F Y') }} al {{ $tier->ends_on->translatedFormat('j F Y') }}: <strong>{{ $euro($tier->priceFor('goloso')) }}</strong> per i percorsi Frugale, Saporito e Goloso ({{ $euro($tier->priceFor('luculliano')) }} per il {{ $routes['luculliano']['name'] }});</li>
                                @endforeach
                                <li>{{ \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::lower(config('event.saturday_label'))) }} sarà possibile iscriversi in loco al costo di {{ $euro(config('event.onsite_price')) }} (solo per i percorsi {{ $onsiteRoutes }}).</li>
                            </ul>
                        @endif
                        <p>La quota di iscrizione, indipendentemente dal prezzo stabilito, comprende:</p>
                        <ul>
                            <li>pacco gara con omaggi e oggetti ricordo della manifestazione;</li>
                            <li>numero di gara da attaccare alla bicicletta;</li>
                            <li>road map con il dettaglio dei percorsi e dei ristori;</li>
                            <li>assistenza meccanica lungo il percorso;</li>
                            <li>assistenza sanitaria con ambulanze lungo il percorso;</li>
                            <li>ristori in numero diverso in funzione della lunghezza dei percorsi;</li>
                            <li>rinfresco alla conclusione della manifestazione;</li>
                            <li>ricordo della manifestazione consegnato all'arrivo;</li>
                            <li>docce all'arrivo;</li>
                            <li>lavaggio bici all'arrivo.</li>
                        </ul>
                        <p>Per il {{ $routes['luculliano']['name'] }} la quota comprende anche {{ $routes['luculliano']['includes'] }}.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">03</span>
                    <div>
                        <h2>Segreteria organizzativa</h2>
                        <p>La segreteria organizzativa è prevista a {{ config('event.location') }}:</p>
                        <ul>
                            <li>{{ config('event.saturday_label') }}: orari da definire;</li>
                            <li>{{ config('event.sunday_label') }}: orari da definire.</li>
                        </ul>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">04</span>
                    <div>
                        <h2>Partenza</h2>
                        <p>Sono previste le seguenti partenze:</p>
                        <ul>
                            <li><strong>Luculliano</strong>: ore {{ $routes['luculliano']['start'] }} il 16 ottobre da {{ config('event.location') }} e ore 7:00 il 17 ottobre da Radicofani;</li>
                            <li><strong>Goloso</strong>: ore {{ $routes['goloso']['start'] }};</li>
                            <li><strong>Saporito</strong>: ore {{ $routes['saporito']['start'] }};</li>
                            <li><strong>Frugale</strong>: ore {{ $routes['frugale']['start'] }}.</li>
                        </ul>
                        <p>I suddetti orari sono in via di definizione e possono subire variazioni.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">05</span>
                    <div>
                        <h2>Servizi di tracciamento live di ENDU</h2>
                        <p>ENDU fornisce il servizio ufficiale di tracciamento live della manifestazione attraverso l'applicazione mobile Whip Live. Ogni partecipante è tenuto obbligatoriamente a utilizzare questo sistema di tracking fornito da ENDU per garantire il monitoraggio continuo della propria posizione durante l'evento.</p>
                        <p>È responsabilità del partecipante verificare costantemente che l'applicazione di tracciamento ENDU (tramite Whip Live) sia attiva e funzionante per l'intera durata della manifestazione. Nel caso in cui un partecipante disattivi deliberatamente il sistema di tracciamento ENDU, l'organizzazione si riserva il diritto di annullare la sua partecipazione all'evento.</p>
                        <p>Il servizio di tracciamento ENDU è un elemento fondamentale per la sicurezza e la regolarità della manifestazione. L'utilizzo dell'app Whip Live come strumento tecnico consente a ENDU di garantire un monitoraggio affidabile e in tempo reale di tutti i partecipanti.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">06</span>
                    <div>
                        <h2>Disdetta e annullamento della partecipazione</h2>
                        <p>La quota di iscrizione non è rimborsabile e non è cedibile ad altro atleta. Il trasferimento dell'iscrizione all'edizione {{ config('event.edition_year') + 1 }} è possibile comunicando la propria indisponibilità tramite presentazione di certificato medico attestante un infortunio. Altre motivazioni (a titolo esemplificativo: altre gare, impegni personali, impegni di vario genere, influenza) non saranno prese in considerazione.</p>
                        <p>Il termine ultimo per richiedere il posticipo dell'iscrizione è fissato improrogabilmente al 1 ottobre {{ config('event.edition_year') }}.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">07</span>
                    <div>
                        <h2>Equipaggiamento obbligatorio</h2>
                        <p>Tutti i partecipanti, al momento dell'ingresso nelle griglie di partenza, dovranno obbligatoriamente avere con sé il seguente equipaggiamento:</p>
                        <ul>
                            <li>un set di attrezzi per lo smontaggio del copertone o tubolare;</li>
                            <li>una camera d'aria (o tubolare) di scorta;</li>
                            <li>una pompa (o bomboletta di aria compressa) per il gonfiaggio delle ruote;</li>
                            <li>una borraccia;</li>
                            <li>faro anteriore e posteriore, soltanto per i partecipanti del percorso {{ $routes['luculliano']['name'] }}.</li>
                        </ul>
                        <p>Inoltre tutti i partecipanti, durante tutta la durata della manifestazione, dovranno obbligatoriamente indossare il casco rigido omologato e tenere a vista il numero dorsale sulla maglia.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">08</span>
                    <div>
                        <h2>Veicoli al seguito</h2>
                        <p>L'assistenza da parte di mezzi privati al seguito di uno o più atleti sul percorso è severamente vietata.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">09</span>
                    <div>
                        <h2>Codice della strada</h2>
                        <p>Tutti i partecipanti sono tenuti al rispetto del Codice della Strada. {{ config('event.name') }} è una manifestazione non competitiva denominata "cicloturistica", con la finalità di favorire la socialità e di promuovere il territorio. Sul percorso si alternano tratti di strade bianche e tratti di strade asfaltate a basso traffico veicolare, che si percorrono a velocità controllata.</p>
                        <p>È inoltre consigliato avere un kit per le riparazioni dei guasti e per le forature, come riportato all'art. 7.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">10</span>
                    <div>
                        <h2>Reclami</h2>
                        <p>Eventuali reclami dovranno essere indirizzati alla Giuria nei termini di regolamento e accompagnati dal pagamento della tassa prevista. Non sono ammesse denunce o reclami collettivi, sottoscritti da più di una persona.</p>
                        <p>Eventuali reclami dovranno pervenire all'organizzazione esclusivamente tramite l'email <a class="hyperlink" href="mailto:{{ config('event.claims_email') }}">{{ config('event.claims_email') }}</a> entro i 10 giorni successivi all'evento.</p>
                        <p>Per informazioni: {{ config('event.phone_contact') }}, <a class="hyperlink" href="tel:{{ str_replace(' ', '', config('event.phone')) }}">{{ config('event.phone') }}</a>.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">11</span>
                    <div>
                        <h2>Variazioni</h2>
                        <p>Il Comitato Organizzatore si riserva la facoltà di apportare variazioni al presente regolamento, dandone opportuna evidenza su questo sito, che è considerato l'organo di comunicazione ufficiale della manifestazione: tutte le comunicazioni ufficiali verranno effettuate tramite il sito.</p>
                        <p>La Società Organizzatrice declina ogni responsabilità per eventuali incidenti o danni occorsi prima, durante e dopo lo svolgimento della manifestazione e si riserva la facoltà di accettare le iscrizioni a suo insindacabile giudizio.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">12</span>
                    <div>
                        <h2>Annullamento o spostamento della data</h2>
                        <p>Se, per cause di forza maggiore, la manifestazione non dovesse svolgersi, l'importo versato al momento dell'iscrizione non sarà rimborsato, ma la sola quota di partecipazione sarà considerata valida in caso di richiesta di iscrizione all'edizione successiva. L'organizzazione avrà inoltre diritto a un contributo di segreteria di 10,00 € per lo spostamento dell'iscrizione all'anno successivo. La richiesta di iscrizione all'anno successivo e il versamento del contributo di segreteria dovranno avvenire entro la data indicata dall'organizzazione dopo l'annullamento dell'evento.</p>
                        <p>Inoltre, per cause di forza maggiore o altri gravi motivi che dovessero mettere a rischio la preparazione dell'evento o la partecipazione allo stesso da parte di un numero di persone non inferiore alla metà degli iscritti, l'organizzazione si riserva il diritto di spostare il luogo e/o la data dell'evento entro lo stesso anno di calendario. In questo caso la quota versata per l'iscrizione sarà valida per l'evento alla data riprogrammata, senza aggravio di costi per gli iscritti. Non è possibile in questo caso lo spostamento dell'iscrizione all'edizione dell'anno successivo.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">13</span>
                    <div>
                        <h2>Diritti e doveri dei partecipanti</h2>
                        <p>I partecipanti sono tenuti a fissare in modo visibile sulla schiena il numero dorsale fornito dall'organizzazione. Tali numeri non potranno essere modificati né in alcun modo alterati.</p>
                        <p>È obbligatorio usare il casco rigido omologato per il ciclismo e tenerlo allacciato per tutta la durata della manifestazione. I ciclisti sono tenuti a rispettare il Codice della Strada.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">14</span>
                    <div>
                        <h2>Altre norme</h2>
                        <p>Per quanto non contemplato dal presente regolamento, la manifestazione applicherà le norme attuative F.C.I. in corso di validità.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">15</span>
                    <div>
                        <h2>Approvazione, consenso, autorizzazione</h2>
                        <p>Chiedendo di partecipare a {{ config('event.name') }} in uno qualsiasi dei modi previsti dal presente regolamento, ogni partecipante, dal momento dell'iscrizione:</p>
                        <ul>
                            <li>dichiara di avere letto e approvato il presente regolamento e di accettarne ogni sua parte;</li>
                            <li>si costituisce garante del proprio comportamento durante e dopo la manifestazione;</li>
                            <li>dichiara di essere in buone condizioni fisiche e di aver consegnato all'organizzazione un certificato medico valido dopo essersi sottoposto a visita medico-attitudinale per la pratica ciclistica agonistica o cicloturistica (come da art. 1), fornendo all'organizzazione la più ampia manleva per ogni danno che dovesse subire in conseguenza della sua partecipazione alla manifestazione;</li>
                            <li>esprime il consenso all'utilizzo dei suoi dati, anche a fini commerciali, secondo quanto previsto dal D.Lgs. 196/2003 e dal Regolamento UE 2016/679 (GDPR);</li>
                            <li>concede all'organizzazione il più ampio consenso all'uso, nei modi consentiti dalla legge, anche a fini di lucro, di ogni sua immagine video o fotografica fatta nei giorni della manifestazione, fornendo all'organizzazione facoltà di cessione a terzi di tali immagini. La suddetta autorizzazione all'utilizzo della propria immagine deve intendersi prestata a tempo indeterminato e senza limiti territoriali in tutto il mondo, per l'impiego in pubblicazioni e filmati vari, ivi inclusi, a mero titolo esemplificativo e non limitativo, materiali promozionali e/o pubblicitari realizzati su tutti i supporti. L'organizzazione potrà inoltre cedere a terzi e ai propri partner istituzionali e commerciali i diritti di utilizzazione previsti nel presente accordo.</li>
                        </ul>
                        <p>L'organizzazione declina ogni responsabilità, per sé e per i suoi collaboratori, per incidenti o danni a persone o cose che dovessero verificarsi prima, durante e dopo la manifestazione o per effetto della stessa.</p>
                        <p>Inoltre, con l'invio del modulo di iscrizione online, il partecipante autocertifica l'inesistenza di sanzioni sportive, civili e/o penali, anche se scontate, per fatti relativi al doping e dichiara di non aver assunto, e di non assumere, sostanze inserite nella <a class="hyperlink" href="https://www.wada-ama.org/en/prohibited-list" target="_blank" rel="noopener">lista antidoping della World Anti-Doping Agency (WADA)</a>. La mendace autocertificazione sarà perseguita a norma di legge.</p>
                    </div>
                </article>

                <article class="rule">
                    <span class="rule__num">16</span>
                    <div>
                        <h2>Organizzazione e trattamento dei dati personali</h2>
                        <p>Il soggetto organizzatore di {{ config('event.name') }}, qui indicato come "Organizzazione", è:</p>
                        <p><strong>{{ config('event.organizer_legal_name') }}</strong> ({{ config('event.organizer') }})<br>{{ config('event.organizer_address') }}<br>P.IVA IT{{ config('event.organizer_vat') }} · C.F. {{ config('event.organizer_vat') }}</p>
                        <p>L'Organizzazione è autorizzata da tutti i partecipanti al trattamento e alla registrazione dei dati personali, che saranno trattati e registrati secondo quanto previsto dal D.Lgs. 196/2003 e dal Regolamento UE 2016/679 (GDPR). Maggiori dettagli nella <a class="hyperlink" href="/privacy-policy">Privacy Policy</a>.</p>
                        <p class="small-print">Ultimo aggiornamento: 1 dicembre 2026.</p>
                    </div>
                </article>
            </div>
        </section>
    </main>
@endsection
