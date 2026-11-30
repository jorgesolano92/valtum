# Bloque B — Tareas WordPress / Yoast (compañero SEO/WP)

**Responsable:** equipo WordPress / SEO  
**No requiere Laravel ni Angular.**  
**WordPress vive en:** `/oportunidades-inmobiliarias/` (subdirectorio o instalación asociada al dominio).

---

## Contexto

Google indexa `https://www.oportunalia.com` y `https://oportunalia.com` como duplicados.  
Dominio canónico acordado: **`https://oportunalia.com`** (sin www).

La parte Angular/Laravel ya tiene:
- Canonical dinámico en rutas SPA (`SeoService`)
- Middleware Laravel 301 www→no-www (solo peticiones API/backoffice)
- Enlaces del menú Angular apuntando a la URL nueva del cluster “cómo participar”

**Lo que falta en WordPress/Yoast es crítico** porque home, blog y landings WP no pasan por Laravel.

---

## Tarea WP-1 — Redirección 301 `/como-comprar/` → URL principal

**Objetivo (encargo §3.3):** consolidar el cluster “cómo participar”.

| Origen (antigua) | Destino (canónica) |
|------------------|-------------------|
| `/oportunidades-inmobiliarias/como-comprar/` | `/oportunidades-inmobiliarias/como-participar-subasta-judicial/` |

### Opción A — Plugin Redirection (recomendada)

1. WP Admin → **Herramientas → Redirection** (o instalar [Redirection](https://wordpress.org/plugins/redirection/)).
2. **Añadir redirección:**
   - URL origen: `/oportunidades-inmobiliarias/como-comprar/` (o regex `^/oportunidades-inmobiliarias/como-comprar/?$`)
   - URL destino: `https://oportunalia.com/oportunidades-inmobiliarias/como-participar-subasta-judicial/`
   - Tipo: **301 Permanent**
3. Guardar y probar (ver QA abajo).

### Opción B — Yoast SEO Premium

Yoast → **Redirecciones** → misma regla 301.

### Opción C — `.htaccess` en la raíz de WordPress

Solo si no hay plugin y el servidor es Apache:

```apache
RedirectMatch 301 ^/oportunidades-inmobiliarias/como-comprar/?$ https://oportunalia.com/oportunidades-inmobiliarias/como-participar-subasta-judicial/
```

---

## Tarea WP-2 — Sitemap limpio (Yoast)

**Objetivo (encargo §3.5):** Google solo recibe URLs canónicas.

### Yoast SEO → Ajustes → General → Características

- Asegurar que **Sitemaps XML** está activado.

### Yoast SEO → Ajustes → General → Nombre del sitio

- **URL del sitio (WordPress):** `https://oportunalia.com/oportunidades-inmobiliarias` (sin www)  
  *(Ajustar según cómo esté configurado WP en Ajustes → Generales)*

### Ajustes → Generales de WordPress

- **Dirección de WordPress (URL):** coherente con dominio sin www
- **Dirección del sitio (URL):** idem

### Excluir URLs del sitemap

En cada entrada/página que **redirige** (ej. `/como-comprar/`):

- Yoast metabox → **Avanzado** → “¿Mostrar en los resultados?” → **No**
- O marcar como **noindex** si la redirección tarda en aplicarse

### Regenerar sitemap

1. Yoast → **General → Características** → desactivar y reactivar sitemaps, **o**
2. Guardar cualquier ajuste de Yoast (regenera automáticamente)

### Comprobar manualmente

Abrir en navegador (sustituir ruta si Yoast usa otra):

```
https://oportunalia.com/oportunidades-inmobiliarias/sitemap_index.xml
```

**Checklist del XML:**

- [ ] Todas las URLs usan `https://oportunalia.com` (sin `www`)
- [ ] No aparece `/como-comprar/`
- [ ] Sí aparece `/como-participar-subasta-judicial/`
- [ ] Ambas URLs de cesión de remate siguen presentes si deben indexarse:
  - Landing comercial (si está en WP): `/cesion-de-remate` o ruta equivalente
  - Artículo: `/oportunidades-inmobiliarias/cesion-de-remate/`

---

## Tarea WP-3 — Canonicals en páginas WordPress (Yoast)

**Objetivo (encargo §3.2 y §3.4):** cada URL importante con canonical propio, sin www.

### Configuración global Yoast

**Yoast SEO → Ajustes → General → Compatibilidad del sitio**

- Verificar que no hay otro plugin duplicando canonicals.

**Yoast SEO → Ajustes → Búsqueda → General**

- Plantillas de título/meta según estrategia SEO (equipo contenido).

### Páginas clave — revisar metabox Yoast en cada una

| Página | Canonical esperado |
|--------|-------------------|
| Hub blog | `https://oportunalia.com/oportunidades-inmobiliarias/` |
| Cómo participar (nueva) | `https://oportunalia.com/oportunidades-inmobiliarias/como-participar-subasta-judicial/` |
| Artículo cesión de remate | `https://oportunalia.com/oportunidades-inmobiliarias/cesion-de-remate/` |
| Como-comprar (si sigue existiendo sin redirect) | Debe apuntar a la URL nueva **o** redirigir 301 (preferible redirect) |

En el metabox **Yoast SEO → Avanzado → URL canónica:** dejar vacío para auto-canonical **salvo** casos de consolidación explícita.

### Cesión de remate — evitar canibalización

- **Landing comercial** `/cesion-de-remate` (Angular/Laravel): canonical propio → esa URL.
- **Artículo informativo** WP: canonical propio → URL del artículo.
- No marcar una como canonical de la otra.
- En el artículo WP, enlazar de forma visible hacia `/cesion-de-remate` (intención transaccional).

---

## Tarea WP-4 — Enlaces internos en contenido WordPress

**Objetivo (encargo §3.6):** buscar y corregir en entradas, páginas, menús WP y widgets.

Buscar en WP (o Better Search Replace con cuidado):

| Buscar | Reemplazar por |
|--------|----------------|
| `https://www.oportunalia.com` | `https://oportunalia.com` |
| `http://www.oportunalia.com` | `https://oportunalia.com` |
| `/como-comprar/` | `/como-participar-subasta-judicial/` |
| Enlaces al cluster antiguo en menús | URL nueva |

**Menús WP:** Apariencia → Menús → revisar ítem “Cómo comprar” / similar.

---

## Tarea WP-5 — Meta title / description landings cesión (contenido)

**Objetivo (encargo §3.4):** diferenciar landing comercial vs artículo.

Campos editables desde:
- **Yoast** en páginas/entradas WP (artículo informativo)
- **Backoffice Laravel** en cesiones/subastas (`meta_title`, `meta_description`) para landings Angular `/cesion-de-remate`

Coordinar con equipo SEO los textos; la parte técnica es que **ambos CMS permiten editarlos** (ya disponible).

---

## QA WordPress (entregar capturas)

```bash
# 1. Como-comprar redirige
curl -I "https://oportunalia.com/oportunidades-inmobiliarias/como-comprar/"
# Esperado: HTTP/1.1 301 → .../como-participar-subasta-judicial/

# 2. Sitemap sin www
curl -s "https://oportunalia.com/oportunidades-inmobiliarias/sitemap_index.xml" | head -50

# 3. Canonical en artículo clave (view-source)
# Buscar: <link rel="canonical" href="https://oportunalia.com/...
```

| Check | OK |
|-------|-----|
| `/como-comprar/` → 301 URL nueva | ☐ |
| Sitemap sin URLs `www` | ☐ |
| Sitemap sin `/como-comprar/` | ☐ |
| Canonical artículo cesión = URL propia | ☐ |
| Menú WP apunta a URL nueva | ☐ |
| Enlaces internos sin `www` | ☐ |

---

## Notas

- El **301 global www → no-www** lo hace **Nginx en el servidor** (ver `docs/BLOQUE-B-NGINX-SSH.md`). Yoast debe usar URLs sin www para ser coherente.
- No tocar código Laravel/Angular salvo que el equipo dev confirme un despliegue conjunto.
