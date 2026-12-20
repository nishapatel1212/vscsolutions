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

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
    | Laravel's CORS middleware only supports one origin list per app, not
    | per-route — so this can't be scoped to api/chat/* alone without a
    | custom middleware. CHAT_ALLOWED_ORIGINS (comma-separated) locks the
    | embeddable widget down to known marketing-site domains once set;
    | leaving it unset keeps the previous wildcard behaviour so existing
    | integrations (e.g. POST /api/leads from any site) keep working.
    */
    'allowed_origins' => env('CHAT_ALLOWED_ORIGINS')
        ? array_map('trim', explode(',', env('CHAT_ALLOWED_ORIGINS')))
        : ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
