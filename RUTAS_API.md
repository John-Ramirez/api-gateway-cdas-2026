# Rutas de la API CDAS

## Información General

Este documento contiene todas las rutas disponibles de la API CDAS y cómo acceder a ellas.

## Base URL

**URL Base:** `https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public`

## Rutas de Autenticación

### Obtener Token OAuth

**Método:** `POST`  
**Ruta Laravel:** `/api/public/oauth/token`  
**URL Completa Esperada:** `https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/public/oauth/token`

**Parámetros:**
```json
{
  "grant_type": "client_credentials",
  "client_id": "12",
  "client_secret": "Ty06inpCGhmHsofeD6EN2A1MaCYPqMXIQkaPsxni"
}
```

**Headers:**
```
Content-Type: application/x-www-form-urlencoded
```

**Respuesta Exitosa (200):**
```json
{
  "token_type": "Bearer",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "expires_in": 7948800
}
```

## Rutas Protegidas (Requieren Autenticación)

Todas las siguientes rutas requieren el header de autenticación:
```
Authorization: Bearer {access_token}
```

### Gestión de Vehículos

**Método:** `POST`  
**Ruta:** `/api/public/gestionarVehiculo`

### Sincronización de Usuarios

**Método:** `POST`  
**Rutas:**
- `/api/public/sincronizarUsuarios`
- `/api/public/sincronizarUsuariosPersonal`

### Sincronización de Datos (BLUESKY - Solo client_id 5)

**Método:** `POST`  
**Rutas:**
- `/api/public/sincronizarMarcas`
- `/api/public/sincronizarLineas`
- `/api/public/sincronizarClases`
- `/api/public/sincronizarTiposServicio`
- `/api/public/sincronizarTiposCombustible`
- `/api/public/sincronizarAvenidas`
- `/api/public/sincronizarDirecciones`
- `/api/public/sincronizarMarcasEquipos`
- `/api/public/sincronizarModelosEquipos`
- `/api/public/sincronizarModosTransporte`
- `/api/public/sincronizarListaDiccionario`
- `/api/public/sincronizarDiccionario`
- `/api/public/sincronizarPuntosOperativos`
- `/api/public/sincronizarTiposUnidades`
- `/api/public/sincronizarUnidades`
- `/api/public/sincronizarTiposDocumento`
- `/api/public/sincronizarCda`
- `/api/public/sincronizarVariables`
- `/api/public/sincronizarLimitesLegales`
- `/api/public/sincronizarLimitesLegalesVariables`
- `/api/public/sincronizarTiposEquipos`
- `/api/public/sincronizarEquipos`
- `/api/public/sincronizarUsuariosExternos`
- `/api/public/sincronizarVisitas`
- `/api/public/sincronizarVisitasDetalle`
- `/api/public/sincronizarVisitasPersonal`
- `/api/public/sincronizarVehiculos`
- `/api/public/sincronizarVisitasLote`
- `/api/public/sincronizarVisitasLoteVin`

## Problema Actual: Error 404

### Diagnóstico

La autenticación funciona correctamente cuando se prueba internamente con PHP, pero devuelve 404 cuando se accede a través de HTTP/HTTPS. Esto indica un problema de configuración de Apache.

### Verificación de Rutas en Laravel

Para verificar las rutas registradas, ejecutar:
```bash
php artisan route:list --path=api/public/oauth
```

### Soluciones Posibles

1. **Verificar configuración de Apache:**
   - Asegurarse de que el `DocumentRoot` apunta a `/var/www/html/api-cdas/public`
   - Verificar que `mod_rewrite` está habilitado
   - Verificar que el `.htaccess` en `public/` está siendo leído

2. **Verificar Virtual Host:**
   ```apache
   <VirtualHost *:80>
       ServerName dev-api-gateway.ambientebogota.gov.co
       DocumentRoot /var/www/html/api-cdas/public
       
       <Directory /var/www/html/api-cdas/public>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

3. **Probar directamente desde el servidor:**
   ```bash
   curl -X POST "http://localhost/api-cdas/public/api/public/oauth/token" \
     -H "Content-Type: application/x-www-form-urlencoded" \
     -d "grant_type=client_credentials&client_id=12&client_secret=Ty06inpCGhmHsofeD6EN2A1MaCYPqMXIQkaPsxni"
   ```

4. **Verificar permisos de archivos:**
   ```bash
   chmod 644 /var/www/html/api-cdas/public/.htaccess
   chown -R www-data:www-data /var/www/html/api-cdas
   ```

## Estado Actual

✅ **Funcionando:**
- Autenticación OAuth (prueba interna con PHP)
- Cliente OAuth con ID 12 existe en la base de datos
- Claves OAuth generadas y con permisos correctos

❌ **No Funcionando:**
- Acceso HTTP/HTTPS a las rutas API (Error 404)
- Probable problema de configuración de Apache

## Próximos Pasos

1. Verificar y corregir la configuración de Apache
2. Probar las rutas una vez corregida la configuración
3. Actualizar el script Python con la URL correcta que funcione

