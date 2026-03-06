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

    'paths' => ['api/track/*'],

    'allowed_methods' => ['GET', 'POST'],

    'allowed_origins' => array_filter(explode(',', env('TRACKING_ALLOWED_DOMAINS', ''))) ?: ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Api-Key'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
