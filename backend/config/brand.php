<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Marca por defecto = Oportunalia
    |--------------------------------------------------------------------------
    | Otro cliente: sobrescribe BRAND_* en .env (y assets).
    | Perfil Valtum: ver .env.valtum.example
    */

    'name' => env('BRAND_NAME', 'Oportunalia'),

    'slug' => env('BRAND_SLUG', 'oportunalia'),

    'legal_name' => env('BRAND_LEGAL_NAME', 'OPORTUNALIA ACTIVOS, S.L.'),

    'url' => rtrim(env('BRAND_URL', env('APP_URL', 'https://oportunalia.com')), '/'),

    'emails' => [
        'contact' => env('BRAND_EMAIL', 'info@oportunalia.com'),
        'privacy' => env('BRAND_PRIVACY_EMAIL', 'protecciondatos@oportunalia.com'),
        'noreply' => env('BRAND_NOREPLY_EMAIL', env('MAIL_FROM_ADDRESS', 'noreply@oportunalia.com')),
    ],

    'phone' => env('BRAND_PHONE', '(+34) 911 25 45 30'),

    'address' => env('BRAND_ADDRESS', 'C/ General Cabrera, 11, 28020 (Madrid).'),

    'cif' => env('BRAND_CIF', 'B88524988'),

    'registry_mercantil' => env('BRAND_REGISTRY_MERCANTIL', ''),

    'tagline' => env('BRAND_TAGLINE', 'Plataforma de oportunidades inmobiliarias'),

    // Ej: Oportunalia_academy / Valtum Activos_academy
    'academy_label' => env('BRAND_ACADEMY_LABEL', env('BRAND_NAME', 'Oportunalia') . '_academy'),

    'academy_slug' => env('BRAND_ACADEMY_SLUG', env('BRAND_SLUG', 'oportunalia') . '_academy'),

    'user_agent' => env('BRAND_USER_AGENT', 'Oportunalia/1.0 (+https://oportunalia.com)'),

    'social' => [
        'linkedin' => env('BRAND_LINKEDIN', 'https://www.linkedin.com/company/oportunalia-activos/'),
        'instagram' => env('BRAND_INSTAGRAM', 'https://www.instagram.com/activos.oportunalia/'),
        'facebook' => env('BRAND_FACEBOOK', ''),
        'twitter' => env('BRAND_TWITTER', ''),
    ],

    'bank' => [
        'name' => env('BRAND_BANK_NAME', 'BANCO SANTANDER S.A.'),
        'iban' => env('BRAND_BANK_IBAN', 'ES45-0049-1811-3028-1050-4470'),
        'swift' => env('BRAND_BANK_SWIFT', 'BSCHESMM'),
        'name_deposit' => env('BRAND_BANK_NAME_DEPOSIT', 'BBVA'),
        'iban_deposit' => env('BRAND_BANK_IBAN_DEPOSIT', 'ES80-0182-2487-7202-0188-4132'),
    ],

    'colors' => [
        'primary' => env('BRAND_PRIMARY_COLOR', '#21B6B0'),
        'accent' => env('BRAND_ACCENT_COLOR', '#DF5E46'),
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
        // Sustituir public/pdf-assets/logo.png por marca en deploy white-label
        'pdf_logo' => env('BRAND_PDF_LOGO', '/pdf-assets/logo.png'),
    ],

    'gtm_id' => env('BRAND_GTM_ID', ''),

    'features' => [
        'academy' => filter_var(env('BRAND_FEATURES_ACADEMY', true), FILTER_VALIDATE_BOOLEAN),
        'stripe' => filter_var(env('BRAND_FEATURES_STRIPE', true), FILTER_VALIDATE_BOOLEAN),
        'pipedrive' => filter_var(env('BRAND_FEATURES_PIPEDRIVE', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'paths' => [
        'properties' => '/propiedades',
        'auction' => '/subasta',
        'account_notifications' => '/account/notifications',
        'privacy_policy' => '/privacy-policy',
    ],

];
