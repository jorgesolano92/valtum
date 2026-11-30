CERO IDEAS
Encargo técnico interno
Oportunalia · SEO técnico
Tareas a ejecutar — programación / backend

Para: Jorge (desarrollo Oportunalia)
De: Cero Ideas
Proyecto: Oportunalia — automatización avanzada de fichas inmobiliarias + corrección
técnica SEO (informe Semrush)
Fecha de encargo: 18 de mayo de 2026
Fecha límite SEO técnico (Bloque B): primera semana de junio de 2026 (entrega
completa antes del 7 de junio)
Fecha límite automatización fichas (Bloque A): a confirmar con Cero Ideas. Arrancar
cuanto antes.
Prioridad: MÁXIMA en Bloque A (automatización fichas) · ALTA en Bloque B (SEO
técnico). Son problemas estructurales que afectan al rendimiento global del proyecto.

1. Contexto y objetivo
Este encargo cubre dos frentes de trabajo en Oportunalia con prioridades distintas pero que
hay que abordar en paralelo:
• Bloque A — Automatización avanzada de fichas inmobiliarias (PRIORIDAD
MÁXIMA): Street View automático, Maps en ficha, integración Catastro y adaptación del
pipeline actual de importación. El objetivo es pasar de cientos a miles de inmuebles sin
trabajo manual.
• Bloque B — SEO técnico (PRIORIDAD ALTA): resolver duplicado www / no-www,
canibalización de “cesión de remate” y consolidar el cluster “cómo participar”. Acciones
validadas con cliente a partir del informe Semrush.
La parte de contenido y SEO on-page la lleva el equipo SEO en paralelo. Tu intervención
cubre toda la parte técnica de ambos bloques.
Resultado global esperado
Sistema de fichas inmobiliarias automatizado y escalable a miles de propiedades (Street
View, Maps, Catastro integrados en el pipeline existente) + dominio consolidado a nivel
SEO (una sola versión canónica, canonicals coherentes, sitemap limpio, cluster “cómo
participar” unificado).

CERO IDEAS Encargo técnico — Oportunalia

Página 2 / 9

2. Bloque A — Automatización avanzada de fichas
inmobiliarias · PRIORIDAD MÁXIMA
Objetivo: permitir escalar la generación de propiedades desde cientos a miles de inmuebles
eliminando la dependencia de la subida manual de imágenes y enriqueciendo
automáticamente las fichas.
Sistema actual
• Laravel.
• Generación/importación automática vía Excel ya existente.
Lo que hay que desarrollar
• Integración Street View.
• Integración Google Maps.
• Integración Catastro.
• Adaptación del pipeline actual de automatización.
2.1 Street View automático en listados
Objetivo: sustituir las imágenes manuales de propiedades por imágenes automáticas de
Google Street View.
Backend Laravel
• Añadir lógica automática de obtención de imagen Street View.
• Obtener coordenadas o dirección válida desde la propiedad.
• Construir URL automática usando Google Street View Static API.
• Gestionar:
– propiedades sin imagen válida
– errores API
– coordenadas inválidas
– fallback visual
Base de datos
Posibles nuevos campos:
• street_view_url
• lat
• lng
• street_view_status
• cache / fecha de actualización si se quiere persistencia.
Automatización actual
Modificar el pipeline actual de importación para:
• generar Street View automáticamente al importar
• guardar imagen / URL automáticamente
• evitar trabajo manual
Frontend listados
• Reemplazar imagen manual por Street View estático.

CERO IDEAS Encargo técnico — Oportunalia

Página 3 / 9

• Mantener rendimiento.
• Lazy load si aplica.
• Mantener diseño responsive.
IMPORTANTE — no cargar mapas interactivos en listados
En los listados se debe usar imagen estática, cacheada y rápida. Si cargamos mapas
interactivos en grids sube muchísimo el consumo de API, empeora el rendimiento y rompe
la escalabilidad del sistema.

2.2 Google Maps interactivo en ficha detalle
Objetivo: mostrar mapa interactivo únicamente dentro de la ficha individual del inmueble.
Frontend
• Insertar widget Google Maps Embed/API.
• Mostrar marcador del inmueble.
• Responsive.
• Lazy load.
Backend
• Pasar coordenadas automáticamente desde la propiedad.
• Gestionar fallback si faltan coordenadas.
UX
El mapa debe aparecer:
• solo en la ficha de detalle
• nunca en grids ni en listados
2.3 Integración Catastro
Objetivo: enriquecer automáticamente las fichas con acceso a información oficial del
Catastro.
Backend
Generar automáticamente enlace al Catastro desde:
• referencia catastral
• dirección
• coordenadas si aplica
Frontend
• Mostrar acceso visible dentro de la ficha.
• Integración limpia dentro del diseño.
Preparación futura
Dejar preparado el sistema para:
• descarga automática de PDF del Catastro
• extracción automática de datos
• enriquecimiento automático futuro

CERO IDEAS Encargo técnico — Oportunalia

Página 4 / 9

Importante: esta segunda fase NO entra todavía en este encargo. Solo hay que dejar el
sistema preparado para ello.
2.4 Adaptación del pipeline de automatización existente
Objetivo: que todo funcione automáticamente desde el flujo actual de importación.
Revisar pipeline actual
• import Excel
• generación de propiedades
• imágenes
• slugs
• metadatos
Añadir
• generación Street View
• coordenadas
• integración Maps
• integración Catastro
• validaciones automáticas
Revisar
• queues / jobs Laravel
• cache
• rendimiento
• imports masivos
• errores masivos
2.5 QA y escalabilidad
Objetivo: validar funcionamiento sobre cientos/miles de propiedades.
Qué hay que revisar
• velocidad de listados
• consumo de APIs Google
• imports grandes
• propiedades sin dirección correcta
• propiedades sin coordenadas
• fallbacks
• responsive
• cachés
• posibles límites de API
Resultado esperado Bloque A
Pipeline existente ampliado: al importar una propiedad por Excel se genera
automáticamente su imagen Street View (en listados), su mapa interactivo (en ficha), su
enlace al Catastro y se gestionan correctamente los casos sin coordenadas. Todo
cacheado, rápido y escalable a miles de inmuebles.

CERO IDEAS Encargo técnico — Oportunalia

Página 5 / 9

3. Bloque B — SEO técnico · PRIORIDAD ALTA
Oportunalia ha validado las acciones SEO de prioridad alta del último informe Semrush.
Aquí están las tres prioridades estratégicas y el detalle técnico que tenemos que ejecutar:
Las tres prioridades estratégicas
B.1 Resolver duplicado www / no-www: Google está indexando https://oportunalia.com y
https://www.oportunalia.com como dos webs distintas. Eso divide autoridad SEO, backlinks,
señales de tráfico y rastreo. Semrush detecta el duplicado directamente en la home.
B.2 Resolver canibalización de “cesión de remate”: la landing comercial y el artículo
informativo están compitiendo. Que la landing siga captando intención transaccional y el
artículo capture búsquedas informacionales sin competir entre sí. La parte fuerte aquí es
contenido, pero técnicamente debes garantizar que se pueden modificar title, H1, meta
description, canonical y enlazado interno sin limitaciones del CMS/backend.
B.3 Consolidar cluster “cómo participar”: una de las mayores oportunidades SEO del
proyecto. Hay que elegir una única URL principal y consolidar autoridad sobre ella.
Tareas técnicas detalladas
A continuación tienes los siete bloques de trabajo con tareas concretas y resultado
esperado. El orden recomendado de ejecución está al final del documento.
3.1 Redirección 301 www → no-www
Objetivo: dejar una sola versión canónica del dominio.
Tareas
• Confirmar dominio principal: https://oportunalia.com
• Redirigir todo https://www.oportunalia.com/* hacia https://oportunalia.com/*
• Implementar la redirección 301 permanente a nivel servidor (Nginx/Apache) o vía
middleware de Laravel si no hay acceso a servidor.
• Revisar que no existan redirecciones en cadena.
• Verificar que todas las URLs internas usan la versión sin www.
• Revisar APP_URL en .env.
• Revisar la generación de URLs en Laravel:
– helpers url()
– helpers route()
– canonical tags
– sitemap
• Regenerar sitemap con dominio correcto.
• Comprobar el comportamiento en: home, artículos, fichas de propiedad, login/register y
assets si aplica.
Resultado esperado
Toda URL con www debe responder 301 hacia su equivalente sin www, sin redirecciones
encadenadas.

CERO IDEAS Encargo técnico — Oportunalia

Página 6 / 9

3.2 Canonicals coherentes
Objetivo: evitar duplicidades SEO internas.
Tareas
• Revisar la plantilla <head> global.
• Confirmar que cada página genera un canonical único.
• El canonical debe usar siempre https://oportunalia.com.
• Evitar canonicals con www, parámetros innecesarios, barras inconsistentes o URLs
antiguas.
• Revisar especialmente:
– home
– /cesion-de-remate
– /oportunidades-inmobiliarias/cesion-de-remate/
– /oportunidades-inmobiliarias/como-comprar/
– /oportunidades-inmobiliarias/como-participar-subasta-judicial/
Resultado esperado
Cada URL importante apunta a sí misma o a su URL principal consolidada.
3.3 Consolidación del cluster “cómo participar”
Objetivo: elegir una sola URL principal para no dividir autoridad.
URLs afectadas
• Antigua: /oportunidades-inmobiliarias/como-comprar/
• Nueva: /oportunidades-inmobiliarias/como-participar-subasta-judicial/
Tareas
• Confirmar cuál será la URL principal.

• Recomendación: usar la nueva /oportunidades-inmobiliarias/como-participar-subasta-
judicial/.

• Redirigir la antigua hacia la nueva con 301.
• Si no se redirige todavía, aplicar canonical desde la antigua hacia la nueva.
• Actualizar enlaces internos que apunten a la antigua.
• Revisar el sitemap para que solo incluya la URL principal.
• Revisar breadcrumbs si existen.
• Revisar enlaces desde el hub /oportunidades-inmobiliarias/.
Resultado esperado
Google debe ver una sola URL principal para el cluster “cómo participar en una subasta
judicial”.
3.4 Ajustes técnicos para “cesión de remate”
Objetivo: evitar que el artículo compita con la landing comercial.
URLs afectadas
• Landing comercial: /cesion-de-remate

CERO IDEAS Encargo técnico — Oportunalia

Página 7 / 9

• Artículo informativo: /oportunidades-inmobiliarias/cesion-de-remate/
Tareas de programación
• Mantener ambas URLs vivas.
• Verificar que cada una tenga canonical propio.
• Revisar enlaces internos:
– desde el artículo hacia /cesion-de-remate
– desde otros artículos hacia la URL correcta según intención
• Evitar que el sistema marque ambas URLs como equivalentes.
• Asegurar que el sitemap incluya ambas, pero con canonical correcto.
• Revisar plantilla SEO/meta para permitir title, meta description y H1 diferenciados por
página.
Nota: aquí la parte fuerte es contenido SEO, pero técnicamente tienes que asegurar que se
puedan modificar title, H1, meta description, canonical y enlaces internos sin limitaciones
del CMS/backend.
3.5 Revisión del sitemap
Objetivo: que Google reciba solo URLs válidas y consolidadas.
Tareas
• Regenerar sitemap.
• Eliminar URLs duplicadas con www.
• Eliminar URLs antiguas si se redirigen.
• Confirmar que el sitemap usa solo https://oportunalia.com.
• Confirmar que las URLs principales devuelven 200.
• Confirmar que las URLs redirigidas no aparecen en el sitemap.
• Revisar la fecha lastmod si el sistema la genera.
Resultado esperado
Sitemap limpio, sin duplicados ni URLs canibalizadas innecesarias.
3.6 Revisión de enlaces internos
Objetivo: no enviar señales contradictorias a Google.
Tareas
• Buscar en vistas Blade, base de datos o gestor de contenidos enlaces que apunten a:
– www.oportunalia.com
– /como-comprar/
– URLs antiguas o duplicadas
• Actualizarlos hacia las URLs definitivas.
• Revisar menús, footer, blog, breadcrumbs y llamadas a la acción.
• Revisar enlaces entre artículos del cluster.
Resultado esperado
Todos los enlaces internos apuntan a las URLs correctas.

CERO IDEAS Encargo técnico — Oportunalia

Página 8 / 9

3.7 QA técnico final
Antes de cerrar el encargo, deja el siguiente checklist verificado punto por punto. Adjunta
capturas o salida de comandos cuando corresponda.
□ Comprobación Resultado esperado
□ https://www.oportunalia.com → 301 →
https://oportunalia.com

Respuesta 301 directa

□ https://www.oportunalia.com/cesion-de-remate → 301
→ https://oportunalia.com/cesion-de-remate

Respuesta 301 directa

□ /como-comprar/ → 301 o canonical hacia URL principal
definida

301 o canonical activo
□ Sitemap sin www XML limpio, solo dominio

canónico
□ Canonicals sin www Todos los <link
rel="canonical"> con
dominio sin www
□ No hay redirecciones encadenadas Máximo un salto 301
□ No hay páginas principales con canonical incorrecto Home, landings y artículos

clave revisados
□ Search Console preparada para inspección posterior Propiedad sin www
configurada y verificada

4. Orden recomendado de ejecución
Los dos bloques pueden avanzar en paralelo, pero internamente el orden es:
Bloque A — Automatización fichas (en paralelo, prioridad máxima)
1. Adaptación del pipeline existente (2.4): preparar la base sobre la que enchufar todo lo
demás.
2. Street View automático en listados (2.1).
3. Google Maps interactivo en ficha detalle (2.2).
4. Integración Catastro (2.3).
5. QA y escalabilidad sobre imports masivos (2.5).
Bloque B — SEO técnico (en paralelo, prioridad alta)
6. Redirección 301 www → no-www.
7. APP_URL, generación de URLs y canonical global.
8. Sitemap limpio.
9. Consolidación /como-comprar/ → /como-participar-subasta-judicial/.
10. Ajustes técnicos en URLs de cesión de remate.
11. Revisión de enlaces internos.
12. QA técnico final.

CERO IDEAS Encargo técnico — Oportunalia

Página 9 / 9
5. Plazo y forma de entrega
Bloque B (SEO técnico): tiene que estar listo antes de la primera semana de junio (entrega
completa antes del domingo 7 de junio de 2026).
Bloque A (automatización fichas): prioridad máxima pero con plazo a confirmar con Cero
Ideas. Empieza por la adaptación del pipeline en cuanto puedas y vamos ajustando hitos
sobre la marcha.
Al cerrar cada bloque, envíanos por email un breve resumen con:
• Qué se ha cambiado y dónde (servidor, .env, código Laravel, jobs/queues, sitemap,
plantillas).
• Checklist QA del bloque correspondiente marcado punto por punto.
• Cualquier limitación detectada (CMS, plantillas, plugins, límites de API) que impida
ejecutar al 100% alguna tarea.
Si encuentras bloqueantes o decisiones que requieran validación (por ejemplo, si finalmente
se redirige o no /como-comprar/, o si hace falta dar de alta una nueva API key de Google),
avísanos antes para no perder días.

Gracias Jorge. Estas tres acciones son la base sobre la que se monta todo el trabajo SEO
posterior, así que cuanto antes esté ejecutado, antes empezamos a recuperar autoridad y
posicionamiento. Cualquier duda, escríbenos.