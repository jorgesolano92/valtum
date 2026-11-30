# Sistema de Envío Automático de Correos - Propiedades Recomendadas

## 📋 Resumen General

Sistema automatizado que envía correos electrónicos a usuarios registrados con propiedades que coinciden con sus preferencias. El sistema procesa usuarios en lotes pequeños, utiliza colas para el envío asíncrono y mantiene un registro completo de todos los correos enviados.

---

## 🏗️ Arquitectura del Sistema

### Componentes Principales

1. **Comando Programado** (`SendAuctionsMonthlyCommand`)
2. **Job en Cola** (`SendRecommendedPropertiesEmail`)
3. **Clase Mailable** (`RecommendedProperties`)
4. **Plantilla de Correo** (`recommended-properties.blade.php`)
5. **Modelo de Registro** (`PropertyEmailLog`)
6. **Tabla de Base de Datos** (`property_email_logs`)

---

## 🔄 Flujo de Funcionamiento

```
┌─────────────────────────────────────────────────────────────┐
│  1. PROGRAMACIÓN AUTOMÁTICA (Kernel.php)                    │
│     - Se ejecuta mensualmente                               │
│     - Configurable: diario, semanal, mensual                │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│  2. COMANDO PRINCIPAL (SendAuctionsMonthlyCommand)          │
│     - Selecciona usuarios con notificaciones activas        │
│     - Procesa en lotes de 5 usuarios                        │
│     - Filtra propiedades según preferencias                 │
│     - Verifica que no se hayan enviado antes                │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│  3. REGISTRO INICIAL (PropertyEmailLog)                     │
│     - Crea registros con status 'pending'                   │
│     - Evita duplicados con índice único                     │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│  4. COLA DE TRABAJOS (SendRecommendedPropertiesEmail)       │
│     - Procesa envíos de forma asíncrona                     │
│     - No bloquea el comando principal                       │
│     - Permite reintentos automáticos                        │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│  5. ENVÍO DE CORREO (RecommendedProperties)                 │
│     - Prepara datos de propiedades                          │
│     - Renderiza plantilla HTML                              │
│     - Envía correo al usuario                               │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│  6. REGISTRO FINAL (PropertyEmailLog)                       │
│     - Actualiza status a 'sent' o 'failed'                  │
│     - Guarda fecha de envío                                 │
│     - Registra errores si los hay                           │
└─────────────────────────────────────────────────────────────┘
```

---

## 📁 Estructura de Archivos

### Backend

```
backend/
├── app/
│   ├── Console/
│   │   ├── Commands/
│   │   │   └── SendAuctionsMonthlyCommand.php    # Comando principal
│   │   └── Kernel.php                            # Programación
│   ├── Jobs/
│   │   └── SendRecommendedPropertiesEmail.php    # Job en cola
│   ├── Mail/
│   │   └── RecommendedProperties.php            # Clase Mailable
│   └── Models/
│       └── PropertyEmailLog.php                  # Modelo de registro
├── database/
│   └── migrations/
│       └── 2024_12_19_000000_create_property_email_logs_table.php
└── resources/
    └── views/
        └── emails/
            └── recommended-properties.blade.php   # Plantilla HTML
```

---

## ⚙️ Configuración

### Programación (Kernel.php)

```php
$schedule->command('news:auctions')->monthly();
```

**Opciones disponibles:**
- `->daily()` - Diario
- `->weekly()` - Semanal
- `->monthly()` - Mensual
- `->hourly()` - Cada hora
- `->cron('0 0 * * *')` - Personalizado

### Tamaño de Lote

En `SendAuctionsMonthlyCommand.php`:
```php
protected $batchSize = 5; // Usuarios por lote
```

### Pausa entre Lotes

```php
sleep(2); // Segundos de espera entre lotes
```

---

## 🎯 Criterios de Filtrado

### Usuarios Seleccionados

- ✅ Usuario no eliminado (`deleted_at IS NULL`)
- ✅ Notificaciones activas (`notification_news = 1`)
- ✅ Tiene preferencias guardadas (`interests IS NOT NULL`)

### Propiedades Filtradas

#### 1. Estado de Subasta
- Estado: `SOON` (7) o `ONGOING` (1)
- Fecha inicio: `start_date <= ahora`
- Fecha fin: `end_date >= ahora`

#### 2. Ubicación (Provincias)
- Si el usuario tiene provincias seleccionadas: solo esas
- Si no tiene: todas las provincias

#### 3. Tipo de Propiedad
- `activos = 0`: Todos los tipos
- `activos = 1`: Solo Subastas
- `activos = 2`: Solo Venta Directa
- `activos = 3`: Solo Cesión de Remate

#### 4. Presupuesto (Rango)
- **`presupuesto`**: Precio mínimo
- **`presupuesto1`**: Precio máximo
- Filtra propiedades donde: `presupuesto <= start_price <= presupuesto1`
- Ejemplo: Si `presupuesto = 1000` y `presupuesto1 = 10000`, solo se mostrarán propiedades entre 1.000€ y 10.000€

#### 5. Límite
- Máximo 10 propiedades por correo
- Ordenadas por fecha de inicio (más antiguas primero)

---

## 📊 Base de Datos

### Tabla: `property_email_logs`

```sql
CREATE TABLE property_email_logs (
    id BIGINT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    auction_id BIGINT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    UNIQUE KEY (user_id, auction_id),
    INDEX idx_user_id (user_id),
    INDEX idx_auction_id (auction_id),
    INDEX idx_status (status),
    INDEX idx_sent_at (sent_at),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE
);
```

### Estados

- **`pending`**: Registrado pero aún no enviado
- **`sent`**: Enviado correctamente
- **`failed`**: Error al enviar

---

## 🔍 Prevención de Duplicados

El sistema evita enviar la misma propiedad dos veces al mismo usuario mediante:

1. **Índice único** en la tabla: `(user_id, auction_id)`
2. **Verificación antes de encolar**: Consulta si ya existe registro con `status = 'sent'`
3. **Registro previo**: Crea registro con `status = 'pending'` antes de encolar

---

## 📧 Plantilla de Correo

### Ubicación
`resources/views/emails/recommended-properties.blade.php`

### Contenido
- Título personalizado con nombre del usuario
- Lista de propiedades (máximo 10)
- Para cada propiedad:
  - Imagen
  - Título
  - Tipo (Subasta/Venta Directa/Cesión)
  - Precio inicial
  - Tasación (si aplica)
  - Última puja (si es subasta)
  - Botón "Ver propiedad"

### Personalización
La plantilla es fácilmente modificable para ajustar el diseño cuando esté listo.

---

## 🚀 Ejecución Manual

### Ejecutar el comando manualmente

```bash
php artisan news:auctions
```

### Ver logs en tiempo real

```bash
php artisan queue:work
```

### Procesar trabajos fallidos

```bash
php artisan queue:retry all
```

---

## 📈 Monitoreo y Consultas

### Ver correos enviados a un usuario

```php
PropertyEmailLog::where('user_id', $userId)
    ->where('status', 'sent')
    ->with('auction')
    ->get();
```

### Ver a quién se envió una propiedad

```php
PropertyEmailLog::where('auction_id', $auctionId)
    ->where('status', 'sent')
    ->with('user')
    ->get();
```

### Ver correos fallidos

```php
PropertyEmailLog::where('status', 'failed')
    ->with(['user', 'auction'])
    ->get();
```

### Estadísticas

```php
// Total de correos enviados
PropertyEmailLog::where('status', 'sent')->count();

// Correos pendientes
PropertyEmailLog::where('status', 'pending')->count();

// Correos fallidos
PropertyEmailLog::where('status', 'failed')->count();
```

---

## ⚠️ Manejo de Errores

### En el Job

1. **Captura excepciones** durante el envío
2. **Registra error** en `property_email_logs` con `status = 'failed'`
3. **Guarda mensaje de error** en `error_message`
4. **Re-lanza excepción** para que Laravel maneje reintentos

### Reintentos Automáticos

Laravel reintenta trabajos fallidos automáticamente según la configuración de cola.

---

## 🔧 Configuración de Cola

### Verificar configuración

Archivo: `config/queue.php`

```php
'default' => env('QUEUE_CONNECTION', 'sync'),
```

### Opciones

- **`sync`**: Síncrono (para desarrollo)
- **`database`**: Base de datos (recomendado)
- **`redis`**: Redis (mejor rendimiento)
- **`sqs`**: Amazon SQS

### Migrar tabla de trabajos (si usa database)

```bash
php artisan queue:table
php artisan migrate
```

---

## 📝 Preferencias de Usuario

### Estructura JSON en `users.interests`

```json
{
    "ubicacion": [1, 2, 3],        // IDs de provincias
    "inversion": "0",               // 0 = Inversión, 1 = Residencia propia
    "presupuesto": 1000,            // Presupuesto MÍNIMO
    "presupuesto1": 10000,          // Presupuesto MÁXIMO
    "activos": "1"                  // 0 = Todos, 1 = Subasta, 2 = Venta directa, 3 = Cesión
}
```

**Nota importante**: El sistema filtra propiedades cuyo `start_price` esté dentro del rango `[presupuesto, presupuesto1]`. Por ejemplo, si `presupuesto = 1000` y `presupuesto1 = 10000`, solo se mostrarán propiedades con precio entre 1.000€ y 10.000€ (inclusive).

---

## 🎨 Personalización

### Cambiar frecuencia de envío

Editar `app/Console/Kernel.php`:
```php
$schedule->command('news:auctions')->daily(); // o weekly(), monthly(), etc.
```

### Cambiar tamaño de lote

Editar `app/Console/Commands/SendAuctionsMonthlyCommand.php`:
```php
protected $batchSize = 10; // Aumentar o disminuir según necesidad
```

### Cambiar pausa entre lotes

Editar `app/Console/Commands/SendAuctionsMonthlyCommand.php`:
```php
sleep(5); // Aumentar o disminuir segundos
```

### Modificar plantilla de correo

Editar `resources/views/emails/recommended-properties.blade.php`

---

## ✅ Checklist de Implementación

- [x] Migración de base de datos creada
- [x] Modelo PropertyEmailLog creado
- [x] Comando principal implementado
- [x] Job en cola implementado
- [x] Clase Mailable creada
- [x] Plantilla de correo creada
- [x] Sistema de registro implementado
- [x] Prevención de duplicados implementada
- [x] Manejo de errores implementado
- [x] Ejecutar migración: `php artisan migrate`
- [ ] Configurar cola en producción
- [ ] Probar envío de correos de prueba
- [ ] Personalizar diseño de plantilla

---

## 🔐 Seguridad

- ✅ Respeta preferencias de notificación del usuario
- ✅ Solo procesa usuarios activos (no eliminados)
- ✅ Valida datos antes de enviar
- ✅ Maneja errores sin exponer información sensible

---

## 📞 Soporte

Para modificar o extender el sistema:

1. **Frecuencia**: Modificar `Kernel.php`
2. **Filtros**: Modificar `getMatchingAuctions()` en el comando
3. **Diseño correo**: Modificar `recommended-properties.blade.php`
4. **Lógica de envío**: Modificar `SendRecommendedPropertiesEmail.php`

---

## 📅 Versión

**Fecha de creación**: Diciembre 2024  
**Última actualización**: Diciembre 2024  
**Versión**: 1.0

---

## 📌 Notas Importantes

1. El sistema procesa en lotes pequeños para no sobrecargar el servidor
2. Los correos se envían de forma asíncrona usando colas
3. Se mantiene un registro completo de todos los envíos
4. El sistema evita duplicados automáticamente
5. La plantilla de correo es fácilmente personalizable

---

**Fin del documento**

