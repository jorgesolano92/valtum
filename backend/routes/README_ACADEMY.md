# Módulo de Academia - Backend

Este módulo contiene todas las rutas y controladores relacionados con la Academia de Oportunalia.

## Estructura del Módulo

Las rutas están organizadas en `routes/academy.php` e incluyen:

- **Admin Routes**: Gestión de estudiantes, cursos y pagos para administradores
- **Public Routes**: Listado público de cursos y tags
- **Authenticated Routes**: Rutas para estudiantes autenticados (mis cursos, progreso, etc.)
- **Auth Routes**: Registro y autenticación de estudiantes de academia

## Cómo Desactivar el Módulo

Para desactivar completamente el módulo de Academia en el backend:

### 1. Comentar la inclusión en `api.php`

En `routes/api.php`, comenta esta línea (aproximadamente línea 216):

```php
// require __DIR__.'/academy.php';
```

### 2. (Opcional) Comentar Migraciones

Si deseas evitar que las migraciones se ejecuten, puedes renombrar o eliminar los archivos de migración en `database/migrations/`:

- `*_create_academy_students_table.php`
- `*_create_academy_courses_table.php`
- `*_create_academy_course_tags_table.php`
- `*_create_academy_student_courses_table.php`
- `*_create_academy_course_views_table.php`
- `*_create_academy_payments_table.php`
- `*_create_academy_course_materials_table.php`
- `*_add_requires_academy_course_id_to_auctions_table.php`

### 3. (Opcional) Eliminar Archivos

Si deseas eliminar completamente el código del módulo:

- `routes/academy.php`
- `app/Http/Controllers/Academy/` (toda la carpeta)
- `app/Http/Controllers/Admin/Academy*Controller.php`
- `app/Models/Academy*.php`
- `database/migrations/*_academy*.php`

## Re-activación

Para reactivar el módulo, simplemente descomenta la línea en `api.php`:

```php
require __DIR__.'/academy.php';
```

## Funcionalidades del Módulo

### Materiales de Apoyo para Cursos

Los cursos pueden tener archivos de material de apoyo asociados (PDF, Word, imágenes, texto, etc.). 

**Rutas de Administración:**
- `POST /admin/academy/courses/{id}/materials` - Subir un archivo de material
- `POST /admin/academy/courses/{courseId}/materials/{materialId}` - Actualizar información de un material
- `DELETE /admin/academy/courses/{courseId}/materials/{materialId}` - Eliminar un material

**Formato de subida:**
- Campo `file`: Archivo a subir (máximo 50MB)
- Campo `display_name` (opcional): Nombre personalizado para mostrar
- Campo `description` (opcional): Descripción del material
- Campo `order` (opcional): Orden de visualización

Los materiales se almacenan en `public/academy/materials/` y están disponibles públicamente a través de la API.

**En el Frontend:**
Los materiales se incluyen automáticamente en la respuesta de `GET /academy/course/{id}` dentro del array `materials`.

## Nota sobre Middleware

El módulo utiliza los siguientes guards de autenticación:

- `auth:academy_api` - Para estudiantes de academia autenticados
- `adminRequired` - Para rutas de administración

Asegúrate de que estos estén configurados en `config/auth.php` si decides reactivar el módulo.

