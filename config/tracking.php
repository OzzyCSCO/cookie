<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cookie Name
    |--------------------------------------------------------------------------
    |
    | The name of the first-party cookie set in the visitor's browser.
    |
    */

    'cookie_name' => env('TRACKING_COOKIE_NAME', '_ck_id'),

    /*
    |--------------------------------------------------------------------------
    | Cookie Max Age (Days)
    |--------------------------------------------------------------------------
    |
    | How long the cookie persists in the visitor's browser.
    |
    */

    'cookie_max_days' => env('TRACKING_COOKIE_MAX_DAYS', 365),

    /*
    |--------------------------------------------------------------------------
    | Allowed Domains
    |--------------------------------------------------------------------------
    |
    | Domains permitted to embed the tracking snippet and call the API.
    | Used for CORS and script-serving validation.
    | Example: ['.example.com', '.another-site.com']
    |
    */

    'allowed_domains' => array_filter(
        explode(',', env('TRACKING_ALLOWED_DOMAINS', ''))
    ),

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    |
    | When set, every request to the tracking endpoints must include this
    | value in the X-Api-Key header. Leave blank to disable the check.
    |
    */

    'api_key' => env('TRACKING_API_KEY'),

];
