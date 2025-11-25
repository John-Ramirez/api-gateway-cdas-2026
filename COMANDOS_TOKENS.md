# Comandos de Gestión de Tokens OAuth

Este documento describe los comandos disponibles para gestionar los tokens de acceso OAuth en la API CDAS.

## Tabla de Contenidos

- [Listar Tokens Activos](#listar-tokens-activos)
- [Reiniciar Tokens](#reiniciar-tokens)
- [Validación de Tokens](#validación-de-tokens)

---

## Listar Tokens Activos

### Descripción
Lista todos los tokens de acceso OAuth activos con información detallada del cliente, fechas de creación y expiración, y estado actual.

### Comando Base
```bash
php artisan app:listar-tokens-activos
```

### Opciones Disponibles

#### `--client=ID`
Filtra los tokens por un `client_id` específico.

**Ejemplo:**
```bash
php artisan app:listar-tokens-activos --client=6
```

#### `--expired`
Incluye tokens expirados en los resultados. Por defecto, solo se muestran tokens activos (no expirados).

**Ejemplo:**
```bash
php artisan app:listar-tokens-activos --expired
```

#### `--revoked`
Incluye tokens revocados en los resultados. Por defecto, solo se muestran tokens no revocados.

**Ejemplo:**
```bash
php artisan app:listar-tokens-activos --revoked
```

#### `--limit=N`
Limita el número de resultados mostrados. Por defecto es 50.

**Ejemplo:**
```bash
php artisan app:listar-tokens-activos --limit=100
```

### Combinación de Opciones

Puedes combinar múltiples opciones:

```bash
# Ver todos los tokens (activos, expirados y revocados) de un cliente específico
php artisan app:listar-tokens-activos --client=6 --expired --revoked

# Ver los últimos 20 tokens activos
php artisan app:listar-tokens-activos --limit=20
```

### Información Mostrada

El comando muestra:

1. **Estadísticas generales:**
   - Total de tokens activos
   - Total de tokens expirados
   - Total de tokens revocados
   - Total de tokens mostrados

2. **Tabla detallada con:**
   - **Client ID**: Identificador del cliente OAuth
   - **Cliente**: Nombre del cliente
   - **Estado**: Estado actual del token (✅ Activo, ⏰ Expirado, ❌ Revocado)
   - **Creado**: Fecha y hora de creación del token
   - **Expira**: Fecha y hora de expiración (o "Sin expiración")
   - **Días restantes**: Días que faltan para la expiración (solo para tokens activos)
   - **Token ID**: Primeros 20 caracteres del ID del token

3. **Advertencias:**
   - Si hay tokens que expiran en los próximos 7 días, se muestra una advertencia

### Ejemplo de Salida

```
=== TOKENS OAUTH ACTIVOS ===
Conexión: api_users
Schema: api_users_schema

=== ESTADÍSTICAS ===
+-----------+----------+
| Estado    | Cantidad |
+-----------+----------+
| Activos   | 15       |
| Expirados | 3        |
| Revocados | 5        |
| Total mostrados | 15 |
+-----------+----------+

=== TOKENS ===
+-----------+------------------+-------------+---------------------+---------------------+----------------+------------------+
| Client ID | Cliente          | Estado      | Creado              | Expira              | Días restantes | Token ID         |
+-----------+------------------+-------------+---------------------+---------------------+----------------+------------------+
| 6         | cda_prueba       | ✅ Activo   | 2025-01-15 10:30:00 | 2025-04-15 10:30:00 | 89.5 días      | abc123def456...  |
| 5         | bluesky_client   | ✅ Activo   | 2025-01-14 09:20:00 | 2025-04-14 09:20:00 | 88.5 días      | xyz789ghi012...  |
+-----------+------------------+-------------+---------------------+---------------------+----------------+------------------+

⚠️  Hay 2 token(s) que expiran en los próximos 7 días.
```

---

## Reiniciar Tokens

### Descripción
Revoca todos los tokens de acceso OAuth activos, forzando a todos los clientes a generar nuevos tokens. Esta operación es útil cuando necesitas invalidar todos los tokens por razones de seguridad o después de cambios en la configuración.

### Comando Base
```bash
php artisan app:reiniciar-tokens
```

### Opciones Disponibles

#### `--confirm`
Ejecuta la operación sin solicitar confirmación. Útil para scripts automatizados.

**Ejemplo:**
```bash
php artisan app:reiniciar-tokens --confirm
```

#### `--client=ID`
Revoca solo los tokens de un cliente específico, en lugar de todos los tokens.

**Ejemplo:**
```bash
php artisan app:reiniciar-tokens --client=6
```

### ⚠️ Advertencia Importante

**Este comando revoca TODOS los tokens activos** (o los de un cliente específico si se especifica). Después de ejecutarlo:

- Todos los clientes deberán generar nuevos tokens mediante `/public/oauth/token`
- Las aplicaciones que usen tokens revocados recibirán errores de autenticación
- Los refresh tokens asociados también serán revocados

### Proceso de Ejecución

1. El comando muestra estadísticas de tokens que serán revocados
2. Solicita confirmación (a menos que uses `--confirm`)
3. Revoca los tokens de acceso activos
4. Revoca los refresh tokens asociados
5. Muestra un resumen de la operación

### Ejemplo de Uso

```bash
# Revocar todos los tokens (con confirmación)
php artisan app:reiniciar-tokens

# Revocar todos los tokens sin confirmación
php artisan app:reiniciar-tokens --confirm

# Revocar solo tokens de un cliente específico
php artisan app:reiniciar-tokens --client=6
```

### Ejemplo de Salida

```
=== REINICIO DE TOKENS OAUTH ===
Conexión: api_users
Schema: api_users_schema

⚠️  Se encontraron 15 token(s) activo(s) que serán revocados.

Tokens por cliente:
+-----------+--------------+
| Client ID | Total Tokens |
+-----------+--------------+
| 6         | 8            |
| 5         | 7            |
+-----------+--------------+

¿Está seguro de que desea revocar TODOS los tokens activos? Esto forzará a todos los clientes a generar nuevos tokens. (yes/no) [no]:
> yes

Revocando tokens...

✅ Operación completada:
   - Tokens de acceso revocados: 15
   - Refresh tokens revocados: 12

⚠️  Todos los clientes deberán generar nuevos tokens para continuar usando la API.
```

---

## Validación de Tokens

### Cómo Funciona la Validación

La validación de tokens se realiza automáticamente mediante el middleware `auth:api` de Laravel Passport. Cuando una petición llega a una ruta protegida:

1. **Extracción del token**: El middleware extrae el token Bearer del header `Authorization`
2. **Validación JWT**: Passport valida la firma del token usando las claves pública/privada
3. **Verificación en BD**: Se verifica que el token:
   - Existe en la tabla `oauth_access_tokens`
   - No está revocado (`revoked = false`)
   - No ha expirado (`expires_at > now()` o `expires_at IS NULL`)
4. **Autenticación**: Si todas las validaciones pasan, el usuario/cliente queda autenticado

### Configuración

La validación está configurada en:

- **Guard API**: `config/auth.php` → `guards.api.driver = 'passport'`
- **Conexión**: `config/passport.php` → `connection = 'api_users'`
- **Expiración**: Los tokens expiran después de 3 meses (configurado en `AppServiceProvider`)

### Errores Comunes

#### Token Inválido o Faltante
```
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

#### Solución
Generar un nuevo token mediante:
```bash
POST /public/oauth/token
Content-Type: application/json

{
  "grant_type": "client_credentials",
  "client_id": "tu_client_id",
  "client_secret": "tu_client_secret"
}
```

### Verificar Estado de un Token

Para verificar si un token específico está activo:

```bash
# Listar todos los tokens activos y buscar el token ID
php artisan app:listar-tokens-activos

# O filtrar por cliente
php artisan app:listar-tokens-activos --client=6
```

---

## Limpiar Tokens Viejos

### Descripción
Elimina tokens OAuth viejos (expirados y/o revocados) de la base de datos para mantenerla limpia y optimizada. Este comando es útil para tareas de mantenimiento periódicas.

### Comando Base
```bash
php artisan app:limpiar-tokens-viejos
```

### Opciones Disponibles

#### `--dias=N`
Especifica cuántos días de antigüedad deben tener los tokens para ser eliminados. Por defecto es 30 días.

**Ejemplo:**
```bash
# Eliminar tokens expirados hace más de 60 días
php artisan app:limpiar-tokens-viejos --dias=60
```

#### `--solo-expirados`
Solo elimina tokens expirados, no los revocados. Útil si quieres conservar tokens revocados para auditoría.

**Ejemplo:**
```bash
php artisan app:limpiar-tokens-viejos --solo-expirados
```

#### `--confirm`
Ejecuta la operación sin solicitar confirmación. Útil para scripts automatizados o tareas programadas.

**Ejemplo:**
```bash
php artisan app:limpiar-tokens-viejos --confirm
```

#### `--dry-run`
Simula la operación sin eliminar nada. Muestra qué se eliminaría pero no realiza cambios. Útil para verificar antes de ejecutar.

**Ejemplo:**
```bash
php artisan app:limpiar-tokens-viejos --dry-run
```

### Criterios de Eliminación

El comando elimina tokens que cumplan **cualquiera** de estas condiciones:

1. **Tokens expirados**: Tokens con `expires_at < (ahora - días especificados)`
2. **Tokens revocados**: Tokens con `revoked = true` y `updated_at < (ahora - días especificados)`

**Nota:** Si usas `--solo-expirados`, solo se eliminan tokens expirados, no los revocados.

### Información Mostrada

El comando muestra:

1. **Estadísticas:**
   - Cantidad de tokens expirados a eliminar
   - Cantidad de tokens revocados a eliminar
   - Total de tokens a eliminar

2. **Desglose por cliente:**
   - Lista de clientes afectados
   - Cantidad de tokens a eliminar por cliente

3. **Resumen de la operación:**
   - Tokens eliminados por tipo
   - Total eliminado

### Ejemplo de Uso

```bash
# Ver qué se eliminaría (simulación)
php artisan app:limpiar-tokens-viejos --dry-run

# Eliminar tokens viejos (más de 30 días)
php artisan app:limpiar-tokens-viejos

# Eliminar tokens viejos (más de 90 días) sin confirmación
php artisan app:limpiar-tokens-viejos --dias=90 --confirm

# Solo eliminar tokens expirados (conservar revocados)
php artisan app:limpiar-tokens-viejos --solo-expirados
```

### Ejemplo de Salida

```
=== LIMPIEZA DE TOKENS VIEJOS ===
Conexión: api_users
Schema: api_users_schema
Días de antigüedad: 30
Modo: REAL

=== TOKENS A ELIMINAR ===
+------------------------------------------------+----------+
| Tipo                                           | Cantidad |
+------------------------------------------------+----------+
| Tokens expirados (hace más de 30 días)        | 45       |
| Tokens revocados (hace más de 30 días)        | 12       |
| TOTAL                                          | 57       |
+------------------------------------------------+----------+

Tokens por cliente:
+-----------+------------------+-------------------+
| Client ID | Cliente          | Tokens a eliminar |
+-----------+------------------+-------------------+
| 6         | cda_prueba       | 8                 |
| 5         | bluesky_client    | 12                |
+-----------+------------------+-------------------+

¿Está seguro de que desea eliminar 57 token(s)? Esta acción no se puede deshacer. (yes/no) [no]:
> yes

Eliminando tokens...

✅ Operación completada:
   - Tokens expirados eliminados: 45
   - Tokens revocados eliminados: 12
   - Total eliminado: 57
```

### ⚠️ Advertencia Importante

- **Esta operación es irreversible**: Los tokens eliminados no se pueden recuperar
- **Se eliminan también refresh tokens**: Los refresh tokens asociados también se eliminan
- **Recomendación**: Usa `--dry-run` primero para verificar qué se eliminará

### Automatización

Puedes programar este comando para ejecutarse periódicamente usando el scheduler de Laravel:

```php
// En app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Limpiar tokens viejos cada mes
    $schedule->command('app:limpiar-tokens-viejos --dias=30 --confirm')
             ->monthly();
}
```

---

## Revocación Automática de Tokens Anteriores

### Descripción
Cuando un cliente genera un nuevo token, **automáticamente se revocan todos los tokens anteriores del mismo cliente**. Esto asegura que cada cliente solo tenga un token activo a la vez.

### Funcionamiento

1. Cliente solicita un nuevo token mediante `/public/oauth/token`
2. Se crea el nuevo token
3. **Automáticamente** se revocan todos los tokens anteriores del mismo `client_id`
4. Se revocan también los refresh tokens asociados
5. El nuevo token queda como el único activo

### Beneficios

- **Seguridad mejorada**: Solo un token activo por cliente
- **Prevención de tokens duplicados**: Evita acumulación de tokens
- **Gestión simplificada**: No necesitas revocar manualmente tokens anteriores

### Logs

La revocación automática se registra en los logs:

```
[INFO] Tokens anteriores revocados para cliente 6
  - client_id: 6
  - tokens_revocados: 3
  - nuevo_token_id: abc123def456...
```

---

## Resumen de Comandos

| Comando | Descripción | Uso Común |
|---------|-------------|-----------|
| `app:listar-tokens-activos` | Lista tokens con información detallada | Monitoreo y auditoría |
| `app:listar-tokens-activos --client=ID` | Lista tokens de un cliente | Depuración específica |
| `app:listar-tokens-activos --expired` | Incluye tokens expirados | Auditoría completa |
| `app:reiniciar-tokens` | Revoca todos los tokens | Seguridad/Reset |
| `app:reiniciar-tokens --client=ID` | Revoca tokens de un cliente | Revocación selectiva |
| `app:limpiar-tokens-viejos` | Elimina tokens viejos | Mantenimiento |
| `app:limpiar-tokens-viejos --dry-run` | Simula limpieza | Verificación previa |
| `app:limpiar-tokens-viejos --dias=N` | Elimina tokens más antiguos que N días | Limpieza personalizada |

---

## Notas Adicionales

### Duración de Tokens
- Los tokens tienen una duración de **3 meses** por defecto
- La expiración se establece automáticamente al crear el token
- Los tokens sin expiración (`expires_at = NULL`) son válidos indefinidamente hasta que se revoquen

### Refresh Tokens
- Los refresh tokens se revocan automáticamente cuando se revoca el access token asociado
- Los refresh tokens tienen su propia fecha de expiración

### Seguridad
- **Nunca compartas tokens** en logs, mensajes de error públicos o documentación
- **Reinicia tokens regularmente** si sospechas de compromiso
- **Monitorea tokens activos** para detectar actividad inusual

---

## Soporte

Para más información sobre la gestión de tokens OAuth, consulta:
- [Documentación de Laravel Passport](https://laravel.com/docs/passport)
- [Especificación OAuth 2.0](https://oauth.net/2/)

