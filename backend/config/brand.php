<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Marca por defecto = Valtum Activos
    |--------------------------------------------------------------------------
    | Otro cliente: sobrescribe BRAND_* en .env (y assets).
    */

    'name' => env('BRAND_NAME', 'Valtum Activos'),

    'slug' => env('BRAND_SLUG', 'valtum'),

    'legal_name' => env('BRAND_LEGAL_NAME', 'VALTUM ACTIVOS, S.L.'),

    'url' => rtrim(env('BRAND_URL', env('APP_URL', 'https://valtumactivos.com')), '/'),

    'emails' => [
        'contact' => env('BRAND_EMAIL', 'info@valtumactivos.com'),
        'privacy' => env('BRAND_PRIVACY_EMAIL', 'protecciondatos@valtumactivos.com'),
        'noreply' => env('BRAND_NOREPLY_EMAIL', env('MAIL_FROM_ADDRESS', 'info@valtumactivos.com')),
    ],

    'phone' => env('BRAND_PHONE', ''),

    'address' => env('BRAND_ADDRESS', ''),

    'cif' => env('BRAND_CIF', ''),

    'registry_mercantil' => env('BRAND_REGISTRY_MERCANTIL', 'Hoja M-901665, IRUS: 1000481530246, Folio electrónico, Inscripción 1'),

    'tagline' => env('BRAND_TAGLINE', 'Activos hoy. Valor mañana'),

    'academy_label' => env('BRAND_ACADEMY_LABEL', env('BRAND_NAME', 'Valtum Activos') . '_academy'),

    'academy_slug' => env('BRAND_ACADEMY_SLUG', env('BRAND_SLUG', 'valtum') . '_academy'),

    'user_agent' => env('BRAND_USER_AGENT', 'Valtum/1.0 (+https://valtumactivos.com)'),

    'social' => [
        'linkedin' => env('BRAND_LINKEDIN', ''),
        'instagram' => env('BRAND_INSTAGRAM', ''),
        'facebook' => env('BRAND_FACEBOOK', ''),
        'twitter' => env('BRAND_TWITTER', ''),
    ],

    'bank' => [
        'name' => env('BRAND_BANK_NAME', 'Abanca'),
        'iban' => env('BRAND_BANK_IBAN', 'ES40 2080 3505 3230 4007 4715'),
        'swift' => env('BRAND_BANK_SWIFT', 'CAGLESMMXXX'),
        'name_deposit' => env('BRAND_BANK_NAME_DEPOSIT', 'Abanca'),
        'iban_deposit' => env('BRAND_BANK_IBAN_DEPOSIT', 'ES40 2080 3505 3230 4007 4715'),
    ],

    'colors' => [
        'primary' => env('BRAND_PRIMARY_COLOR', '#1D2532'),
        'accent' => env('BRAND_ACCENT_COLOR', '#B0946A'),
    ],

    /*
    | Assets de email/PDF: sustituir archivos por marca en:
    | public/email_assets/{header,footer,logo}.jpg
    | public/assets/logo/logo.png
    | public/pdf-assets/* (si aplica)
    */
    'assets' => [
        'email_header' => env('BRAND_EMAIL_HEADER', '/email_assets/header.jpg'),
        'email_footer' => env('BRAND_EMAIL_FOOTER', '/email_assets/footer.jpg'),
        'email_logo' => env('BRAND_EMAIL_LOGO', '/email_assets/logo.jpg'),
        'logo' => env('BRAND_LOGO_PATH', '/assets/logo/logo.png'),
        'pdf_logo' => env('BRAND_PDF_LOGO', '/pdf-assets/logo.png'),
    ],

    'gtm_id' => env('BRAND_GTM_ID', ''),

    'features' => [
        'academy' => filter_var(env('BRAND_FEATURES_ACADEMY', true), FILTER_VALIDATE_BOOLEAN),
        'stripe' => filter_var(env('BRAND_FEATURES_STRIPE', true), FILTER_VALIDATE_BOOLEAN),
        'pipedrive' => filter_var(env('BRAND_FEATURES_PIPEDRIVE', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'paths' => [
        'properties' => '/propiedades',
        'auction' => '/subasta',
        'account_notifications' => '/account/notifications',
        'privacy_policy' => '/privacy-policy',
    ],

];