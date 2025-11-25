# Diagnóstico de Autenticación OAuth - API CDAS

## Resumen Ejecutivo

La autenticación OAuth **funciona correctamente** cuando se prueba internamente con PHP, pero devuelve **Error 404** cuando se accede a través de HTTP/HTTPS. Esto indica un **problema de configuración de Apache**, no un problema con el código de Laravel.

## Estado de Componentes

### ✅ Funcionando Correctamente

1. **Autenticación OAuth (Prueba Interna)**
   - La ruta `/api/public/oauth/token` funciona cuando se prueba con PHP directamente
   - El cliente OAuth con ID 12 existe en la base de datos
   - Las credenciales son válidas

2. **Claves OAuth**
   - Archivos generados: `storage/oauth-private.key` y `storage/oauth-public.key`
   - Permisos corregidos: `640` (rw-r-----)
   - Propietario: `www-data:www-data`

3. **Rutas Registradas en Laravel**
   ```bash
   php artisan route:list --path=api/public/oauth
   ```
   Resultado: `POST api/public/oauth/token` ✅

### ❌ No Funcionando

1. **Acceso HTTP/HTTPS a Rutas API**
   - Todas las variantes de URL devuelven 404
   - El problema es de configuración de Apache, no de Laravel

## Rutas Correctas

### Ruta Principal (Laravel)
```
POST https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/public/oauth/token
```

### Ruta Alternativa (Passport)
```
POST https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/oauth/token
```

## Prueba Interna Exitosa

```bash
cd /var/www/html/api-cdas
php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
\$request = Illuminate\Http\Request::create('/api/public/oauth/token', 'POST', [
    'grant_type' => 'client_credentials',
    'client_id' => '12',
    'client_secret' => 'Ty06inpCGhmHsofeD6EN2A1MaCYPqMXIQkaPsxni'
], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded']);
\$response = \$app->handle(\$request);
echo 'Status: ' . \$response->getStatusCode() . PHP_EOL;
echo 'Response: ' . \$response->getContent() . PHP_EOL;
"
```

**Resultado:** ✅ Status 200, Token generado correctamente

## Problema Identificado

Apache no está reescribiendo correctamente las rutas API. La URL base (`/api-cdas/public/`) funciona y muestra Laravel, pero las rutas API (`/api-cdas/public/api/*`) devuelven 404.

## Soluciones Recomendadas

### 1. Verificar Configuración de Apache

Verificar que el Virtual Host esté configurado correctamente:

```apache
<VirtualHost *:80>
    ServerName dev-api-gateway.ambientebogota.gov.co
    DocumentRoot /var/www/html/api-cdas/public
    
    <Directory /var/www/html/api-cdas/public>
        AllowOverride All
        Require all granted
        Options -Indexes +FollowSymLinks
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/api-cdas-error.log
    CustomLog ${APACHE_LOG_DIR}/api-cdas-access.log combined
</VirtualHost>
```

### 2. Verificar que mod_rewrite está Habilitado

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### 3. Verificar el .htaccess

El archivo `/var/www/html/api-cdas/public/.htaccess` debe existir y tener permisos correctos:

```bash
ls -la /var/www/html/api-cdas/public/.htaccess
chmod 644 /var/www/html/api-cdas/public/.htaccess
```

### 4. Probar con Logs de Apache

Habilitar logs detallados para ver qué está pasando:

```apache
LogLevel rewrite:trace6
```

### 5. Verificar Permisos del Directorio

```bash
sudo chown -R www-data:www-data /var/www/html/api-cdas
sudo chmod -R 755 /var/www/html/api-cdas
sudo chmod -R 775 /var/www/html/api-cdas/storage
sudo chmod -R 775 /var/www/html/api-cdas/bootstrap/cache
```

## Script Python Actualizado

Se ha creado el archivo `autenticacion.py` que:
- Prueba múltiples variantes de URL
- Muestra mensajes de error detallados
- Guarda el token en `token.txt` cuando tiene éxito

**Uso:**
```bash
python3 autenticacion.py
```

## Próximos Pasos

1. **Inmediato:** Verificar y corregir la configuración de Apache
2. **Después:** Probar las rutas una vez corregida la configuración
3. **Final:** Actualizar el script Python con la URL que funcione

## Contacto

Si el problema persiste después de verificar la configuración de Apache, contactar al administrador del servidor para revisar:
- Configuración del Virtual Host
- Reglas de reescritura de Apache
- Configuración del proxy reverso (si existe)
- Logs de Apache para ver qué está pasando

