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

    'pokeapi' => [
        'base_url' => env('POKEAPI_BASE_URL', 'https://pokeapi.co/api/v2'),
        // Seconds per attempt. If every attempt times out: about 16.4 s at limit ≤ 25 and 24.6 s at
        // limit 50, under the frontend's 30 s. Raising these or 'attempts' quickly goes past it.
        'connect_timeout' => 2,
        'timeout' => 4,
        // Total attempts per request, so 2 = one retry.
        'attempts' => 2,
        'retry_delay_ms' => 200,
        // Detail requests in flight at once; 25 sends a default page (24) in one wave.
        'concurrency' => 25,
        // PokeAPI's own Cache-Control is max-age=86400.
        'cache_ttl' => 86400,
    ],

];
