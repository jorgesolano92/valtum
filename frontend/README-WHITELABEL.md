# Platform Frontend — marca blanca

## Perfiles

Hay perfiles en `src/environments/brands/`:

| Perfil | Archivo | Activar |
|--------|---------|---------|
| Oportunalia (default) | `brands/oportunalia.ts` | Import en `brand.config.ts` |
| Valtrum Activos | `brands/valtrum.ts` | Cambiar import en `brand.config.ts` |

```ts
// brand.config.ts
import { oportunaliaBrand } from './brands/oportunalia';
// import { valtrumBrand } from './brands/valtrum';
export const brandConfig = oportunaliaBrand;
```

## Logos

| Asset | Ruta | Notas |
|-------|------|-------|
| Logo principal Valtrum | `src/assets/images/logos/logo.png` | Sustituir el archivo cuando haya versión definitiva |
| Logo Oportunalia | `logo-oportunalia.png` | Histórico |
| Icono solo “V” | `markFile` en config | Vacío hasta tener el asset |

Componente: `<app-logo>` → `/assets/images/logos/{{ brand.logoFile }}`

## Colores Valtrum

- Primary navy: `#1D2532`
- Accent gold: `#B0946A`
- Tagline: *Activos hoy. Valor mañana*

## Backend

Copia `.env.valtrum.example` → `.env` del deploy Valtrum y sustituye `public/assets/logo/logo.png`.
