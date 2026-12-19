<?php

namespace Tests;

use App\Models\Schule;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    private static ?array $schluessel = null;

    protected function setUp(): void
    {
        parent::setUp();
        // Keycloak wird simuliert: die Tests signieren ihre Tokens mit einem eigenen Schlüssel.
        Http::fake([config('keycloak.issuer').'/protocol/openid-connect/certs' => Http::response(['keys' => [self::jwk()]])]);
    }

    private static function schluessel(): array
    {
        if (self::$schluessel === null) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $privat);
            self::$schluessel = ['privat' => $privat, 'details' => openssl_pkey_get_details($key)['rsa']];
        }

        return self::$schluessel;
    }

    private static function b64(string $binaer): string
    {
        return rtrim(strtr(base64_encode($binaer), '+/', '-_'), '=');
    }

    private static function jwk(): array
    {
        $rsa = self::schluessel()['details'];

        return ['kty' => 'RSA', 'kid' => 'test', 'use' => 'sig', 'alg' => 'RS256', 'n' => self::b64($rsa['n']), 'e' => self::b64($rsa['e'])];
    }

    /** Token, wie Keycloak es ausstellen würde. Mit $aenderungen lassen sich ungültige Tokens bauen. */
    protected function token(string $benutzername, array $realmRollen = [], array $aenderungen = []): string
    {
        $daten = array_merge([
            'iss' => config('keycloak.issuer'),
            'aud' => ['backend', 'account'],
            'sub' => 'sub-'.$benutzername,
            'preferred_username' => $benutzername,
            'name' => ucfirst($benutzername),
            'realm_access' => ['roles' => $realmRollen],
            'iat' => time(),
            'exp' => time() + 300,
        ], $aenderungen);

        return JWT::encode($daten, self::schluessel()['privat'], 'RS256', 'test');
    }

    /** Alle folgenden Anfragen als diese Person. */
    protected function als(string $benutzername, array $realmRollen = []): static
    {
        return $this->withToken($this->token($benutzername, $realmRollen));
    }

    /** Gibt der Person eine Rolle an der Schule und meldet sie an. */
    protected function alsRolle(Schule $schule, string $rolle, ?int $lehrkraftId = null, ?string $benutzername = null): static
    {
        $benutzername ??= $rolle.'-'.$schule->id;
        $schule->zugaenge()->firstOrCreate(['benutzername' => $benutzername, 'rolle' => $rolle], ['lehrkraft_id' => $lehrkraftId]);

        return $this->als($benutzername);
    }
}
