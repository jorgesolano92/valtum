# Configuración de Stripe

## Variables de Entorno

Para activar la integración de Stripe, agrega las siguientes variables a tu archivo `.env`:

```env
STRIPE_KEY=pk_test_51S9VsJDUkaprMyjuCADf4mPAqxZbsk0BUnwS2ph4RuhDFqSQ03mhGeRskRA8rkGuqelBrtVpgUQC73H1gvIeg1YU00oo2uwiVy
STRIPE_SECRET=sk_test_51S9VsJDUkaprMyju6ZWi0GWabRNBeGUWQyniN3tEcsGsIWIUkUltOigehlw8vTXfTDKD5lhLOhNHUB5oWIchl79O00RqUsVMml
STRIPE_WEBHOOK_SECRET=whsec_xxxxx  # Obtener del panel de Stripe después de crear el webhook
```

## Configuración del Webhook

### 1. Crear el Webhook en Stripe

1. Ve a tu [Panel de Stripe](https://dashboard.stripe.com/test/webhooks)
2. Click en "Agregar endpoint"
3. Configura:
   - **URL del endpoint**: `https://tu-dominio.com/api/academy/webhook/stripe`
   - **Eventos para escuchar**: Selecciona estos eventos:
     - `payment_intent.succeeded`
     - `payment_intent.payment_failed`
     - `payment_intent.canceled`

### 2. Obtener el Webhook Secret

Después de crear el webhook, Stripe te dará un "Signing secret" que empieza con `whsec_`. 
Cópialo y agrégalo a tu archivo `.env` como `STRIPE_WEBHOOK_SECRET`.

### 3. Probar el Webhook

Puedes usar la herramienta de Stripe para enviar eventos de prueba o usar Stripe CLI:

```bash
stripe listen --forward-to localhost:8000/api/academy/webhook/stripe
```

### URL del Webhook

La URL completa del webhook es:
```
https://tu-dominio.com/api/academy/webhook/stripe
```

**Importante**: Reemplaza `tu-dominio.com` con tu dominio real.

## Configuración

Las claves se cargan desde `config/services.php`:

```php
'stripe' => [
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
],
```

## Modo de Prueba

Actualmente estamos usando las claves de **modo de prueba** (test mode). 

### Tarjetas de Prueba

Para probar pagos exitosos, usa estas tarjetas de prueba:

- **Pago exitoso**: `4242 4242 4242 4242`
- **Pago declinado**: `4000 0000 0000 0002`
- **Requiere autenticación 3D Secure**: `4000 0025 0000 3155`

**Fecha de expiración**: Cualquier fecha futura (ej: `12/25`)
**CVC**: Cualquier 3 dígitos (ej: `123`)
**Código postal**: Cualquier código postal válido (ej: `12345`)

Más información: https://stripe.com/docs/testing

## Producción

Cuando estés listo para producción:

1. Cambia a claves de producción en Stripe Dashboard
2. Actualiza las variables de entorno con las claves de producción
3. Cambia `SIMULATE_MODE = false` en el componente de compra del frontend

