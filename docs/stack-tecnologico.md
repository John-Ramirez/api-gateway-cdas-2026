# Stack Tecnológico - API CDAS

## 📋 Resumen

Este documento describe todas las tecnologías, frameworks, librerías y herramientas utilizadas en el proyecto API CDAS.

---

## 🖥️ Backend

### Framework Principal

- **Laravel 12.37.0**
  - Framework PHP moderno y robusto
  - Arquitectura MVC
  - ORM Eloquent para base de datos
  - Sistema de rutas y middleware
  - Sistema de colas para procesamiento asíncrono

### Lenguaje de Programación

- **PHP 8.4.14**
  - Versión más reciente de PHP
  - Soporte para tipos estáticos
  - Mejoras de rendimiento
  - Características modernas del lenguaje

### Gestor de Dependencias

- **Composer 2.7.1**
  - Gestión de dependencias PHP
  - Autoloading PSR-4
  - Scripts personalizados

---

## 🔐 Autenticación y Seguridad

### OAuth 2.0

- **Laravel Passport 13.4**
  - Implementación completa de OAuth 2.0
  - Generación y validación de tokens JWT
  - Gestión de clientes OAuth
  - Tokens de acceso y refresh tokens
  - Grant types: `client_credentials`, `password`

### Características de Seguridad

- Validación de tokens Bearer
- Middleware de autenticación personalizado
- Revocación automática de tokens anteriores
- Encriptación de datos sensibles

---

## 🗄️ Base de Datos

### Sistema de Base de Datos

- **PostgreSQL**
  - Base de datos relacional robusta
  - Soporte para múltiples esquemas
  - Transacciones ACID
  - Índices optimizados para rendimiento

### Conexiones Configuradas

1. **`api_users`**
   - Esquema: `sda_gateway_pruebas`
   - Propósito: Gestión de usuarios y autenticación OAuth
   - Tablas principales:
     - `oauth_clients`
     - `oauth_access_tokens`
     - `oauth_refresh_tokens`
     - `users`

2. **`data_storage`**
   - Esquema: `fuentes_moviles_pruebas`
   - Propósito: Almacenamiento de datos de vehículos y emisiones
   - Tablas principales:
     - `vehiculos`
     - `vehiculos_errores`
     - `conf_marcas`, `conf_lineas`, `conf_clases`
     - `conf_tipos_combustible`, `conf_tipos_servicio`
     - Y múltiples tablas de catálogos

### ORM

- **Eloquent ORM**
  - Modelos con relaciones
  - Consultas optimizadas
  - Migraciones de base de datos
  - Seeders para datos iniciales

---

## 🔄 Procesamiento Asíncrono

### Sistema de Colas

- **Laravel Queue (Database Driver)**
  - Procesamiento asíncrono de trabajos
  - Colas múltiples: `vehiculos`, `errores`, `default`
  - Reintentos automáticos (máximo 3 intentos)
  - Timeout configurable (300 segundos)

### Jobs Implementados

1. **`ProcesarVehiculosJob`**
   - Procesamiento asíncrono de vehículos
   - Validación y almacenamiento
   - Manejo de errores

2. **`GuardarErrorJob`**
   - Guardado asíncrono de errores
   - Compresión gzip para almacenamiento eficiente
   - Logging de errores

---

## 🌐 Servidor Web

### Servidor HTTP

- **Apache HTTP Server**
  - VirtualHost configurado
  - Mod_rewrite habilitado
  - DocumentRoot: `/var/www/html/api-cdas/public`
  - Configuración de logs personalizada

### PHP-FPM

- **PHP-FPM 8.4**
  - Procesamiento de solicitudes PHP
  - Pool de workers configurado
  - 9 procesos worker activos
  - Gestión de memoria optimizada

---

## 🛠️ Herramientas de Desarrollo

### Testing

- **PHPUnit 11.5.3**
  - Framework de pruebas unitarias
  - Pruebas de integración
  - Cobertura de código

- **Mockery 1.6**
  - Mocking de objetos para pruebas
  - Simulación de dependencias

### Code Quality

- **Laravel Pint 1.24**
  - Formateo automático de código
  - Estándares PSR-12
  - Integración con PHP CS Fixer

- **Laravel Pail 1.2.2**
  - Visualización de logs en tiempo real
  - Monitoreo de aplicación

### Desarrollo Local

- **Laravel Sail 1.41**
  - Entorno Docker para desarrollo
  - Contenedores preconfigurados
  - Facilita desarrollo local

---

## 📦 Dependencias Principales

### Producción

```json
{
  "laravel/framework": "^12.0",
  "laravel/passport": "^13.4",
  "laravel/tinker": "^2.10.1"
}
```

### Desarrollo

```json
{
  "fakerphp/faker": "^1.23",
  "laravel/pail": "^1.2.2",
  "laravel/pint": "^1.24",
  "laravel/sail": "^1.41",
  "mockery/mockery": "^1.6",
  "nunomaduro/collision": "^8.6",
  "phpunit/phpunit": "^11.5.3"
}
```

---

## 🔧 Configuración y Variables de Entorno

### Archivos de Configuración Principales

- `.env` - Variables de entorno
- `config/auth.php` - Configuración de autenticación
- `config/passport.php` - Configuración de OAuth
- `config/database.php` - Configuración de base de datos
- `config/queue.php` - Configuración de colas
- `config/logging.php` - Configuración de logs

### Variables de Entorno Importantes

```env
APP_NAME=API CDAS
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public

DB_CONNECTION=pgsql
DB_HOST=192.168.175.67
DB_PORT=5432
DB_DATABASE=sda
DB_USERNAME=postgres

QUEUE_CONNECTION=database
```

---

## 📊 Logging y Monitoreo

### Sistema de Logs

- **Laravel Logging (Stack/Daily)**
  - Logs diarios rotativos
  - Múltiples canales de logging
  - Archivos en `storage/logs/`
  - Logs separados por tipo:
    - `laravel-YYYY-MM-DD.log` - Logs generales
    - `queue-worker.log` - Logs del worker de colas

### Monitoreo

- Logs de Apache
- Logs de PHP-FPM
- Logs de Laravel
- Monitoreo de colas

---

## 🚀 Comandos Artisan Personalizados

### Gestión de Tokens OAuth

- `php artisan app:listar-tokens-activos` - Lista tokens activos
- `php artisan app:reiniciar-tokens` - Revoca todos los tokens
- `php artisan app:limpiar-tokens-viejos` - Limpia tokens antiguos

### Verificación

- `php artisan app:verificar-guardado-vehiculos` - Verifica guardado de vehículos

---

## 📈 Optimizaciones Implementadas

### Rendimiento

- Cache de configuración
- Cache de vistas
- Índices de base de datos optimizados
- Reducción de consultas N+1
- Caché de validaciones

### Escalabilidad

- Procesamiento asíncrono con colas
- Workers configurables
- Timeouts optimizados
- Gestión eficiente de memoria

---

## 🔄 Versionado y Control

### Control de Versiones

- **Git**
  - Repositorio versionado
  - Commits semánticos
  - Ramas de desarrollo

### Convenciones

- Commits con prefijos: `feat`, `fix`, `perf`, `refactor`, `docs`, `chore`
- Estructura de código PSR-12
- Documentación en Markdown

---

## 🌍 Entorno de Producción

### Servidor

- **Ubuntu Linux**
- **Apache 2.4**
- **PHP-FPM 8.4**
- **PostgreSQL** (remoto en 192.168.175.67)

### Configuración del Servidor

- Uptime: 44+ días
- Memoria: 3.8 GB total
- Disco: 60 GB total
- Load Average: Moderado

---

## 📚 Recursos y Documentación

### Documentación Oficial

- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Passport](https://laravel.com/docs/passport)
- [PHP Documentation](https://www.php.net/docs.php)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)

### Estándares

- PSR-4 Autoloading
- PSR-12 Coding Style
- OAuth 2.0 Specification

---

**Última actualización:** Febrero 2026
