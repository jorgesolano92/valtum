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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'fotocasa' => [
        'enabled' => env('FOTOCASA_ENABLED', false),
        'url' => env('FOTOCASA_API_URL'),
        'key' => env('FOTOCASA_API_KEY'),
        'api_key' => env('FOTOCASA_API_KEY_TEST'),
        // 'test_mode' => env('FOTOCASA_TEST_MODE', true),
    ],

    'stripe' => [
        'model' => env('STRIPE_MODEL', 'App\\Models\\User'),
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY'),
        'streetview_size' => env('GOOGLE_STREETVIEW_SIZE', '600x400'),
        'geocode_region' => env('GOOGLE_GEOCODE_REGION', 'es'),
        'streetview_cache_enabled' => env('GOOGLE_STREETVIEW_CACHE', true),
        'enrichment_rate_per_minute' => env('GOOGLE_ENRICHMENT_RATE_PER_MINUTE', 30),
        // Metros: primero punto exacto, luego panorámica más cercana
        'streetview_search_radii' => [0, 50, 100, 200],
    ],

    'google' => [
        // OAuth / GIS client ID (web). Vacío = botón Google desactivado en front.
        'client_id' => env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
    ],

    /*
    | Enriquecimiento de activos (geocoding, Street View, Catastro).
    | queue_enabled=false → ejecución inmediata (import bloqueante, sin queue:work).
    | queue_enabled=true  → jobs en cola; requiere queue:work con la conexión indicada.
    */
    'enrich_location' => [
        'queue_enabled' => env('ENRICH_LOCATION_QUEUE', false),
        'queue_connection' => env('ENRICH_LOCATION_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'sync')),
    ],

];
