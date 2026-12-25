<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'google' => [
                'client_id' => env('GOOGLE_CLIENT_ID'),
                'client_secret' => env('GOOGLE_CLIENT_SECRET'),
                'redirect' => env('GOOGLE_REDIRECT_URI'),
],
    'agenda' => [
        'url' => env('AGENDA_API_URL', env('NOTAS_API_URL', rtrim((string) env('APP_URL'), '/') . '/api')),
        'token' => env('AGENDA_API_TOKEN'),
        'token_eventos_portal' => env('AGENDA_EVENTOS_PORTAL_TOKEN'),
        'origem_eventos_portal' => env('AGENDA_EVENTOS_PORTAL_ORIGEM'),
        'publicar_eventos' => env('AGENDA_PUBLICAR_EVENTOS', false),
        'fuso' => env('AGENDA_FUSO', 'Africa/Maputo'),
    ],
    'notas_api' => [
        'url' => env(
            'NOTAS_API_URL',
            rtrim((string) env('APP_URL'), '/') . '/api'
        ),
        'token' => env('NOTAS_API_TOKEN'),
    ],

];
