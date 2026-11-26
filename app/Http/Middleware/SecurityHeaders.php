<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header di sicurezza su tutte le risposte di Laravel (i file statici li serve nginx).
 */
class SecurityHeaders
{
    /**
     * Fonti ammesse dal browser. 'unsafe-inline' serve perché le pagine hanno script e onclick
     * scritti nell'HTML: la CSP limita comunque da dove si caricano script, frame e connessioni.
     * Stripe: https://docs.stripe.com/security/guide#content-security-policy
     * form-action manca di proposito: dopo l'invio del modulo il server rimanda a PayPal.
     */
    private const CSP = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://js.stripe.com https://*.js.stripe.com",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data: https://*.stripe.com",
        "connect-src 'self' https://api.stripe.com",
        "frame-src https://js.stripe.com https://*.js.stripe.com https://hooks.stripe.com",
        "frame-ancestors 'self'",
        "object-src 'none'",
        "base-uri 'self'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', implode('; ', self::CSP));
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Solo su HTTPS: il browser ricorda per un anno di non usare più http su questo dominio
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
