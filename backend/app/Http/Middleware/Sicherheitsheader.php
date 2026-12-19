<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Übliche Sicherheits-Header für alle Antworten (#81). */
class Sicherheitsheader
{
    public function handle(Request $request, Closure $next)
    {
        $antwort = $next($request);
        $antwort->headers->set('X-Content-Type-Options', 'nosniff');
        $antwort->headers->set('X-Frame-Options', 'DENY');
        $antwort->headers->set('Referrer-Policy', 'no-referrer');
        $antwort->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        if ($request->isSecure()) {
            $antwort->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $antwort->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $antwort;
    }
}
