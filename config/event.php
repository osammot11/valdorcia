<?php

/*
|--------------------------------------------------------------------------
| Dati dell'evento
|--------------------------------------------------------------------------
|
| Unico punto in cui cambiare nomi, date, luoghi, contatti e percorsi.
| Fonte: sito ufficiale valdorciagravel.it e mail di Federico Ricci del
| 3/11/2026 per l'edizione 2027 (nuova sede Montalcino; programma,
| percorsi e regolamento in via di definizione). I prezzi stanno nel
| database (Scaglioni nell'admin).
|
*/

return [
    'name' => "Val d'Orcia Gravel",
    'edition_year' => 2027,
    'edition_number' => 'VI',

    // Formula su due giorni: sabato ritiro pacchi e 1ª tappa del Luculliano, domenica tutti gli altri
    'date_label' => '16-17 ottobre 2027',
    'date_iso' => '2027-10-17',          // giorno delle partenze principali
    'start_date_iso' => '2027-10-16',
    'saturday_label' => 'Sabato 16 ottobre',
    'sunday_label' => 'Domenica 17 ottobre',
    'online_closes_label' => '14 ottobre 2027', // nel 2026: tre giorni prima della domenica
    'online_closes_iso' => '2027-10-14',        // ultimo giorno per iscriversi online e cambiare percorso

    // false finché l'organizzazione non conferma luogo di partenza, ritiro pacchi e orari 2027:
    // biglietto PDF, email di conferma e modulo rimandano al programma invece di indicarli.
    // Quando arrivano: aggiornare start_place, gli orari 'start' dei percorsi e mettere true.
    'logistics_confirmed' => false,

    'location' => 'Montalcino',
    'start_place' => 'Montalcino',       // "La VI edizione partirà da Montalcino": luogo preciso in via di definizione
    'region' => 'Siena, Toscana',

    // Pagina Merchandising: nascosta finché l'organizzazione non la riattiva (Federico, 2/12/2026).
    // Con false /merchandising rimanda alla home e il link sparisce dal footer.
    'merchandising_visible' => false,

    // Email di riferimento per contatti, organizzazione e richieste (Federico, 2/12/2026)
    'email' => 'info@valdorciagravel.it',
    'claims_email' => 'info@valdorciagravel.it',
    'phone' => '+39 347 053 5638',
    'phone_contact' => 'Mauro',

    // Dallo statuto approvato il 15/01/2026 (materiali-cliente): denominazione completa, forma breve e sede
    'organizer_legal_name' => 'Team Orso on Bike Associazione Sportiva Dilettantistica',
    'organizer' => 'Team Orso on Bike ASD',
    'organizer_address' => "Via Borgo di Mezzo 23, Castelnuovo dell'Abate, 53024 Montalcino (SI)",
    'organizer_vat' => '01365130523',

    'social' => [
        'Instagram' => 'https://instagram.com/valdorciagravel',
        'Facebook' => 'https://www.facebook.com/valdorciagravel/',
    ],

    // Posti disponibili
    'capacity' => 900,

    // Tessera giornaliera per chi non è tesserato a FCI o a un ente convenzionato
    'day_card_price' => 10.00,
    'memberships' => ['FCI', 'ACSI', 'US ACLI', 'CSI', 'CSAIN', 'AICS', 'LIBERTAS', 'CSEN', 'UISP', 'OPES (con Bike Card)', 'ASI (con Bike Card)'],

    // Iscrizione il sabato in loco (solo Frugale, Saporito, Goloso)
    'onsite_price' => 55.00,

    // La chiave è il valore salvato in database e validato dai controller.
    // Km, dislivelli e orari dal regolamento 2027 (aggiornato al 1/12/2026): "orari in via di
    // definizione, possono subire variazioni". Usati anche dalla pagina Regolamento.
    'routes' => [
        'frugale' => [
            'name' => 'Frugale',
            'km' => 38,
            'elevation' => 800,
            'level' => 'Per tutti',
            'certificate' => 'non agonistico',
            'start' => '9:30',
            'limit' => null,
            'gpx' => ['Traccia 2026' => 'https://valdorciagravel.it/wp-content/uploads/2026/10/Frugale_2026.gpx'],
            'text' => "Il percorso breve, adatto a tutti: in una mattinata tocca molti dei luoghi simbolo della Val d'Orcia, tra filari di cipressi e strade bianche, con un ristoro speciale lungo la strada.",
        ],
        'saporito' => [
            'name' => 'Saporito',
            'km' => 70,
            'elevation' => 1600,
            'level' => 'Equilibrato',
            'certificate' => 'agonistico',
            'start' => '8:30',
            'limit' => null,
            'gpx' => ['Traccia 2026' => 'https://valdorciagravel.it/wp-content/uploads/2026/10/saporito_2026.gpx'],
            'text' => "Il più equilibrato: impegnativo il giusto, attraversa i paesaggi più famosi della valle con due ristori dai sapori tipici.",
        ],
        'goloso' => [
            'name' => 'Goloso',
            'km' => 118,
            'elevation' => 2450,
            'level' => 'Allenati',
            'certificate' => 'agonistico',
            'start' => '7:30',
            'limit' => 300,
            'gpx' => ['Traccia 2026' => 'https://valdorciagravel.it/wp-content/uploads/2026/10/Goloso_2026.gpx'],
            'text' => "Una giornata intera in sella per chi è allenato: distanza e dislivello si fanno sentire, ripagati da passaggi come il castello di Contignano e quattro ristori, tra cui quello nel borgo di Castelnuovo dell'Abate.",
        ],
        'luculliano' => [
            'name' => 'Luculliano – Il Viaggio',
            'short_name' => 'Luculliano',
            'km' => 215,
            'elevation' => 4770,
            'level' => 'Due giorni',
            'certificate' => 'agonistico',
            'start' => '11:00',           // sabato da Montalcino; domenica si riparte da Radicofani alle 7:00
            'limit' => 150,
            'stages' => "Due giorni: sabato circa 100 km da Montalcino a Radicofani, domenica circa 115 km con ripartenza da Radicofani alle 7:00.",
            'includes' => 'cena del sabato e colazione della domenica al campo base di Radicofani e trasporto bagagli da Montalcino a Radicofani e ritorno',
            'gpx' => ['1ª tappa 2026' => 'https://valdorciagravel.it/wp-content/uploads/2026/10/Luculliano_tappa_1_20261.gpx', '2ª tappa 2026' => 'https://valdorciagravel.it/wp-content/uploads/2026/10/Luculliano_tappa_2_2026.gpx'],
            'text' => "Un viaggio in bikepacking su due giorni: il primo nel foliage del Monte Amiata, il secondo dentro la Val d'Orcia. Percorso non segnalato, con traccia GPX fornita a tutti; luci anteriori e posteriori obbligatorie.",
        ],
    ],
];
