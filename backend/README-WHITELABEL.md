# Platform Backend — marca blanca (default: Oportunalia)

Copia del backend Laravel lista para rebrand. **Por defecto es Oportunalia.**

## Personalizar marca

Defaults en `config/brand.php` / `.env.example` = Oportunalia.

Otro cliente: copiar `.env.valtum.example` o sobrescribir `BRAND_*` en `.env`.

```
BRAND_NAME=...
BRAND_SLUG=...
BRAND_LEGAL_NAME=...
BRAND_URL=https://...
BRAND_EMAIL=...
BRAND_PRIVACY_EMAIL=...
BRAND_ACADEMY_LABEL="${BRAND_NAME}_academy"
BRAND_PHONE=...
BRAND_ADDRESS=...
BRAND_CIF=...
BRAND_PRIMARY_COLOR=#21B6B0
BRAND_ACCENT_COLOR=#DF5E46
BRAND_BANK_NAME=...
BRAND_BANK_IBAN=...
BRAND_BANK_SWIFT=...
BRAND_BANK_NAME_DEPOSIT=...
BRAND_BANK_IBAN_DEPOSIT=...
BRAND_FEATURES_ACADEMY=true
BRAND_FEATURES_STRIPE=true
BRAND_FEATURES_PIPEDRIVE=true
PIPEDRIVE_ENABLED=true
CORS_ALLOWED_ORIGINS=https://cliente.com,https://www.cliente.com
```

Helpers: `brand_name()`, `brand_slug()`, `brand_url()`, `brand_email()`, `brand_academy_label()`, `brand_asset()`, `brand_public_path()`, `brand_color_primary()`, `brand_color_accent()`, `brand_listing_description()`.

Emails (`resources/lang/es/emails.php` + layout) usan nombre/legal/contacto/colores de marca. PDFs usan `brand_public_path('pdf_logo')`.

## Assets por marca (sustituir archivos, mismos paths)

- `public/email_assets/{header,footer,logo}.jpg`
- `public/pdf-assets/logo.png`
- `public/assets/logo/logo.png`

## Setup

```bash
cp .env.example .env
# o: cp .env.valtum.example .env
composer install
php artisan key:generate
php artisan serve
```

La estructura SQL (`oportunaliaprod.sql`) sirve para levantar la misma BD; no hace falta otra base solo por marca blanca.
