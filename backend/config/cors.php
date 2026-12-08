<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*'],

    // The API is read-only.
    'allowed_methods' => ['GET'],

    // Only the Next.js app may read the API from a browser, whichever local host name it is opened on.
    // A browser's Origin never ends in a slash, so one typed into the list would match nothing.
    'allowed_origins' => array_map(
        fn (string $origin): string => rtrim(trim($origin), '/'),
        explode(',', env('FRONTEND_ORIGINS', 'http://localhost:3000,http://127.0.0.1:3000')),
    ),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
