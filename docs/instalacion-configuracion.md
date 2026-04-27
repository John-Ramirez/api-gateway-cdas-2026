# Instalación y Configuración - API CDAS

## 📋 Requisitos Previos

### Servidor

- **Sistema Operativo:** Linux (Ubuntu recomendado)
- **Servidor Web:** Apache 2.4+
- **PHP:** 8.4.14 o superior
- **PHP-FPM:** 8.4
- **Base de Datos:** PostgreSQL (remoto o local)
- **Composer:** 2.7.1 o superior
- **Node.js:** 18+ (para assets, opcional)

### Extensiones PHP Requeridas

- BCMath
- Ctype
- Fileinfo
- JSON
- Mbstring
- OpenSSL
- PDO
- PDO_PGSQL
- Tokenizer
- XML

---

## 🚀 Instalación

### 1. Clonar o Copiar el Proyecto

```bash
cd /var/www/html
git clone [URL_DEL_REPOSITORIO] api-cdas
# O copiar los archivos del proyecto
```

### 2. Instalar Dependencias PHP

```bash
cd /var/www/html/api-cdas
composer install --no-dev --optimize-autoloader
```

Para desarrollo:
```bash
composer install
```

### 3. Configurar Variables de Entorno

```bash
cp .env.example .env
php artisan key:generate
```

Editar `.env` con las configuraciones apropiadas:

```env
APP_NAME="API CDAS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public

# Base de Datos - Conexión api_users
DB_CONNECTION=pgsql
DB_HOST=192.168.175.67
DB_PORT=5432
DB_DATABASE=sda
DB_USERNAME=postgres
DB_PASSWORD=tu_password

# Conexión api_users (esquema específico)
API_USERS_DB_PREFIX=sda_gateway_pruebas

# Conexión data_storage (esquema específico)
DATA_STORAGE_DB_PREFIX=fuentes_moviles_pruebas

# Colas
QUEUE_CONNECTION=database

# OAuth Passport
PASSPORT_CONNECTION=api_users
```

### 4. Configurar Base de Datos

#### Crear Tablas OAuth

```bash
php artisan migrate --database=api_users
```

#### Crear Claves OAuth

```bash
php artisan passport:keys --force
```

#### Crear Cliente OAuth (Opcional)

```bash
php artisan passport:client --client
```

### 5. Configurar Permisos

```bash
sudo chown -R www-data:www-data /var/www/html/api-cdas
sudo chmod -R 755 /var/www/html/api-cdas
sudo chmod -R 775 /var/www/html/api-cdas/storage
sudo chmod -R 775 /var/www/html/api-cdas/bootstrap/cache
sudo chmod 640 /var/www/html/api-cdas/storage/oauth-*.key
```

### 6. Configurar Apache

#### Crear VirtualHost

Crear archivo `/etc/apache2/sites-available/api-cdas.conf`:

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

#### Habilitar Sitio y Módulos

```bash
sudo a2enmod rewrite
sudo a2ensite api-cdas
sudo systemctl restart apache2
```

### 7. Configurar Queue Worker

#### Crear Servicio systemd

Crear archivo `/etc/systemd/system/queue-worker.service`:

```ini
[Unit]
Description=Laravel Queue Worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=/usr/bin/php /var/www/html/api-cdas/artisan queue:work database --queue=vehiculos,errores,default --tries=3 --timeout=300 --max-jobs=1000 --max-time=3600 --sleep=3

[Install]
WantedBy=multi-user.target
```

#### Habilitar y Iniciar Servicio

```bash
sudo systemctl daemon-reload
sudo systemctl enable queue-worker
sudo systemctl start queue-worker
sudo systemctl status queue-worker
```

---

## ⚙️ Configuración Detallada

### Configuración de Base de Datos

#### Múltiples Conexiones

El proyecto usa dos conexiones de base de datos:

**Conexión `api_users`** (`config/database.php`):
```php
'api_users' => [
    'driver' => 'pgsql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'sda'),
    'username' => env('DB_USERNAME', 'postgres'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => env('API_USERS_DB_PREFIX', 'public'),
    'sslmode' => 'prefer',
],
```

**Conexión `data_storage`** (`config/database.php`):
```php
'data_storage' => [
    'driver' => 'pgsql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'sda'),
    'username' => env('DB_USERNAME', 'postgres'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8',
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => env('DATA_STORAGE_DB_PREFIX', 'public'),
    'sslmode' => 'prefer',
],
```

### Configuración de OAuth Passport

#### Configurar Conexión

En `config/passport.php`:
```php
'connection' => env('PASSPORT_CONNECTION', 'api_users'),
```

#### Configurar Expiración de Tokens

En `app/Providers/AppServiceProvider.php`:
```php
Passport::tokensExpireIn(now()->addMonths(3));
```

### Configuración de Colas

#### Configuración de Queue Worker

```bash
php artisan queue:work database \
  --queue=vehiculos,errores,default \
  --tries=3 \
  --timeout=300 \
  --max-jobs=1000 \
  --max-time=3600 \
  --sleep=3
```

#### Monitoreo de Colas

```bash
# Ver trabajos pendientes
php artisan queue:monitor database:vehiculos,database:errores,database:default

# Ver trabajos fallidos
php artisan queue:failed

# Reintentar trabajos fallidos
php artisan queue:retry all
```

---

## 🔧 Optimizaciones para Producción

### 1. Cachear Configuración

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### 2. Optimizar Autoloader

```bash
composer install --no-dev --optimize-autoloader
```

### 3. Configurar Logs

Asegurarse de que los logs estén configurados correctamente en `config/logging.php`:

```php
'channels' => [
    'stack' => [
        'driver' => 'stack',
        'channels' => ['daily'],
    ],
    'daily' => [
        'driver' => 'daily',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'days' => 14,
    ],
],
```

### 4. Configurar Rotación de Logs

Configurar logrotate para los logs de Laravel:

```bash
sudo nano /etc/logrotate.d/api-cdas
```

```
/var/www/html/api-cdas/storage/logs/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
    postrotate
        systemctl reload php8.4-fpm > /dev/null 2>&1 || true
    endscript
}
```

---

## 🔍 Verificación de Instalación

### 1. Verificar Rutas

```bash
php artisan route:list --path=api
```

### 2. Verificar Conexiones de Base de Datos

```bash
php artisan tinker --execute="DB::connection('api_users')->select('SELECT 1'); DB::connection('data_storage')->select('SELECT 1');"
```

### 3. Verificar OAuth

```bash
php artisan passport:client --list
```

### 4. Verificar Queue Worker

```bash
sudo systemctl status queue-worker
ps aux | grep "queue:work"
```

### 5. Probar Endpoint de Autenticación

```bash
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials&client_id=TU_CLIENT_ID&client_secret=TU_SECRET"
```

---

## 🛠️ Comandos Útiles

### Mantenimiento

```bash
# Limpiar cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimizar
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Limpiar logs antiguos
php artisan log:clear  # Si existe el comando
```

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

# Limpiar trabajos fallidos
php artisan queue:flush
```

---

## 🐛 Solución de Problemas

### Error: "No application encryption key has been specified"

```bash
php artisan key:generate
```

### Error: "SQLSTATE[HY000] [2002] Connection refused"

Verificar configuración de base de datos en `.env` y que PostgreSQL esté corriendo.

### Error: "Class 'Laravel\Passport\PassportServiceProvider' not found"

```bash
composer require laravel/passport
php artisan migrate
php artisan passport:install
```

### Error: "The stream or file could not be opened"

```bash
sudo chmod -R 775 storage
sudo chown -R www-data:www-data storage
```

### Queue Worker no procesa trabajos

```bash
# Verificar que el servicio esté corriendo
sudo systemctl status queue-worker

# Ver logs
tail -f storage/logs/queue-worker.log

# Reiniciar servicio
sudo systemctl restart queue-worker
```

### Error 404 en rutas API

1. Verificar que `mod_rewrite` esté habilitado:
   ```bash
   sudo a2enmod rewrite
   sudo systemctl restart apache2
   ```

2. Verificar `.htaccess` en `public/`:
   ```bash
   ls -la public/.htaccess
   ```

3. Verificar configuración de Apache:
   ```bash
   sudo apache2ctl -S
   ```

---

## 📊 Monitoreo

### Logs Importantes

- **Laravel:** `storage/logs/laravel-YYYY-MM-DD.log`
- **Queue Worker:** `storage/logs/queue-worker.log`
- **Apache:** `/var/log/apache2/api-cdas-*.log`
- **PHP-FPM:** `/var/log/php8.4-fpm.log`

### Monitoreo de Recursos

```bash
# Uso de CPU y memoria
top
htop

# Uso de disco
df -h

# Procesos PHP
ps aux | grep php

# Conexiones de base de datos
ps aux | grep postgres
```

---

## 🔒 Seguridad

### Recomendaciones

1. **Nunca exponer `.env`** - Asegurarse de que está en `.gitignore`
2. **Permisos de archivos** - Archivos 644, directorios 755
3. **Permisos de storage** - Solo escritura para www-data
4. **Claves OAuth** - Permisos 640, solo lectura para www-data
5. **HTTPS** - Usar siempre HTTPS en producción
6. **Tokens** - Rotar tokens regularmente
7. **Logs** - No exponer información sensible en logs

---

**Última actualización:** Febrero 2026
