<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CheckoutController;
use App\Services\Registration;
use App\Http\Controllers\PageController;

// Rotta per inviare i dati del modulo (POST)
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

// Pagamento carta interno con Stripe Elements
Route::get('/checkout/{order_code}/payment', [CheckoutController::class, 'payment'])->name('checkout.payment');

// Rotta per il ritorno DOPO il pagamento confermato (GET)
Route::get('/checkout/success/{order_code}', [CheckoutController::class, 'success'])->name('checkout.success');

// Rotta per il ritorno in caso di ANNULLAMENTO (GET)
Route::get('/checkout/cancel/{order}', [CheckoutController::class, 'cancel'])->name('checkout.cancel');

// Cambio di percorso da parte dell'iscritto (link dalla pagina di conferma)
Route::get('/ordine/{order}/biglietto/{ticket}/percorso', [\App\Http\Controllers\RouteChangeController::class, 'show'])->name('route-change.show');
Route::post('/ordine/{order}/biglietto/{ticket}/percorso', [\App\Http\Controllers\RouteChangeController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('route-change.update');

// Pagamento della differenza per un percorso con la quota più alta
Route::get('/cambio-percorso/{code}/pagamento', [\App\Http\Controllers\RouteChangePaymentController::class, 'pay'])->name('route-change.pay');
Route::get('/cambio-percorso/{code}/conferma', [\App\Http\Controllers\RouteChangePaymentController::class, 'confirm'])->name('route-change.confirm');
Route::get('/cambio-percorso/{code}/annulla', [\App\Http\Controllers\RouteChangePaymentController::class, 'cancel'])->name('route-change.cancel');

// Portale del certificato medico: si carica anche dopo l'iscrizione (link da conferma ed email)
Route::get('/ordine/{order}/biglietto/{ticket}/certificato', [\App\Http\Controllers\CertificateController::class, 'show'])->name('certificate.show');
Route::post('/ordine/{order}/biglietto/{ticket}/certificato', [\App\Http\Controllers\CertificateController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('certificate.update');

// Rotta per il download on-demand del singolo biglietto PDF (GET)
Route::get('/ticket/{unique_code}/download', [CheckoutController::class, 'downloadTicket'])
    ->middleware('throttle:30,1') // basta per un gruppo di 20, frena chi prova codici a caso
    ->name('ticket.download');

Route::get('/iscrizione', function (\Illuminate\Http\Request $request) {
    // Percorso scelto dai pulsanti di home e Percorsi (?percorso=goloso), se valido
    $selectedRoute = array_key_exists((string) $request->query('percorso'), config('event.routes'))
        ? (string) $request->query('percorso')
        : null;

    // Scaglione di prezzo valido oggi e posti rimasti (vedi App\Services\Registration)
    return view('welcome', [
        'selectedRoute' => $selectedRoute,
        'publicTier' => Registration::publicTier(),
        'reservedTier' => Registration::reservedTier(),
        'nextTier' => Registration::nextPublicTier(),
        'remaining' => Registration::remainingByRoute(),
        'tiers' => \App\Models\PriceTier::whereNull('access_code')->orderBy('starts_on')->get(),
    ]);
})->name('iscrizione');

// Verifica del codice ex iscritti prima dell'invio, per non far perdere i dati del modulo
Route::post('/iscrizione/codice', function (\Illuminate\Http\Request $request) {
    $reserved = Registration::reservedTier();
    $valid = $reserved && strcasecmp(trim((string) $request->input('code')), $reserved->access_code) === 0;

    return response()->json(['valid' => $valid, 'required' => $reserved && ! Registration::publicTier()]);
})->middleware('throttle:10,1')->name('iscrizione.codice');

// Promemoria da salvare nel calendario per il giorno in cui riaprono le iscrizioni
Route::get('/iscrizione/apertura.ics', function () {
    // Solo a iscrizioni chiuse: con uno scaglione aperto il prossimo è un cambio di prezzo, non un'apertura
    $tier = Registration::isOpen() ? null : Registration::nextPublicTier();
    abort_unless($tier, 404);

    $name = config('event.name') . ' ' . config('event.edition_year');
    $escape = fn (string $text) => addcslashes($text, ',;\\');
    $lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//' . config('event.name') . '//Iscrizioni//IT',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH',
        'BEGIN:VEVENT',
        'UID:apertura-iscrizioni-' . $tier->starts_on->format('Ymd') . '@' . parse_url(url('/'), PHP_URL_HOST),
        'DTSTAMP:' . now('UTC')->format('Ymd\THis\Z'),
        'DTSTART;VALUE=DATE:' . $tier->starts_on->format('Ymd'),
        'DTEND;VALUE=DATE:' . $tier->starts_on->copy()->addDay()->format('Ymd'),
        'SUMMARY:' . $escape('Aprono le iscrizioni: ' . $name),
        'DESCRIPTION:' . $escape('Iscrizioni online a ' . route('iscrizione')),
        'URL:' . route('iscrizione'),
        'BEGIN:VALARM',
        'ACTION:DISPLAY',
        'DESCRIPTION:' . $escape('Aprono le iscrizioni: ' . $name),
        'TRIGGER:PT9H',
        'END:VALARM',
        'END:VEVENT',
        'END:VCALENDAR',
    ];

    return response(implode("\r\n", $lines) . "\r\n", 200, [
        'Content-Type' => 'text/calendar; charset=utf-8',
        'Content-Disposition' => 'attachment; filename="apertura-iscrizioni.ics"',
    ]);
})->name('iscrizione.ics');

Route::redirect('/ticketing', '/iscrizione', 301);
Route::redirect('/ticketing/index.php', '/iscrizione', 301);


use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;

// Rotte Pubbliche per il Login
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1') // al massimo 5 tentativi al minuto per IP
    ->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

use App\Http\Controllers\WebhookController;

Route::post('/webhook/stripe', [WebhookController::class, 'handleStripe'])->name('webhook.stripe');

// 🔒 GRUPPO ROTTE PROTETTE (Lucchetto)
Route::middleware('auth')->group(function () {
    
    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/admin/price', [AdminController::class, 'updatePrice'])->name('admin.update_price');
    
    Route::get('/admin/pending', [AdminController::class, 'pending'])->name('admin.pending');
    Route::post('/admin/upload-csv', [AdminController::class, 'uploadCsv'])->name('admin.upload_csv');
    Route::post('/admin/ticket/{id}/approve', [AdminController::class, 'approveTicket'])->name('admin.approve_ticket');
    Route::delete('/admin/ticket/{id}/delete', [AdminController::class, 'deleteTicket'])->name('admin.delete_ticket');
    
    Route::get('/admin/ticket/create', [AdminController::class, 'createTicket'])->name('admin.create_ticket_form');
    Route::post('/admin/ticket/store', [AdminController::class, 'storeTicket'])->name('admin.store_ticket');
    
    // Esportazione CSV
    Route::get('/admin/export-csv', [AdminController::class, 'exportCsv'])->name('admin.export_csv');
    
    // Azioni sui singoli biglietti
    Route::get('/admin/ticket/{id}/edit', [AdminController::class, 'editTicket'])->name('admin.edit_ticket');
    Route::post('/admin/ticket/{id}/update', [AdminController::class, 'updateTicketData'])->name('admin.update_ticket');
    Route::get('/admin/ticket/{id}/pdf', [AdminController::class, 'downloadPdf'])->name('admin.download_pdf');
    Route::get('/admin/ticket/{id}/certificato', [AdminController::class, 'downloadCertificate'])->name('admin.download_certificate');

    // Blog: comunicati stampa
    Route::get('/admin/blog', [\App\Http\Controllers\AdminBlogController::class, 'index'])->name('admin.blog.index');
    Route::get('/admin/blog/nuovo', [\App\Http\Controllers\AdminBlogController::class, 'create'])->name('admin.blog.create');
    Route::post('/admin/blog', [\App\Http\Controllers\AdminBlogController::class, 'store'])->name('admin.blog.store');
    Route::get('/admin/blog/{post}/modifica', [\App\Http\Controllers\AdminBlogController::class, 'edit'])->name('admin.blog.edit');
    Route::put('/admin/blog/{post}', [\App\Http\Controllers\AdminBlogController::class, 'update'])->name('admin.blog.update');
    Route::delete('/admin/blog/{post}', [\App\Http\Controllers\AdminBlogController::class, 'destroy'])->name('admin.blog.destroy');
});

// Pagine che vivono dentro il programma
Route::redirect('/orario', '/programma', 301);
Route::redirect('/ricettivita', '/programma#dormire', 301);

// Indirizzi del vecchio sito WordPress, se questo sito prende il dominio
Route::redirect('/percorso', '/percorsi', 301);
Route::redirect('/programma-2', '/programma', 301);
Route::redirect('/iscrizione-2025', '/iscrizione', 301);
Route::redirect('/foto-2026', '/gallery', 301);
Route::redirect('/termini-e-condizioni', '/regolamento', 301);
Route::redirect('/sponsor', '/partnership', 301);

// Blog: comunicati stampa importati dal vecchio sito (php artisan blog:import-old)
Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('blog.show');
Route::get('/{legacySlug}', [\App\Http\Controllers\BlogController::class, 'legacy'])->where('legacySlug', 'comunicato-stampa-[a-z0-9-]+'); // stesso URI di /{slug}: serve un nome diverso

Route::get('/', [PageController::class, 'show'])->name('home');
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', 'programma|chi-siamo|faq|come-arrivare|contattaci|contatti|cookie-policy|gallery|merchandising|partnership|percorsi|privacy-policy|regolamento|styleguide|termini-condizioni|come-arrivare\.php|contattaci\.php|contatti\.php|cookie-policy\.php|gallery\.php|partnership\.php|percorsi\.php|privacy-policy\.php|regolamento\.php|styleguide\.php|termini-condizioni\.php');
