<?php

namespace App\Http\Middleware;

use App\Auth\Benutzer;
use Closure;
use Illuminate\Http\Request;

/**
 * Schützt die Schüler-API /api/me/...: nur Personen mit Schülerzugang.
 * Welcher Schüler gemeint ist, kommt immer aus dem Token, nie aus der Anfrage (#107).
 */
class NurSchueler
{
    public function handle(Request $request, Closure $next)
    {
        /** @var Benutzer $benutzer */
        $benutzer = $request->attributes->get(Benutzer::class);
        $zugang = $benutzer?->schuelerZugang();
        if (! $zugang) {
            return response()->json(['message' => 'Diese Ansicht gibt es nur für Schülerinnen und Schüler.'], 403);
        }
        $request->attributes->set('schueler_id', $zugang->schueler_id);

        return $next($request);
    }
}
