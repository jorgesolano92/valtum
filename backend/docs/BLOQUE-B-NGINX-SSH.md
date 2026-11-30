# Bloque B — 301 www → no-www (Nginx / SSH)

**Responsable:** dev con acceso SSH  
**Servidor:** `oo01ww01.okitup.net` · puerto `61022` · usuario `ceroideas`  
**Dominio canónico:** `https://oportunalia.com`

> **Seguridad:** no guardar contraseñas en el repositorio. Usar clave SSH o gestor de secretos.  
> Si la contraseña se compartió en chat, **rotarla** en el panel del hosting.

---

## Requisitos

- Acceso SSH al servidor
- **`sudo`** para editar Nginx y `systemctl reload nginx`

> Si **no tienes sudo** (usuario `ceroideas` u otro sin privilegios), esta tarea debe hacerla el **administrador del hosting / Cero Ideas**.  
> Cuando tengáis sudo, ejecutad el diagnóstico y compartid la salida para ajustar el snippet al fichero real:

```bash
sudo grep -r "oportunalia" /etc/nginx/ 2>/dev/null
sudo nginx -t
```

**Mientras tanto (sin sudo):** el middleware Laravel `ForceNonWwwRedirect` y los enlaces corregidos en Angular reducen señales contradictorias, pero **no sustituyen** el 301 global en el servidor para home, WP y estáticos.

---

Una sola respuesta para todo el dominio:

```
https://www.oportunalia.com/*  →  301  →  https://oportunalia.com/*
```

Sin cadenas de redirección (máximo un salto).

---

## Paso 1 — Conectar por SSH

```bash
ssh -p 61022 ceroideas@oo01ww01.okitup.net
```

---

## Paso 2 — Localizar la config de Nginx

```bash
# Opciones habituales
sudo ls /etc/nginx/sites-enabled/
sudo ls /etc/nginx/conf.d/
sudo grep -r "oportunalia" /etc/nginx/ 2>/dev/null
```

Anotar el fichero del virtual host (ej. `oportunalia.com`, `default`, etc.).

---

## Paso 3 — Añadir server block para www (recomendado)

**Patrón recomendado:** un `server` dedicado solo para redirigir www.

```nginx
# /etc/nginx/sites-available/oportunalia-www-redirect.conf
# (o dentro del fichero existente, ANTES del server principal)

server {
    listen 80;
    listen [::]:80;
    server_name www.oportunalia.com;
    return 301 https://oportunalia.com$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name www.oportunalia.com;

    # Reutilizar certificado del dominio (Let's Encrypt suele cubrir www)
    ssl_certificate     /etc/letsencrypt/live/oportunalia.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/oportunalia.com/privkey.pem;

    return 301 https://oportunalia.com$request_uri;
}
```

**Ajustar rutas del certificado** según lo que haya en el servidor:

```bash
sudo ls /etc/letsencrypt/live/
```

### Server principal (sin www)

El bloque `server` de `oportunalia.com` debe tener:

```nginx
server_name oportunalia.com;
```

**No** incluir `www.oportunalia.com` en el mismo `server_name` si usas redirect separado.

---

## Paso 4 — Alternativa Apache (.htaccess)

Si el hosting usa Apache en lugar de Nginx:

```apache
RewriteEngine On
RewriteCond %{HTTP_HOST} ^www\.oportunalia\.com [NC]
RewriteRule ^(.*)$ https://oportunalia.com/$1 [R=301,L]
```

---

## Paso 5 — Validar y recargar

```bash
sudo nginx -t
sudo systemctl reload nginx
# o: sudo service nginx reload
```

---

## Paso 6 — QA (obligatorio)

```bash
curl -I https://www.oportunalia.com/
curl -I https://www.oportunalia.com/cesion-de-remate
curl -I https://www.oportunalia.com/oportunidades-inmobiliarias/como-comprar/
curl -I https://oportunalia.com/
```

**Esperado para las 3 primeras:**

```
HTTP/2 301
location: https://oportunalia.com/...
```

**Esperado para la cuarta:**

```
HTTP/2 200
```

| URL | Esperado |
|-----|----------|
| `https://www.oportunalia.com/` | 301 → `https://oportunalia.com/` |
| `https://www.oportunalia.com/cesion-de-remate` | 301 → misma ruta sin www |
| `https://oportunalia.com/` | 200 |
| Sin cadena 301→301 | Solo un salto |

---

## Laravel (ya configurado)

- `APP_URL=https://oportunalia.com` en `.env` producción ✅
- Middleware `ForceNonWwwRedirect` (refuerzo en rutas Laravel/API)

El 301 en Nginx es la pieza que cubre **home, Angular, WordPress y estáticos**.

---

## Certificado SSL

Si `www.oportunalia.com` no tiene certificado válido, ampliar Let's Encrypt:

```bash
sudo certbot certonly --nginx -d oportunalia.com -d www.oportunalia.com
```

---

## Rollback

Guardar copia antes de editar:

```bash
sudo cp /etc/nginx/sites-available/FICHERO.conf /etc/nginx/sites-available/FICHERO.conf.bak.$(date +%F)
```

Restaurar el `.bak` y `sudo nginx -t && sudo systemctl reload nginx`.
