# Tareas encargo Cero Ideas — Oportunalia

Estado: en curso · Rama limpia

## Bloque A — Automatización fichas

| ID | Tarea | Estado | Notas |
|----|--------|--------|-------|
| A1 | Migración BD (`lat`, `lng`, `street_view_*`, `catastro_url`, `cadastral_reference`) | ✅ Hecho | `2026_06_01_100000_add_location_enrichment_to_actives_table.php` |
| A2 | Servicios Google (Geocoding + Street View) + Catastro | ✅ Hecho | `app/Services/Google/*`, `app/Services/Catastro/*` |
| A3 | Job `EnrichActiveLocationJob` + comando `actives:enrich-location` | ✅ Hecho | Encolar en import y en `saveLatLng` |
| A4 | Integración pipeline Excel (`ActivesImport`) | ✅ Hecho | Columnas opcionales: `referencia_catastral`, `lat`, `lng` |
| A5 | API listados/ficha (`AuctionResourceWeb` + fallback Street View) | ✅ Hecho | Sin fotos manuales → imagen Street View estática |
| A6 | Frontend ficha: enlace Catastro | ✅ Hecho | Muestra RC + enlace si `catastro_url` |
| A7 | Frontend listados: usar `images` con fallback API | ✅ Hecho | vía `AuctionResourceWeb` |
| A8 | Descargar Street View a storage local (caché persistente) | ✅ Hecho | `public/documents/street-view/{id}.jpg` |
| A9 | QA imports masivos + límites API Google | ✅ Hecho | Rate limit cola + `--limit` en comando |
| A10 | Integrar mismo job en `AuctionsImport` | ✅ Hecho | Encola si falta Street View o Catastro |

### Configuración necesaria

```env
GOOGLE_MAPS_API_KEY=tu_clave
GOOGLE_STREETVIEW_CACHE=true
GOOGLE_ENRICHMENT_RATE_PER_MINUTE=30
APP_URL=https://oportunalia.com

# false (defecto): enriquecimiento inmediato al importar/guardar
ENRICH_LOCATION_QUEUE=false
# true en producción masiva: jobs en cola + worker
# ENRICH_LOCATION_QUEUE=true
ENRICH_LOCATION_QUEUE_CONNECTION=database
QUEUE_CONNECTION=database
```

### Comandos útiles

```bash
php artisan migrate
# QA por lotes (recomendado al arrancar)
php artisan actives:enrich-location --missing-only --sync --limit=10
# Migrar URLs Google → caché local
php artisan actives:enrich-location --missing-only --sync
# Producción con cola (ENRICH_LOCATION_QUEUE=true)
php artisan actives:enrich-location --missing-only
php artisan queue:work --queue=default --connection=database
```

---

## Catastro — revisión vs encargo (§2.3)

| Requisito | Estado |
|-----------|--------|
| Enlace desde referencia catastral | ✅ `OVCConCiud.aspx` (ficha descriptiva); fallback `mapa.aspx` |
| Enlace desde coordenadas | ✅ API OVC + fallback búsqueda por coords en sede |
| Enlace desde dirección | ✅ API callejero (`Consulta_DNPLOC`) |
| Frontend ficha visible | ✅ Bloque Catastro con RC + enlace |
| Backoffice: editar RC manual | ✅ Campo en edición de activo |
| Resolución al guardar/importar | ✅ `syncCatastroAfterSave` + job enriquecimiento |
| Resolución al cargar activo (admin) | ✅ Si falta `catastro_url`, intento puntual en `detail` |
| Preparación futura PDF/datos | ✅ `CatastroDocumentService` (stub) |

**Prioridad de resolución:** `cadastral_reference` manual → coordenadas → dirección → URL genérica de búsqueda.

**Matching municipios:** `CatastroMunicipalityResolver` consulta `ConsultaProvincia` + `ConsultaMunicipio` (API oficial) y empareja `city` con el nombre catastral (ej. `Lorca` → `LORCA (HOYA LA)`). Caché 7 días.

---

| ID | Tarea | Estado | Bloqueado por |
|----|--------|--------|----------------|
| B1 | 301 www → no-www en **servidor** (Nginx/Apache) | ⏳ Bloqueado | Requiere **sudo** → `docs/BLOQUE-B-NGINX-SSH.md` |
| B2 | Middleware Laravel `ForceNonWwwRedirect` | ✅ Hecho | Solo peticiones que pasan por Laravel |
| B3 | `APP_URL` sin www en `.env` producción | ✅ Hecho | Confirmado `https://oportunalia.com` |
| B4 | Canonical dinámico en Angular (`SeoService`) | ✅ Hecho | Solo rutas SPA |
| B5 | Enlaces internos → `/como-participar-subasta-judicial/` | ✅ Hecho | Menú + ficha propiedad |
| B6 | 301 `/como-comprar/` en WordPress | ⏳ WP | Guía: `docs/BLOQUE-B-WP-YOAST.md` → WP-1 |
| B7 | Sitemap WordPress sin www / sin URLs antiguas | ⏳ WP | Guía: `docs/BLOQUE-B-WP-YOAST.md` → WP-2 |
| B8 | Meta/canonical landings cesión de remate | ⏳ Parcial | Campos admin Laravel + Yoast (WP-3/WP-5) |
| B9 | QA checklist documento (curl, capturas) | ⏳ Pendiente | Tras B1 + WP |
| B10 | Enlaces internos sin `www` (Angular + emails) | ✅ Hecho | Legal, ficha, `emails.php` |

### Tareas WordPress / Yoast (otro compañero)

Ver guía completa: **[docs/BLOQUE-B-WP-YOAST.md](docs/BLOQUE-B-WP-YOAST.md)**

### Tareas servidor SSH (Nginx 301 www)

Ver guía: **[docs/BLOQUE-B-NGINX-SSH.md](docs/BLOQUE-B-NGINX-SSH.md)**

### Qué sí podemos hacer sin WP

- Código Laravel y Angular (hecho)
- 301 global en Nginx (guía SSH arriba)
- Enlaces internos sin `www` en SPA y emails

---

## Próximos pasos recomendados

1. Confirmar `GOOGLE_MAPS_API_KEY` en `.env` de producción y ejecutar migración si falta.
2. QA por lotes: `actives:enrich-location --missing-only --sync --limit=10` y revisar ficheros en `public/documents/street-view/`.
3. En producción, encolar el resto con `--missing-only` + `queue:work`.
4. Pedir a Cero Ideas acceso SSH + confirmación 301 en WP para cerrar Bloque B.
