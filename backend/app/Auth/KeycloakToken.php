<?php

namespace App\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use UnexpectedValueException;

/**
 * Prüft ein Zugangstoken von Keycloak: Signatur mit den öffentlichen Schlüsseln des Realms,
 * Aussteller, Empfänger (Audience) und Ablaufzeit.
 */
class KeycloakToken
{
    public function pruefe(string $token): Benutzer
    {
        try {
            $daten = JWT::decode($token, JWK::parseKeySet($this->schluessel(), 'RS256'));
        } catch (Throwable $fehler) {
            throw new UnexpectedValueException('Token ungültig', previous: $fehler);
        }

        if (($daten->iss ?? null) !== config('keycloak.issuer')) {
            throw new UnexpectedValueException('Falscher Aussteller');
        }
        $audience = (array) ($daten->aud ?? []);
        if (! in_array(config('keycloak.audience'), $audience, true)) {
            throw new UnexpectedValueException('Token ist nicht für diese API ausgestellt');
        }
        if (empty($daten->sub) || empty($daten->preferred_username)) {
            throw new UnexpectedValueException('Token ohne Benutzer');
        }

        return new Benutzer(
            sub: $daten->sub,
            benutzername: $daten->preferred_username,
            name: $daten->name ?? null,
            realmRollen: (array) ($daten->realm_access->roles ?? []),
        );
    }

    private function schluessel(): array
    {
        $url = rtrim(config('keycloak.issuer'), '/').'/protocol/openid-connect/certs';

        return Cache::remember('keycloak.jwks.'.md5($url), config('keycloak.jwks_cache_sekunden'),
            fn () => Http::timeout(5)->get($url)->throw()->json());
    }
}
