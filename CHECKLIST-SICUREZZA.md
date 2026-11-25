# Checklist sicurezza

Promemoria nato dall'audit di sicurezza del 25/11/2026.
Già risolti (commit `e57d78f`): ritorno PayPal legato all'ordine e all'importo, massimo 5 tentativi di login al minuto, posti tenuti 15 minuti e liberati subito quando si annulla su PayPal.

## Prima di mettere in produzione

- [ ] Fare un pagamento di prova nel **sandbox PayPal**. Il controllo dell'importo legge `purchase_units[0].payments.captures[0].amount` ed è stato provato solo con un client finto: se il formato reale fosse diverso, i pagamenti regolari verrebbero rifiutati.
- [ ] Nel `.env` di produzione: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL` non `debug`, `SESSION_SECURE_COOKIE=true`, sito solo in HTTPS.

## Cloudflare (proxy, piano gratuito)

A cosa serve: rate limiting su `/checkout` e protezione dai bot (ferma lo script che blocca i posti prima che arrivi a Laravel), protezione DDoS il giorno in cui aprono le iscrizioni, IP del server nascosto, cache dei file statici, Turnstile pronto se servisse.

- [ ] **`trustProxies` in `bootstrap/app.php`**, fidandosi **solo degli IP di Cloudflare** (https://www.cloudflare.com/ips/), mai di `'*'`. È la prima cosa da fare: senza, Laravel vede l'IP di Cloudflare per tutti, il limite sul login blocca tutti insieme e i log perdono gli IP veri. Va pubblicata **prima** di cambiare i DNS.
- [ ] **Il server risponde solo a Cloudflare**: su nginx accettare solo gli IP di Cloudflare (`allow`/`deny`), oppure usare un firewall. Altrimenti chi scopre l'IP del server salta tutte le protezioni.
- [ ] **Escludere `/webhook/stripe`** da challenge, Bot Fight Mode e regole WAF, altrimenti le conferme di pagamento di Stripe vengono bloccate e gli ordini restano in sospeso.
- [ ] **Regola di rate limiting** (una inclusa nel piano gratuito) su `POST /checkout`.
- [ ] **Cambio DNS**: ricopiare esattamente i record della posta (MX, SPF, DKIM, DMARC), sia per la casella del dominio sia per Brevo. Dopo il cambio, verificare che le email di conferma arrivino.
- [ ] **Privacy policy**: aggiungere Cloudflare tra i fornitori che trattano dati per nostro conto. Il proxy di base non installa cookie di tracciamento, quindi il banner dei cookie non cambia.
- [ ] Upload: nessuna modifica necessaria (limite gratuito 100 MB, il sito arriva al massimo a 64 MB).
- [ ] Turnstile sul modulo d'iscrizione: **solo se si vedono abusi reali**. Aggiunge un passaggio per gli utenti e va citato nella privacy policy.

## Altri punti dell'audit ancora aperti

- [x] **Dipendenze con vulnerabilità note**: risolto il 25/11/2026 con `composer update` (`composer audit` pulito). Ripetere `composer audit` ogni tanto e prima di ogni rilascio.
- [x] **Iniezione di formule nell'export CSV** (`AdminController::exportCsv`): risolto il 25/11/2026, i valori che iniziano con `=`, `+`, `-`, `@`, tab o a capo hanno un `'` davanti.
- [x] **Link dell'ordine condiviso**: rischio accettato il 25/11/2026. Chi ha `/checkout/success/{group_code}` può cambiare percorso o sostituire il certificato di tutti i partecipanti dell'ordine, ma il link arriva solo a chi è iscritto nello stesso ordine (amici, squadra). Se servisse, la soluzione è una pagina personale per biglietto (`/biglietto/{codice}`) linkata nelle email.
- [x] **Download del PDF del biglietto** (`/ticket/{code}/download`): risolto il 25/11/2026, massimo 30 download al minuto per IP.
- [x] **Log dell'app**: risolto il 25/11/2026, i log di Laravel scrivono l'id di ordine e biglietto invece di `unique_ticket_code` e `group_code`.
- [ ] **Log di nginx**: gli access log contengono gli URL con i codici (`/checkout/success/WFU_…`, `/ticket/TKT_…/download`). Tenerli per poco tempo (logrotate) e non condividerli.
- [ ] **Header di sicurezza**: HSTS, `X-Frame-Options` e CSP (anche tramite Cloudflare o nginx).
- [ ] **Certificati sostituiti**: cancellare il file vecchio quando se ne carica uno nuovo. Sono dati sanitari conservati senza motivo (GDPR).
