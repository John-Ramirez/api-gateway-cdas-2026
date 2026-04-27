# API CDAS - Control de Emisiones y Calidad del Aire

API REST desarrollada en Laravel para la gestión de información de vehículos, sincronización de datos y procesamiento de información relacionada con emisiones y calidad del aire.

## 📋 Descripción

La API CDAS es una solución completa para la gestión de datos relacionados con el control de emisiones vehiculares. Proporciona endpoints para:

- Gestión de vehículos y sus datos de emisiones
- Autenticación OAuth 2.0 segura
- Sincronización de datos con sistemas externos (BlueSky)
- Procesamiento asíncrono de grandes volúmenes de datos
- Gestión de usuarios y permisos

## 🚀 Inicio Rápido

### Obtener Token de Acceso

```bash
POST https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials&client_id=TU_CLIENT_ID&client_secret=TU_CLIENT_SECRET
```

### Ejemplo de Uso

```bash
# Obtener token
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials&client_id=12&client_secret=TU_SECRET"

# Usar token para gestionar vehículo
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/gestionarVehiculo" \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data": [{"vin": "ABC123", "placa": "XYZ789", ...}]}'
```

## 📚 Documentación

Toda la documentación técnica está disponible en la carpeta [`docs/`](./docs/):

- **[Documentación Principal](./docs/README.md)** - Índice completo de documentación
- **[Stack Tecnológico](./docs/stack-tecnologico.md)** - Tecnologías y herramientas utilizadas
- **[Funcionamiento de la API](./docs/funcionamiento-api.md)** - Arquitectura y funcionamiento
- **[Endpoints](./docs/endpoints.md)** - Documentación completa de todos los endpoints
- **[Autenticación](./docs/autenticacion.md)** - Sistema OAuth 2.0 y gestión de tokens
- **[Estructura del Proyecto](./docs/estructura-proyecto.md)** - Organización de archivos y directorios
- **[Instalación y Configuración](./docs/instalacion-configuracion.md)** - Guía de instalación

### Reportes

- **[Estado del Servidor](./docs/reportes/estado-servidor.md)** - Estado actual del servidor y servicios
- **[Resumen Ejecutivo](./docs/reportes/resumen-ejecutivo.md)** - Resumen del proyecto y estadísticas
- **[Reporte de Actividades](./docs/reportes/reporte-actividades.md)** - Historial de desarrollo

## 🛠️ Tecnologías

- **Framework:** Laravel 12.37.0
- **PHP:** 8.4.14
- **Base de Datos:** PostgreSQL
- **Autenticación:** OAuth 2.0 (Laravel Passport 13.4)
- **Procesamiento Asíncrono:** Laravel Queue (Database Driver)
- **Servidor Web:** Apache 2.4

## 📦 Requisitos

- PHP 8.4+
- Composer 2.7+
- PostgreSQL
- Apache 2.4+ con mod_rewrite
- PHP-FPM 8.4

## 🔧 Instalación

Ver la guía completa de instalación en [Instalación y Configuración](./docs/instalacion-configuracion.md).

### Pasos Básicos

```bash
# Instalar dependencias
composer install --no-dev --optimize-autoloader

# Configurar entorno
cp .env.example .env
php artisan key:generate

# Configurar base de datos en .env
# ...

# Ejecutar migraciones
php artisan migrate

# Generar claves OAuth
php artisan passport:keys --force

# Configurar permisos
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

## 🔐 Autenticación

La API utiliza OAuth 2.0 con Laravel Passport. Todos los endpoints protegidos requieren un token Bearer válido.

Para más información, consulta la [documentación de autenticación](./docs/autenticacion.md).

## 📡 Endpoints Principales

### Autenticación
- `POST /api/oauth/token` - Obtener token de acceso

### Gestión de Vehículos
- `POST /api/gestionarVehiculo` - Gestionar datos de vehículos
- `POST /api/tablaVehiculos` - Obtener tabla de vehículos

### Sincronización (BlueSky - Solo client_id 5)
- `POST /api/sincronizarMarcas` - Sincronizar marcas
- `POST /api/sincronizarLineas` - Sincronizar líneas
- `POST /api/sincronizarClases` - Sincronizar clases
- Y 25+ endpoints adicionales de sincronización

Ver la [documentación completa de endpoints](./docs/endpoints.md) para más detalles.

## 🔄 Procesamiento Asíncrono

La API utiliza colas de Laravel para procesamiento asíncrono de trabajos pesados:

- **Cola `vehiculos`:** Procesamiento de vehículos
- **Cola `errores`:** Guardado de errores
- **Cola `default`:** Trabajos generales

El queue worker debe estar corriendo:

```bash
php artisan queue:work database --queue=vehiculos,errores,default
```

## 📊 Estructura del Proyecto

```
api-cdas/
├── app/                    # Código fuente
│   ├── Http/Controllers/   # Controladores
│   ├── Models/             # Modelos Eloquent
│   ├── Jobs/               # Jobs asíncronos
│   └── Traits/             # Traits reutilizables
├── config/                 # Configuraciones
├── database/               # Migraciones
├── docs/                   # Documentación
├── routes/                 # Rutas
└── storage/               # Almacenamiento y logs
```

Ver [Estructura del Proyecto](./docs/estructura-proyecto.md) para más detalles.

## 🧪 Comandos Útiles

### Gestión de Tokens

```bash
# Listar tokens activos
php artisan app:listar-tokens-activos

# Reiniciar tokens
php artisan app:reiniciar-tokens

# Limpiar tokens viejos
php artisan app:limpiar-tokens-viejos --dias=30
```

### Colas

```bash
# Ver trabajos pendientes
php artisan queue:monitor database:vehiculos,database:errores,database:default

# Ver trabajos fallidos
php artisan queue:failed

# Reintentar trabajos fallidos
php artisan queue:retry all
```

## 📝 Logs

Los logs se encuentran en `storage/logs/`:

- `laravel-YYYY-MM-DD.log` - Logs generales de Laravel
- `queue-worker.log` - Logs del queue worker

## 🔒 Seguridad

- Autenticación OAuth 2.0 con tokens JWT
- Validación exhaustiva de datos de entrada
- Protección contra inyección SQL (Eloquent ORM)
- Revocación automática de tokens anteriores
- Logging y auditoría de operaciones

## 📄 Licencia

Este proyecto está bajo la licencia MIT.

## 🤝 Contribuir

Para contribuir al proyecto:

1. Crear una rama desde `master`
2. Realizar cambios
3. Crear un pull request con descripción detallada

## 📞 Soporte

Para soporte técnico o consultas, contactar al equipo de desarrollo.

---

**Última actualización:** Febrero 2026
