<?php

return [
    // Aussteller der Tokens, z. B. http://localhost:8180/realms/schulorganisator
    'issuer' => env('KEYCLOAK_ISSUER', 'http://localhost:8180/realms/schulorganisator'),

    // Die API nimmt nur Tokens an, die für sie ausgestellt sind (Keycloak-Client "backend").
    'audience' => env('KEYCLOAK_AUDIENCE', 'backend'),

    // Wie lange die öffentlichen Schlüssel von Keycloak zwischengespeichert werden (Sekunden).
    'jwks_cache_sekunden' => (int) env('KEYCLOAK_JWKS_CACHE', 3600),

    // Realm-Rolle für uns als Betreiber. Betreiber dürfen Schulen anlegen, sehen aber keine Schuldaten.
    'betreiber_rolle' => 'betreiber',
];
