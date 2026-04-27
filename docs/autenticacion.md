# Autenticación - API CDAS

## 📋 Descripción General

La API CDAS utiliza **OAuth 2.0** con **Laravel Passport** para la autenticación de clientes. Todos los endpoints protegidos requieren un token Bearer válido en el header `Authorization`.

---

## 🔐 OAuth 2.0

### Grant Types Soportados

La API soporta dos tipos de grant:

1. **`client_credentials`** - Autenticación por cliente (recomendado)
2. **`password`** - Autenticación por usuario y contraseña

---

## 🚀 Obtener Token de Acceso

### Endpoint

```
POST /api/oauth/token
```

### Request

**Content-Type:** `application/x-www-form-urlencoded`

**Parámetros:**

#### Para `client_credentials`:
- `grant_type` (requerido): `client_credentials`
- `client_id` (requerido): ID del cliente OAuth
- `client_secret` (requerido): Secret del cliente OAuth

#### Para `password`:
- `grant_type` (requerido): `password`
- `client_id` (requerido): ID del cliente OAuth
- `client_secret` (requerido): Secret del cliente OAuth
- `username` (requerido): Nombre de usuario
- `password` (requerido): Contraseña del usuario

### Ejemplo de Request

```bash
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials&client_id=12&client_secret=TU_CLIENT_SECRET"
```

### Respuesta Exitosa

**Status Code:** `200 OK`

```json
{
  "token_type": "Bearer",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiIxMiIsImp0aSI6IjEyMzQ1Njc4OTBhYmNkZWYiLCJpYXQiOjE3MDgyMzQ1NjcsImV4cCI6MTcwODIzNDU2N30...",
  "expires_in": 7948800
}
```

**Campos:**
- `token_type`: Tipo de token (siempre "Bearer")
- `access_token`: Token JWT para autenticación
- `expires_in`: Tiempo de expiración en segundos (por defecto: 3 meses)

### Errores

#### Credenciales Inválidas (401)
```json
{
  "error": "invalid_client",
  "error_description": "Client authentication failed"
}
```

#### Parámetros Faltantes (400)
```json
{
  "error": "invalid_request",
  "error_description": "The request is missing a required parameter"
}
```

---

## 🔑 Usar el Token

Una vez obtenido el token, inclúyelo en todas las solicitudes protegidas:

```
Authorization: Bearer {access_token}
```

### Ejemplo

```bash
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/gestionarVehiculo" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..." \
  -H "Content-Type: application/json" \
  -d '{"data": [...]}'
```

---

## ⏱️ Duración y Expiración

### Duración del Token

- **Duración por defecto:** 3 meses (7,948,800 segundos)
- **Configuración:** Definida en `AppServiceProvider`

### Tokens Sin Expiración

Algunos tokens pueden configurarse sin expiración (`expires_at = NULL`). Estos tokens son válidos hasta que se revoquen manualmente.

---

## 🔄 Revocación Automática

### Comportamiento

Cuando un cliente genera un nuevo token, **automáticamente se revocan todos los tokens anteriores del mismo cliente**. Esto asegura que cada cliente solo tenga un token activo a la vez.

### Proceso

1. Cliente solicita nuevo token
2. Se crea el nuevo token
3. **Automáticamente** se revocan todos los tokens anteriores del mismo `client_id`
4. Se revocan también los refresh tokens asociados
5. El nuevo token queda como el único activo

### Beneficios

- **Seguridad mejorada:** Solo un token activo por cliente
- **Prevención de tokens duplicados:** Evita acumulación de tokens
- **Gestión simplificada:** No necesitas revocar manualmente tokens anteriores

---

## 🛠️ Comandos de Gestión de Tokens

### Listar Tokens Activos

```bash
php artisan app:listar-tokens-activos
```

**Opciones:**
- `--client=ID` - Filtrar por cliente específico
- `--expired` - Incluir tokens expirados
- `--revoked` - Incluir tokens revocados
- `--limit=N` - Limitar número de resultados (default: 50)

**Ejemplos:**
```bash
# Listar todos los tokens activos
php artisan app:listar-tokens-activos

# Listar tokens de un cliente específico
php artisan app:listar-tokens-activos --client=6

# Listar tokens incluyendo expirados y revocados
php artisan app:listar-tokens-activos --expired --revoked

# Limitar a 20 resultados
php artisan app:listar-tokens-activos --limit=20
```

### Reiniciar Tokens

Revoca todos los tokens activos (o de un cliente específico):

```bash
php artisan app:reiniciar-tokens
```

**Opciones:**
- `--confirm` - Ejecutar sin confirmación
- `--client=ID` - Revocar solo tokens de un cliente específico

**Ejemplos:**
```bash
# Revocar todos los tokens (con confirmación)
php artisan app:reiniciar-tokens

# Revocar todos los tokens sin confirmación
php artisan app:reiniciar-tokens --confirm

# Revocar solo tokens de un cliente específico
php artisan app:reiniciar-tokens --client=6
```

**⚠️ Advertencia:** Este comando revoca TODOS los tokens activos. Después de ejecutarlo, todos los clientes deberán generar nuevos tokens.

### Limpiar Tokens Viejos

Elimina tokens expirados y/o revocados antiguos:

```bash
php artisan app:limpiar-tokens-viejos
```

**Opciones:**
- `--dias=N` - Días de antigüedad para eliminar (default: 30)
- `--solo-expirados` - Solo eliminar tokens expirados
- `--confirm` - Ejecutar sin confirmación
- `--dry-run` - Simular sin eliminar nada

**Ejemplos:**
```bash
# Ver qué se eliminaría (simulación)
php artisan app:limpiar-tokens-viejos --dry-run

# Eliminar tokens viejos (más de 30 días)
php artisan app:limpiar-tokens-viejos

# Eliminar tokens viejos (más de 90 días) sin confirmación
php artisan app:limpiar-tokens-viejos --dias=90 --confirm

# Solo eliminar tokens expirados
php artisan app:limpiar-tokens-viejos --solo-expirados
```

---

## 🔍 Validación de Tokens

### Validación Automática (Rutas Protegidas Estándar)

En la mayoría de las rutas protegidas, Laravel Passport valida automáticamente el token mediante el middleware `auth:api`:

1. Extrae el token Bearer del header `Authorization`
2. Valida la firma del token JWT
3. Verifica que el token existe en la base de datos
4. Verifica que no está revocado (`revoked = false`)
5. Verifica que no ha expirado (`expires_at > now()` o `expires_at IS NULL`)

### Validación Manual (Ruta `/gestionarVehiculo`)

La ruta `/gestionarVehiculo` usa validación manual del token para mayor control:

1. Extrae el token Bearer del header
2. Decodifica el JWT para obtener `client_id` y `token_id`
3. Verifica en la base de datos que el token existe y no está revocado
4. Verifica la expiración
5. Continúa con el procesamiento si todo es válido

### Verificar Estado de un Token

Para verificar si un token específico está activo:

```bash
# Listar todos los tokens activos y buscar el token ID
php artisan app:listar-tokens-activos

# O filtrar por cliente
php artisan app:listar-tokens-activos --client=6
```

---

## ❌ Errores Comunes

### Token Inválido o Faltante

**Error:**
```json
{
  "data": {
    "original": {
      "name": "Alerta",
      "state": "warning",
      "message": "Token de autenticación inválido o faltante.",
      "aErrores": ["Token de autenticación inválido o faltante."]
    }
  }
}
```

**Causas posibles:**
- El token no se envió en el header `Authorization: Bearer {token}`
- El token está mal formateado
- El token ha sido revocado
- El token ha expirado

**Solución:**
Generar un nuevo token mediante `/api/oauth/token`

### Token Expirado

**Error:**
```json
{
  "error": "invalid_token",
  "error_description": "The access token provided has expired"
}
```

**Solución:**
Generar un nuevo token mediante `/api/oauth/token`

### Acceso Denegado (403)

**Error:**
```json
{
  "success": false,
  "message": "Acceso denegado. Esta ruta solo está disponible para el cliente autorizado.",
  "error": "forbidden"
}
```

**Causa:**
Intentaste acceder a un endpoint de sincronización (BlueSky) con un `client_id` diferente a 5.

**Solución:**
Usar un token generado con `client_id = 5`

---

## 🔒 Seguridad

### Mejores Prácticas

1. **Nunca compartas tokens** en logs, mensajes de error públicos o documentación
2. **Reinicia tokens regularmente** si sospechas de compromiso
3. **Monitorea tokens activos** para detectar actividad inusual
4. **Usa HTTPS** siempre para transmitir tokens
5. **Almacena tokens de forma segura** en aplicaciones cliente

### Revocación de Tokens

Si un token ha sido comprometido:

```bash
# Revocar todos los tokens de un cliente específico
php artisan app:reiniciar-tokens --client=ID_CLIENTE

# O revocar todos los tokens
php artisan app:reiniciar-tokens --confirm
```

---

## 📊 Información del Token JWT

Los tokens son JWT (JSON Web Tokens) que contienen:

### Header
```json
{
  "typ": "JWT",
  "alg": "RS256"
}
```

### Payload
```json
{
  "aud": "12",           // client_id
  "jti": "token_id",     // ID único del token
  "iat": 1708234567,     // Fecha de emisión (timestamp)
  "exp": 1708234567      // Fecha de expiración (timestamp)
}
```

### Verificación

Los tokens están firmados con claves RSA privada/pública almacenadas en:
- `storage/oauth-private.key` (privada)
- `storage/oauth-public.key` (pública)

---

## 📚 Referencias

- [Laravel Passport Documentation](https://laravel.com/docs/passport)
- [OAuth 2.0 Specification](https://oauth.net/2/)
- [JWT.io](https://jwt.io/) - Para decodificar y verificar tokens JWT

---

**Última actualización:** Febrero 2026
