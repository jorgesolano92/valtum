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
    | Comma-separated list in CORS_ALLOWED_ORIGINS.
    | Defaults include brand URL + Oportunalia hosts for local/prod parity.
    */
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', env(
            'CORS_ALLOWED_ORIGINS',
            implode(',', [
                '*',
                'localhost',
                'http://localhost:4200',
                'https://www.oportunalia.com',
                'https://oportunalia.com',
                'http://test.oportunalia.com',
                'https://test.oportunalia.com',
                rtrim(env('BRAND_URL', env('APP_URL', 'https://oportunalia.com')), '/'),
            ])
        ))
    ))),

    'allowed_origins_patterns' => ['*'],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
