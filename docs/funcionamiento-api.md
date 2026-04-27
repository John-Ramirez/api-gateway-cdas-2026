# Funcionamiento de la API CDAS

> **¿Eres una sede de Centro de Diagnóstico Automotor (CDA)?** Esta página describe el funcionamiento técnico para **proveedores de software**. Si necesitas registrar o actualizar acceso en SIIFMO y ver cómo consultar información en la plataforma, consulta la **[Guía para sedes CDA](./sedes-cda-siifmo.md)**.  
> [Ver índice de documentación](./README.md)

## 📋 Descripción General

La API CDAS (Control de Emisiones y Calidad del Aire) es una API REST desarrollada en Laravel que permite gestionar información de vehículos, realizar sincronizaciones de datos y procesar información relacionada con emisiones y calidad del aire.

---

## 🏗️ Arquitectura

### Arquitectura General

```
Cliente HTTP
    ↓
Apache HTTP Server
    ↓
PHP-FPM
    ↓
Laravel Application
    ├── Middleware (Autenticación, Validación)
    ├── Controllers (Lógica de negocio)
    ├── Models (Acceso a datos)
    ├── Jobs (Procesamiento asíncrono)
    └── Traits (Lógica reutilizable)
    ↓
PostgreSQL Database
    ├── api_users (Autenticación)
    └── data_storage (Datos de negocio)
```

---

## 🔄 Flujo de Solicitud

### 1. Autenticación

```
Cliente → POST /api/oauth/token
    ↓
AuthController@token
    ↓
Validar credenciales (client_id, client_secret)
    ↓
Generar token JWT
    ↓
Revocar tokens anteriores del cliente
    ↓
Retornar token de acceso
```

### 2. Solicitud Protegida

```
Cliente → POST /api/gestionarVehiculo
    ↓
Header: Authorization: Bearer {token}
    ↓
Middleware: skip.passport.auth (validación manual)
    ↓
VehiculoController@gestionar
    ↓
Validar token manualmente
    ↓
Extraer client_id del token
    ↓
Procesar datos (síncrono o asíncrono)
    ↓
Retornar respuesta
```

---

## 🎯 Componentes Principales

### 1. Controladores

#### AuthController
- **Propósito:** Gestión de autenticación OAuth 2.0
- **Métodos principales:**
  - `token()` - Genera tokens de acceso
- **Grant Types soportados:**
  - `client_credentials` - Autenticación por cliente
  - `password` - Autenticación por usuario

#### VehiculoController
- **Propósito:** Gestión de vehículos
- **Métodos principales:**
  - `gestionar()` - Procesa datos de vehículos
  - `tablaVehiculos()` - Obtiene tabla de vehículos
- **Características:**
  - Validación manual de tokens
  - Procesamiento síncrono y asíncrono
  - Manejo de errores robusto

#### SincronizacionController
- **Propósito:** Sincronización de datos para BlueSky
- **Restricción:** Solo accesible para `client_id = 5`
- **Métodos principales:**
  - `sincronizarMarcas()` - Sincroniza marcas
  - `sincronizarLineas()` - Sincroniza líneas
  - `sincronizarClases()` - Sincroniza clases
  - Y 25+ métodos adicionales de sincronización

#### UsuarioController
- **Propósito:** Gestión de usuarios
- **Métodos principales:**
  - `sincronizarUsuarios()` - Sincroniza usuarios
  - `sincronizarUsuariosPersonal()` - Sincroniza personal

#### DataController
- **Propósito:** Gestión de datos generales
- **Métodos principales:**
  - `store()` - Almacena datos
  - `index()` - Lista datos

---

### 2. Traits

#### GestionVehiculo
- **Propósito:** Lógica reutilizable para gestión de vehículos
- **Tamaño:** ~2,291 líneas
- **Funcionalidades:**
  - Validaciones complejas
  - Procesamiento de datos
  - Manejo de errores
  - Detección de duplicados
  - Transformación de datos

---

### 3. Jobs (Procesamiento Asíncrono)

#### ProcesarVehiculosJob
- **Propósito:** Procesar vehículos de forma asíncrona
- **Cola:** `vehiculos`
- **Características:**
  - Reintentos automáticos (máximo 3)
  - Timeout: 300 segundos
  - Manejo de excepciones

#### GuardarErrorJob
- **Propósito:** Guardar errores de forma asíncrona
- **Cola:** `errores`
- **Características:**
  - Compresión gzip
  - Almacenamiento eficiente
  - Logging detallado

---

### 4. Modelos

#### Modelos Principales

- **Vehiculo** - Modelo principal de vehículos
- **VehiculoError** - Errores de vehículos
- **User** - Usuarios del sistema
- **DataRecord** - Registros de datos

#### Modelos de Catálogos

- **Marca, Linea, Clase** - Catálogos de vehículos
- **TipoCombustible, TipoServicio** - Tipos de vehículos
- **Equipo, TipoEquipo** - Equipos de medición
- **Cda, Sede, Ubicacion** - Ubicaciones
- Y 20+ modelos adicionales

---

## 🔐 Sistema de Autenticación

### OAuth 2.0 con Laravel Passport

#### Flujo de Autenticación

1. **Cliente solicita token:**
   ```http
   POST /api/oauth/token
   Content-Type: application/x-www-form-urlencoded
   
   grant_type=client_credentials&client_id=X&client_secret=Y
   ```

2. **Servidor valida credenciales:**
   - Verifica `client_id` y `client_secret`
   - Valida que el cliente existe y está activo

3. **Servidor genera token:**
   - Crea token JWT
   - Almacena en base de datos
   - Revoca tokens anteriores del mismo cliente

4. **Servidor retorna token:**
   ```json
   {
     "token_type": "Bearer",
     "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
     "expires_in": 7948800
   }
   ```

#### Validación de Tokens

- **En rutas protegidas estándar:** Middleware `auth:api` de Passport
- **En `/gestionarVehiculo`:** Validación manual del token
  - Decodificación del JWT
  - Verificación en base de datos
  - Validación de expiración
  - Verificación de revocación

---

## 📊 Procesamiento de Datos

### Procesamiento Síncrono

- **Cuándo se usa:** Para operaciones rápidas o cuando se requiere respuesta inmediata
- **Ejemplo:** Validaciones simples, consultas rápidas

### Procesamiento Asíncrono

- **Cuándo se usa:** Para operaciones que pueden tardar o procesar grandes volúmenes
- **Ejemplo:** Procesamiento de múltiples vehículos, guardado de errores
- **Implementación:** Jobs en colas de Laravel

#### Flujo Asíncrono

```
Cliente → Controller
    ↓
Validar datos
    ↓
Despachar Job a cola
    ↓
Retornar respuesta inmediata al cliente
    ↓
Queue Worker procesa Job
    ↓
Almacenar resultado o error
```

---

## 🗄️ Gestión de Base de Datos

### Múltiples Conexiones

#### Conexión `api_users`
- **Esquema:** `sda_gateway_pruebas`
- **Uso:** Autenticación y usuarios
- **Tablas principales:**
  - `oauth_clients`
  - `oauth_access_tokens`
  - `oauth_refresh_tokens`
  - `users`

#### Conexión `data_storage`
- **Esquema:** `fuentes_moviles_pruebas`
- **Uso:** Datos de negocio
- **Tablas principales:**
  - `vehiculos`
  - `vehiculos_errores`
  - Catálogos y configuraciones

### Consultas Optimizadas

- Índices en columnas frecuentemente consultadas
- Reducción de consultas N+1
- Uso de eager loading cuando es necesario
- Consultas específicas por esquema

---

## 🔄 Sistema de Colas

### Configuración

- **Driver:** Database
- **Colas configuradas:**
  - `vehiculos` - Procesamiento de vehículos
  - `errores` - Guardado de errores
  - `default` - Trabajos generales

### Queue Worker

```bash
php artisan queue:work database \
  --queue=vehiculos,errores,default \
  --tries=3 \
  --timeout=300 \
  --max-jobs=1000 \
  --max-time=3600
```

### Características

- Reintentos automáticos (3 intentos)
- Timeout por trabajo (300 segundos)
- Máximo de trabajos por worker (1000)
- Tiempo máximo de ejecución (3600 segundos)
- Sleep entre trabajos (3 segundos)

---

## 📝 Manejo de Errores

### Niveles de Manejo

1. **Validación de Request**
   - Validación de datos de entrada
   - Mensajes de error claros
   - Códigos HTTP apropiados

2. **Manejo de Excepciones**
   - Try-catch en controladores
   - Logging de errores
   - Respuestas estructuradas

3. **Errores Asíncronos**
   - Almacenamiento en `vehiculos_errores`
   - Compresión gzip
   - Logging detallado

### Formato de Respuesta de Error

```json
{
  "data": {
    "headers": {},
    "original": {
      "name": "Error",
      "state": "error",
      "message": "Descripción del error",
      "aErrores": ["Lista de errores"],
      "aRepetidos": [],
      "proveedor": "N/A"
    },
    "exception": null
  }
}
```

---

## 🔍 Validaciones

### Validaciones Implementadas

1. **Autenticación**
   - Token válido y no expirado
   - Token no revocado
   - Cliente autorizado

2. **Datos de Entrada**
   - Validación de estructura JSON
   - Validación de campos requeridos
   - Validación de tipos de datos
   - Validación de formatos (VIN, placas, etc.)

3. **Reglas de Negocio**
   - Detección de duplicados
   - Validación de relaciones
   - Validación de estados

---

## 📈 Optimizaciones

### Rendimiento

- Cache de configuración
- Cache de vistas
- Índices de base de datos
- Reducción de consultas N+1
- Caché de validaciones

### Escalabilidad

- Procesamiento asíncrono
- Workers configurables
- Timeouts optimizados
- Gestión eficiente de memoria

---

## 🔒 Seguridad

### Medidas Implementadas

1. **Autenticación OAuth 2.0**
   - Tokens JWT firmados
   - Expiración de tokens
   - Revocación de tokens

2. **Validación de Entrada**
   - Sanitización de datos
   - Validación estricta
   - Protección contra inyección SQL (Eloquent)

3. **Middleware de Seguridad**
   - Validación de tokens
   - Verificación de permisos
   - Rate limiting (si está configurado)

4. **Logging y Auditoría**
   - Registro de acciones
   - Logs de errores
   - Trazabilidad de operaciones

---

## 📊 Monitoreo y Logs

### Logs Disponibles

1. **Logs de Laravel**
   - `storage/logs/laravel-YYYY-MM-DD.log`
   - Logs diarios rotativos
   - Niveles: debug, info, warning, error

2. **Logs de Queue Worker**
   - `storage/logs/queue-worker.log`
   - Actividad de procesamiento asíncrono

3. **Logs de Apache**
   - Accesos HTTP
   - Errores del servidor

### Monitoreo

- Estado de colas
- Trabajos pendientes/fallidos
- Uso de recursos
- Tiempos de respuesta

---

**Última actualización:** Febrero 2026
