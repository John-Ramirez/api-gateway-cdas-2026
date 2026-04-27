# Estructura del Proyecto - API CDAS

## 📋 Descripción General

Este documento describe la organización y estructura de directorios del proyecto API CDAS.

---

## 📁 Estructura de Directorios

```
api-cdas/
├── app/                          # Código fuente de la aplicación
│   ├── Console/
│   │   └── Commands/            # Comandos Artisan personalizados
│   │       ├── ListarTokensActivos.php
│   │       ├── ReiniciarTokens.php
│   │       ├── LimpiarTokensViejos.php
│   │       └── VerificarGuardadoVehiculos.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/             # Controladores de la API
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── VehiculoController.php
│   │   │   │   ├── SincronizacionController.php
│   │   │   │   ├── UsuarioController.php
│   │   │   │   └── DataController.php
│   │   │   └── Controller.php   # Controlador base
│   │   ├── Middleware/          # Middleware personalizado
│   │   │   └── SkipPassportAuth.php
│   │   └── Requests/            # Form Requests (Validación)
│   │       ├── GestionVehiculoRequest.php
│   │       ├── GestionarVehiculoRequest.php
│   │       └── StoreDataRequest.php
│   ├── Jobs/                    # Jobs para procesamiento asíncrono
│   │   ├── ProcesarVehiculosJob.php
│   │   └── GuardarErrorJob.php
│   ├── Models/                  # Modelos Eloquent
│   │   ├── Vehiculo.php         # Modelo principal de vehículos
│   │   ├── VehiculoError.php    # Errores de vehículos
│   │   ├── User.php             # Usuarios (api_users)
│   │   ├── UserDataStorage.php  # Usuarios (data_storage)
│   │   ├── DataRecord.php       # Registros de datos
│   │   ├── Personal.php         # Personal
│   │   ├── Role.php             # Roles
│   │   ├── ModelHasRole.php     # Relación roles-usuarios
│   │   ├── ListaCda.php         # CDAs
│   │   ├── UsuariosExternos.php
│   │   ├── Marca.php            # Catálogos
│   │   ├── Linea.php
│   │   ├── Clase.php
│   │   ├── TipoCombustible.php
│   │   ├── TipoServicio.php
│   │   ├── TipoDocumento.php
│   │   ├── ModoTransporte.php
│   │   ├── Diccionario.php
│   │   ├── Equipo.php
│   │   ├── TipoEquipo.php
│   │   ├── MarcaEquipo.php
│   │   ├── ModeloEquipo.php
│   │   ├── Cda.php
│   │   ├── Sede.php
│   │   ├── Ubicacion.php
│   │   ├── Unidad.php
│   │   ├── TipoUnidad.php
│   │   ├── Variable.php
│   │   ├── LimiteLegal.php
│   │   ├── LimiteLegalVariable.php
│   │   ├── Visita.php
│   │   ├── VisitaDetalle.php
│   │   ├── VisitaPersonal.php
│   │   ├── VisitaLote.php
│   │   └── VisitaLoteVin.php
│   ├── Providers/              # Service Providers
│   │   ├── AppServiceProvider.php
│   │   └── PassportServiceProvider.php
│   ├── Rules/                   # Reglas de validación personalizadas
│   │   └── MultipleDateFormats.php
│   └── Traits/                  # Traits reutilizables
│       └── GestionVehiculo.php  # Lógica de gestión de vehículos (2,291 líneas)
├── bootstrap/                   # Archivos de bootstrap
│   ├── app.php                 # Aplicación principal
│   └── cache/                  # Cache de bootstrap
├── config/                     # Archivos de configuración
│   ├── app.php                 # Configuración principal
│   ├── auth.php                # Autenticación
│   ├── cache.php               # Sistema de caché
│   ├── database.php            # Base de datos
│   ├── filesystems.php         # Sistema de archivos
│   ├── logging.php             # Sistema de logs
│   ├── mail.php                # Correo electrónico
│   ├── passport.php            # OAuth Passport
│   ├── queue.php               # Sistema de colas
│   ├── services.php            # Servicios externos
│   └── session.php            # Sesiones
├── database/
│   ├── migrations/             # Migraciones de base de datos
│   │   ├── 2024_*_create_users_table.php
│   │   ├── 2024_*_create_cache_table.php
│   │   ├── 2024_*_create_jobs_table.php
│   │   ├── 2024_*_create_data_records_table.php
│   │   ├── 2024_*_create_oauth_*_tables.php
│   │   └── 2024_*_create_vehiculos_errores_table.php
│   └── seeders/               # Seeders (si existen)
├── docs/                       # Documentación del proyecto
│   ├── README.md
│   ├── stack-tecnologico.md
│   ├── funcionamiento-api.md
│   ├── endpoints.md
│   ├── autenticacion.md
│   ├── estructura-proyecto.md
│   ├── instalacion-configuracion.md
│   └── reportes/
│       ├── estado-servidor.md
│       ├── resumen-ejecutivo.md
│       └── reporte-actividades.md
├── public/                     # Directorio público (DocumentRoot)
│   ├── index.php              # Punto de entrada
│   ├── .htaccess              # Configuración Apache
│   └── storage/               # Enlace simbólico a storage/app/public
├── resources/
│   ├── lang/                  # Traducciones
│   │   └── es/
│   │       └── app.php       # Traducciones en español (2,196 líneas)
│   └── views/                # Vistas Blade
│       └── welcome.blade.php # Página de bienvenida
├── routes/                    # Rutas de la aplicación
│   ├── api.php               # Rutas de la API (99 rutas)
│   └── web.php               # Rutas web (52 rutas)
├── storage/                   # Almacenamiento
│   ├── app/                  # Archivos de la aplicación
│   │   ├── public/          # Archivos públicos
│   │   └── ...
│   ├── framework/           # Archivos del framework
│   │   ├── cache/          # Cache
│   │   ├── sessions/        # Sesiones
│   │   └── views/          # Vistas compiladas
│   ├── logs/               # Logs de la aplicación
│   │   ├── laravel-YYYY-MM-DD.log
│   │   └── queue-worker.log
│   └── oauth-private.key   # Clave privada OAuth
│   └── oauth-public.key     # Clave pública OAuth
├── tests/                    # Pruebas
│   ├── Feature/            # Pruebas de características
│   └── Unit/               # Pruebas unitarias
├── .env                      # Variables de entorno (no versionado)
├── .env.example             # Ejemplo de variables de entorno
├── .gitignore              # Archivos ignorados por Git
├── composer.json            # Dependencias PHP
├── composer.lock            # Lock de dependencias PHP
├── package.json             # Dependencias Node.js
├── phpunit.xml             # Configuración PHPUnit
├── vite.config.js          # Configuración Vite
├── queue-worker.service     # Servicio systemd para queue worker
└── start-queue-worker.sh    # Script de inicio del queue worker
```

---

## 🎯 Componentes Principales

### Controladores (`app/Http/Controllers/Api/`)

#### AuthController
- **Propósito:** Gestión de autenticación OAuth 2.0
- **Métodos:** `token()`
- **Líneas:** ~435 líneas

#### VehiculoController
- **Propósito:** Gestión de vehículos
- **Métodos:** `gestionar()`, `tablaVehiculos()`
- **Trait usado:** `GestionVehiculo`
- **Líneas:** ~799 líneas

#### SincronizacionController
- **Propósito:** Sincronización de datos para BlueSky
- **Restricción:** Solo `client_id = 5`
- **Métodos:** 30+ métodos de sincronización
- **Líneas:** ~1,997 líneas

#### UsuarioController
- **Propósito:** Gestión de usuarios
- **Métodos:** `sincronizarUsuarios()`, `sincronizarUsuariosPersonal()`
- **Líneas:** ~487 líneas

#### DataController
- **Propósito:** Gestión de datos generales
- **Métodos:** `store()`, `index()`
- **Líneas:** ~52 líneas

---

### Modelos (`app/Models/`)

#### Modelos Principales

- **Vehiculo** - Modelo principal de vehículos (559 líneas)
- **VehiculoError** - Errores de vehículos con compresión gzip
- **User** - Usuarios del sistema (conexión `api_users`)
- **UserDataStorage** - Usuarios del sistema (conexión `data_storage`)
- **DataRecord** - Registros de datos

#### Modelos de Catálogos

- **Marca, Linea, Clase** - Catálogos de vehículos
- **TipoCombustible, TipoServicio** - Tipos de vehículos
- **TipoDocumento** - Tipos de documento
- **ModoTransporte** - Modos de transporte
- **Diccionario** - Diccionarios

#### Modelos de Equipos

- **Equipo, TipoEquipo** - Equipos de medición
- **MarcaEquipo, ModeloEquipo** - Marcas y modelos de equipos

#### Modelos de Ubicaciones

- **Cda** - Centros de Diagnóstico Automotor
- **Sede** - Sedes
- **Ubicacion** - Ubicaciones

#### Modelos de Unidades y Variables

- **Unidad, TipoUnidad** - Unidades
- **Variable** - Variables
- **LimiteLegal, LimiteLegalVariable** - Límites legales

#### Modelos de Visitas

- **Visita** - Visitas
- **VisitaDetalle** - Detalles de visitas
- **VisitaPersonal** - Personal de visitas
- **VisitaLote, VisitaLoteVin** - Visitas en lote

#### Modelos de Usuarios y Roles

- **Personal** - Personal
- **Role, ModelHasRole** - Roles y permisos
- **UsuariosExternos** - Usuarios externos

---

### Jobs (`app/Jobs/`)

#### ProcesarVehiculosJob
- **Propósito:** Procesar vehículos de forma asíncrona
- **Cola:** `vehiculos`
- **Reintentos:** 3
- **Timeout:** 300 segundos

#### GuardarErrorJob
- **Propósito:** Guardar errores de forma asíncrona
- **Cola:** `errores`
- **Características:** Compresión gzip

---

### Traits (`app/Traits/`)

#### GestionVehiculo
- **Propósito:** Lógica reutilizable para gestión de vehículos
- **Tamaño:** 2,291 líneas
- **Funcionalidades:**
  - Validaciones complejas
  - Procesamiento de datos
  - Manejo de errores
  - Detección de duplicados
  - Transformación de datos

---

### Comandos Artisan (`app/Console/Commands/`)

#### ListarTokensActivos
- **Comando:** `php artisan app:listar-tokens-activos`
- **Propósito:** Lista tokens OAuth activos
- **Opciones:** `--client`, `--expired`, `--revoked`, `--limit`

#### ReiniciarTokens
- **Comando:** `php artisan app:reiniciar-tokens`
- **Propósito:** Revoca todos los tokens activos
- **Opciones:** `--confirm`, `--client`

#### LimpiarTokensViejos
- **Comando:** `php artisan app:limpiar-tokens-viejos`
- **Propósito:** Elimina tokens antiguos
- **Opciones:** `--dias`, `--solo-expirados`, `--confirm`, `--dry-run`

#### VerificarGuardadoVehiculos
- **Comando:** `php artisan app:verificar-guardado-vehiculos`
- **Propósito:** Verifica el guardado de vehículos

---

### Middleware (`app/Http/Middleware/`)

#### SkipPassportAuth
- **Propósito:** Middleware personalizado para evitar validación automática de Passport
- **Uso:** En la ruta `/gestionarVehiculo` para validación manual

---

### Requests (`app/Http/Requests/`)

#### GestionVehiculoRequest
- **Propósito:** Validación de datos de vehículos
- **Líneas:** ~77 líneas

#### GestionarVehiculoRequest
- **Propósito:** Validación adicional de vehículos
- **Líneas:** ~54 líneas

#### StoreDataRequest
- **Propósito:** Validación de datos generales
- **Líneas:** ~43 líneas

---

### Rutas (`routes/`)

#### api.php
- **Rutas:** 99 rutas
- **Grupos:**
  - Autenticación OAuth
  - Gestión de vehículos
  - Sincronización de usuarios
  - Sincronización BlueSky (30+ rutas)
  - Gestión de datos

#### web.php
- **Rutas:** 52 rutas
- **Propósito:** Rutas web (principalmente página de bienvenida)

---

### Configuración (`config/`)

#### Archivos Principales

- **app.php** - Configuración principal de la aplicación
- **auth.php** - Configuración de autenticación (Passport)
- **database.php** - Configuración de base de datos (múltiples conexiones)
- **passport.php** - Configuración de OAuth Passport
- **queue.php** - Configuración de colas
- **logging.php** - Configuración de logs

---

### Migraciones (`database/migrations/`)

#### Migraciones Principales

- Tabla de usuarios
- Tabla de caché
- Tabla de jobs
- Tabla de registros de datos
- Tablas OAuth (clients, access_tokens, refresh_tokens, etc.)
- Tabla de errores de vehículos

---

## 🔗 Conexiones de Base de Datos

### Conexión `api_users`
- **Esquema:** `sda_gateway_pruebas`
- **Uso:** Autenticación y usuarios
- **Tablas:** OAuth, usuarios

### Conexión `data_storage`
- **Esquema:** `fuentes_moviles_pruebas`
- **Uso:** Datos de negocio
- **Tablas:** Vehículos, catálogos, configuraciones

---

## 📊 Estadísticas

### Archivos Principales por Tamaño

1. **GestionVehiculo.php** - 2,291 líneas
2. **SincronizacionController.php** - 1,997 líneas
3. **app.php (lang/es/)** - 2,196 líneas
4. **VehiculoController.php** - 799 líneas
5. **Vehiculo.php** - 559 líneas
6. **UsuarioController.php** - 487 líneas
7. **AuthController.php** - 435 líneas

### Distribución de Componentes

- **Controladores:** 5 controladores principales
- **Modelos:** 40+ modelos
- **Jobs:** 2 jobs asíncronos
- **Comandos:** 4 comandos Artisan
- **Rutas API:** 99 rutas
- **Rutas Web:** 52 rutas

---

## 🔄 Flujo de Datos

### Procesamiento de Vehículos

```
Request → VehiculoController@gestionar
    ↓
Validar token manualmente
    ↓
Usar Trait GestionVehiculo
    ↓
Validar datos
    ↓
Procesar (síncrono o asíncrono)
    ↓
    ├── Síncrono → Guardar directamente
    └── Asíncrono → Despachar ProcesarVehiculosJob
                        ↓
                    Queue Worker procesa
                        ↓
                    Guardar resultado
```

### Autenticación

```
Request → AuthController@token
    ↓
Validar credenciales
    ↓
Generar token JWT
    ↓
Revocar tokens anteriores
    ↓
Retornar token
```

---

## 📝 Convenciones

### Nomenclatura

- **Controladores:** PascalCase con sufijo `Controller` (ej: `VehiculoController`)
- **Modelos:** PascalCase singular (ej: `Vehiculo`)
- **Jobs:** PascalCase con sufijo `Job` (ej: `ProcesarVehiculosJob`)
- **Comandos:** PascalCase descriptivo (ej: `ListarTokensActivos`)
- **Rutas:** camelCase (ej: `gestionarVehiculo`)

### Estructura de Respuestas

Todas las respuestas de la API siguen un formato estándar:

```json
{
  "data": {
    "headers": {},
    "original": {
      "name": "...",
      "state": "...",
      "message": "...",
      "aErrores": [],
      "aRepetidos": []
    }
  }
}
```

---

**Última actualización:** Febrero 2026
