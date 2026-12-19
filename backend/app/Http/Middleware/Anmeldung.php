<?php

namespace App\Http\Middleware;

use App\Auth\Benutzer;
use App\Auth\KeycloakToken;
use Closure;
use Illuminate\Http\Request;
use UnexpectedValueException;

/** Jede API-Anfrage braucht ein gültiges Keycloak-Token (Authorization: Bearer ...). */
class Anmeldung
{
    public function __construct(private KeycloakToken $tokens) {}

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['message' => 'Bitte anmelden.'], 401);
        }
        try {
            $benutzer = $this->tokens->pruefe($token);
        } catch (UnexpectedValueException) {
            return response()->json(['message' => 'Anmeldung abgelaufen oder ungültig. Bitte neu anmelden.'], 401);
        }
        $request->attributes->set(Benutzer::class, $benutzer);
        app()->instance(Benutzer::class, $benutzer);

        return $next($request);
    }
}
