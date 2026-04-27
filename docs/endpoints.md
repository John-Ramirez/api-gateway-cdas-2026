# Endpoints de la API CDAS

## 📋 Información General

Este documento contiene la documentación completa de todos los endpoints disponibles en la API CDAS.

**URL Base:** `https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api`

---

## 🔐 Autenticación

Todas las rutas protegidas requieren un token Bearer en el header `Authorization`:

```
Authorization: Bearer {access_token}
```

Para obtener un token, consulta la sección de [Autenticación](./autenticacion.md).

---

## 📍 Endpoints Disponibles

### 1. Autenticación OAuth

#### POST `/oauth/token`

Genera un token de acceso OAuth 2.0.

**Autenticación:** No requerida

**Content-Type:** `application/x-www-form-urlencoded`

**Parámetros:**
- `grant_type` (requerido): `client_credentials` o `password`
- `client_id` (requerido): ID del cliente OAuth
- `client_secret` (requerido): Secret del cliente OAuth
- `username` (opcional): Usuario (solo si `grant_type=password`)
- `password` (opcional): Contraseña (solo si `grant_type=password`)

**Ejemplo de Request:**
```bash
POST /api/oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials&client_id=12&client_secret=TU_SECRET
```

**Respuesta Exitosa (200):**
```json
{
  "token_type": "Bearer",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "expires_in": 7948800
}
```

**Errores:**
- `400` - Parámetros inválidos
- `401` - Credenciales inválidas

---

### 2. Gestión de Vehículos

#### POST `/gestionarVehiculo`

Gestiona el envío y procesamiento de datos de vehículos.

**Autenticación:** Requerida (Bearer Token)

**Content-Type:** `application/json` o `application/x-www-form-urlencoded`

**Parámetros:**

Puede recibir JSON directamente o form-data con variable `data` que contiene JSON.

**Estructura JSON esperada:**
```json
{
  "data": [
    {
      "vin": "ABC123456789DEF01",
      "placa": "ABC123",
      "marca": "Toyota",
      "linea": "Corolla",
      "modelo": 2020,
      "clase": "AUTOMOVIL",
      "tipo_combustible": "GASOLINA",
      "tipo_servicio": "PARTICULAR",
      // ... más campos
    }
  ]
}
```

**Ejemplo de Request:**
```bash
POST /api/gestionarVehiculo
Authorization: Bearer {token}
Content-Type: application/json

{
  "data": [
    {
      "vin": "ABC123456789DEF01",
      "placa": "ABC123",
      "marca": "Toyota",
      "linea": "Corolla",
      "modelo": 2020
    }
  ]
}
```

**Respuesta Exitosa (200):**
```json
{
  "data": {
    "headers": {},
    "original": {
      "name": "Éxito",
      "state": "success",
      "message": "Vehículos procesados correctamente",
      "aErrores": [],
      "aRepetidos": [],
      "proveedor": "NOMBRE_PROVEEDOR"
    },
    "exception": null
  }
}
```

**Errores:**
- `401` - Token inválido o faltante
- `400` - Datos inválidos
- `422` - Errores de validación

**Notas:**
- El procesamiento puede ser síncrono o asíncrono según el volumen de datos
- Los errores se almacenan en la tabla `vehiculos_errores`
- Se detectan y reportan vehículos duplicados

---

#### POST `/tablaVehiculos`

Obtiene una tabla de vehículos con filtros y paginación.

**Autenticación:** Requerida (Bearer Token)

**Content-Type:** `application/json`

**Parámetros:**
- `filtros` (opcional): Objeto con filtros
- `pagina` (opcional): Número de página
- `por_pagina` (opcional): Elementos por página

**Ejemplo de Request:**
```bash
POST /api/tablaVehiculos
Authorization: Bearer {token}
Content-Type: application/json

{
  "filtros": {
    "marca": "Toyota",
    "modelo": 2020
  },
  "pagina": 1,
  "por_pagina": 20
}
```

---

### 3. Sincronización de Usuarios

#### POST `/sincronizarUsuarios`

Sincroniza usuarios desde la tabla `users`.

**Autenticación:** Requerida (Bearer Token)

**Content-Type:** `application/json`

**Parámetros:**
- `fecha` (requerido): Fecha de sincronización (formato: YYYY-MM-DD)

**Ejemplo de Request:**
```bash
POST /api/sincronizarUsuarios
Authorization: Bearer {token}
Content-Type: application/json

{
  "fecha": "2026-02-18"
}
```

**Respuesta:**
```json
{
  "success": true,
  "message": "Usuarios sincronizados correctamente",
  "data": [...],
  "total": 150
}
```

---

#### POST `/sincronizarUsuariosPersonal`

Sincroniza usuarios desde la tabla `conf_personal`.

**Autenticación:** Requerida (Bearer Token)

**Content-Type:** `application/json`

**Parámetros:**
- `fecha` (requerido): Fecha de sincronización

**Ejemplo de Request:**
```bash
POST /api/sincronizarUsuariosPersonal
Authorization: Bearer {token}
Content-Type: application/json

{
  "fecha": "2026-02-18"
}
```

---

### 4. Sincronización de Datos (BlueSky)

**⚠️ IMPORTANTE:** Todos los endpoints de sincronización están **exclusivamente disponibles para `client_id = 5`** (BlueSky).

Si intentas acceder con otro `client_id`, recibirás un error `403 Forbidden`.

#### POST `/sincronizarMarcas`

Sincroniza marcas de vehículos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

**Parámetros:**
- `fecha` (requerido): Fecha de sincronización

**Ejemplo:**
```bash
POST /api/sincronizarMarcas
Authorization: Bearer {token}
Content-Type: application/json

{
  "fecha": "2026-02-18"
}
```

---

#### POST `/sincronizarLineas`

Sincroniza líneas de vehículos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

**Parámetros:**
- `fecha` (requerido): Fecha de sincronización

---

#### POST `/sincronizarClases`

Sincroniza clases de vehículos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

**Parámetros:**
- `fecha` (requerido): Fecha de sincronización

---

#### POST `/sincronizarTiposServicio`

Sincroniza tipos de servicio.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarTiposCombustible`

Sincroniza tipos de combustible.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarAvenidas`

Sincroniza avenidas.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarDirecciones`

Sincroniza direcciones.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarMarcasEquipos`

Sincroniza marcas de equipos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarModelosEquipos`

Sincroniza modelos de equipos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarModosTransporte`

Sincroniza modos de transporte.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarListaDiccionario`

Sincroniza lista de diccionarios.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarDiccionario`

Sincroniza diccionarios.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarPuntosOperativos`

Sincroniza puntos operativos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarTiposUnidades`

Sincroniza tipos de unidades.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarUnidades`

Sincroniza unidades.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarTiposDocumento`

Sincroniza tipos de documento.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarCda`

Sincroniza CDAs (Centros de Diagnóstico Automotor).

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVariables`

Sincroniza variables.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarLimitesLegales`

Sincroniza límites legales.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarLimitesLegalesVariables`

Sincroniza límites legales de variables.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarTiposEquipos`

Sincroniza tipos de equipos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarEquipos`

Sincroniza equipos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarUsuariosExternos`

Sincroniza usuarios externos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVisitas`

Sincroniza visitas.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVisitasDetalle`

Sincroniza detalles de visitas.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVisitasPersonal`

Sincroniza personal de visitas.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVehiculos`

Sincroniza vehículos.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVisitasLote`

Sincroniza visitas en lote.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarVisitasLoteVin`

Sincroniza visitas en lote por VIN.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarUbicaciones`

Sincroniza ubicaciones.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

#### POST `/sincronizarSedes`

Sincroniza sedes.

**Autenticación:** Requerida (Bearer Token - Solo client_id 5)

---

### 5. Gestión de Datos

#### POST `/v1/data`

Almacena datos generales.

**Autenticación:** Requerida (Bearer Token)

**Content-Type:** `application/json`

---

#### GET `/v1/data`

Obtiene datos generales.

**Autenticación:** Requerida (Bearer Token)

---

## 📊 Códigos de Estado HTTP

| Código | Descripción |
|--------|-------------|
| `200` | OK - Solicitud exitosa |
| `201` | Created - Recurso creado |
| `400` | Bad Request - Solicitud inválida |
| `401` | Unauthorized - Token inválido o faltante |
| `403` | Forbidden - Acceso denegado |
| `404` | Not Found - Recurso no encontrado |
| `422` | Unprocessable Entity - Errores de validación |
| `500` | Internal Server Error - Error del servidor |

---

## 🔍 Ejemplos de Uso Completo

### Ejemplo 1: Obtener Token y Gestionar Vehículo

```bash
# Paso 1: Obtener token
TOKEN=$(curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials&client_id=12&client_secret=TU_SECRET" \
  | jq -r '.access_token')

# Paso 2: Gestionar vehículo
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/gestionarVehiculo" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "data": [{
      "vin": "ABC123456789DEF01",
      "placa": "ABC123",
      "marca": "Toyota",
      "linea": "Corolla",
      "modelo": 2020
    }]
  }'
```

### Ejemplo 2: Sincronizar Marcas (BlueSky)

```bash
# Obtener token con client_id 5
TOKEN=$(curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials&client_id=5&client_secret=SECRET_BLUESKY" \
  | jq -r '.access_token')

# Sincronizar marcas
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/sincronizarMarcas" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"fecha": "2026-02-18"}'
```

---

## ⚠️ Notas Importantes

1. **Autenticación:** Todas las rutas excepto `/oauth/token` requieren autenticación Bearer token.

2. **Restricción BlueSky:** Los endpoints de sincronización solo están disponibles para `client_id = 5`.

3. **Formato de Fecha:** Las fechas deben estar en formato `YYYY-MM-DD`.

4. **Content-Type:** 
   - `/oauth/token` requiere `application/x-www-form-urlencoded`
   - Otros endpoints aceptan `application/json`

5. **Rate Limiting:** Puede haber límites de velocidad configurados. Consulta con el administrador.

6. **Timeouts:** Las operaciones asíncronas pueden tardar. Consulta el estado de las colas si es necesario.

---

**Última actualización:** Febrero 2026
