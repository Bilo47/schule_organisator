<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Java-Dienst, der die Stundenpläne berechnet (Ordner solver/).
    'solver' => [
        'url' => env('SOLVER_URL', 'http://localhost:8090'),
        // Gemeinsames Geheimnis mit dem Solver (dort SOLVER_TOKEN). Ohne Token lehnt der Solver ab.
        'token' => env('SOLVER_TOKEN'),
        // Notbremse für die Rechenzeit; der Solver hört vorher auf, wenn sich nichts mehr verbessert.
        'sekunden' => min(300, (int) env('SOLVER_SEKUNDEN', 120)),
    ],

];
