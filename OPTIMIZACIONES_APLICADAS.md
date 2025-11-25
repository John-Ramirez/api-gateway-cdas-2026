# Optimizaciones Aplicadas para Mejorar el Rendimiento de la API

## Fecha: 2025-01-21

### Resumen
Se han aplicado múltiples optimizaciones para reducir el tiempo de respuesta de la API de ~4 segundos a menos de 1 segundo.

---

## 1. Optimización de PHP-FPM

### Cambios en `/etc/php/8.4/fpm/pool.d/www.conf`:

- **pm.max_children**: Aumentado de 5 a 20
  - Permite manejar más solicitudes simultáneas
  
- **pm.start_servers**: Aumentado de 2 a 5
  - Más procesos iniciales para mejor respuesta inmediata
  
- **pm.min_spare_servers**: Aumentado de 1 a 3
  - Mantiene más procesos en espera
  
- **pm.max_spare_servers**: Aumentado de 3 a 8
  - Permite más procesos inactivos antes de matarlos
  
- **memory_limit**: Aumentado de 32M a 256M
  - Suficiente memoria para Laravel y sus dependencias
  
- **request_slowlog_timeout**: Configurado a 1s
  - Registra solicitudes que tardan más de 1 segundo
  - Archivo: `/var/log/php8.4-fpm-slow.log`

### Impacto esperado:
- Reducción del tiempo de espera en cola de solicitudes
- Mejor manejo de carga concurrente
- Menos errores por falta de memoria

---

## 2. Optimización de OPcache

### Cambios en `/etc/php/8.4/mods-available/opcache.ini`:

- **opcache.enable**: Activado (1)
- **opcache.memory_consumption**: Aumentado a 256MB
- **opcache.interned_strings_buffer**: 16MB
- **opcache.max_accelerated_files**: Aumentado a 20000
- **opcache.validate_timestamps**: Desactivado (0) - Solo en producción
- **opcache.revalidate_freq**: 0
- **opcache.fast_shutdown**: Activado (1)

### Impacto esperado:
- Código PHP compilado en memoria (no recompila en cada request)
- Reducción significativa del tiempo de ejecución
- Menor uso de CPU

---

## 3. Optimización de Consultas N+1

### Cambios en `app/Http/Controllers/Api/VehiculoController.php`:

**Problema identificado:**
- Se realizaban consultas individuales a la base de datos dentro de un loop para cada vehículo
- Para 10 vehículos, se hacían 10+ consultas para validar clases, combustibles, marcas, líneas, etc.

**Solución implementada:**
- Precarga de todos los datos de validación ANTES del loop usando caché
- Uso de `Cache::remember()` con TTL de 1 hora para datos estáticos
- TTL de 5 minutos para datos más dinámicos (usuarios externos)

**Datos precargados:**
- Clases activas
- Combustibles activos
- Marcas activas
- Líneas activas (con índices múltiples)
- Modos de transporte activos
- Tipos de servicio activos
- CDAs activos
- Usuarios externos activos

### Impacto esperado:
- Reducción de consultas de base de datos de N*M a M (donde N=vehículos, M=tipos de validación)
- Para 10 vehículos: de ~50 consultas a ~8 consultas (una vez, luego desde caché)
- Reducción del tiempo de validación de ~2-3 segundos a ~100-200ms

---

## 4. Configuración de Caché de Laravel

### Cambios en `config/cache.php`:

- **default**: Cambiado de 'database' a 'file'
  - El caché en base de datos es más lento que archivos
  - Los archivos son más rápidos para datos pequeños y frecuentes

### Impacto esperado:
- Acceso más rápido al caché
- Menor carga en la base de datos

**Nota:** Si tienes Redis disponible, considera cambiarlo a 'redis' para mejor rendimiento:
```php
'default' => env('CACHE_STORE', 'redis'),
```

---

## 5. Optimización de Timeouts de Base de Datos

### Cambios en `config/database.php`:

- **PDO::ATTR_TIMEOUT**: Reducido de 30 segundos a 5 segundos
  - Aplicado a todas las conexiones PostgreSQL

### Impacto esperado:
- Falla más rápido si hay problemas de conexión
- No bloquea solicitudes por mucho tiempo
- Mejor experiencia de usuario

---

## 6. Comandos para Aplicar Cambios

Después de aplicar estos cambios, ejecuta:

```bash
# Reiniciar PHP-FPM para aplicar cambios
sudo systemctl restart php8.4-fpm

# Limpiar caché de Laravel
cd /var/www/html/api-cdas
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimizar autoloader de Composer
composer dump-autoload --optimize

# Verificar estado de PHP-FPM
sudo systemctl status php8.4-fpm
```

---

## 7. Monitoreo y Verificación

### Verificar logs de PHP-FPM:
```bash
# Ver solicitudes lentas
sudo tail -f /var/log/php8.4-fpm-slow.log

# Ver estado de PHP-FPM
sudo systemctl status php8.4-fpm
```

### Verificar uso de OPcache:
```bash
php -r "print_r(opcache_get_status());"
```

### Verificar caché de Laravel:
```bash
php artisan cache:table  # Si usas caché en BD
ls -lh storage/framework/cache/data/  # Si usas caché en archivos
```

---

## 8. Próximas Optimizaciones Recomendadas

1. **Implementar Redis para caché** (si está disponible)
   - Mejor rendimiento que archivos
   - Soporte para caché distribuido

2. **Configurar Nginx con caché de respuestas**
   - Caché de respuestas estáticas
   - Compresión gzip

3. **Implementar índices de base de datos**
   - Verificar que existan índices en columnas usadas frecuentemente
   - Ya hay algunas migraciones de índices, verificar que estén aplicadas

4. **Usar Queue Workers para tareas pesadas**
   - Ya existe configuración de queues
   - Asegurar que los workers estén corriendo

5. **Monitoreo de rendimiento**
   - Implementar APM (Application Performance Monitoring)
   - Usar herramientas como Laravel Telescope o New Relic

---

## 9. Notas Importantes

⚠️ **OPcache con validate_timestamps=0:**
- En producción, OPcache no verifica cambios en archivos
- Después de deployar código nuevo, ejecuta:
  ```bash
  php artisan opcache:clear  # Si tienes el comando
  # O reinicia PHP-FPM:
  sudo systemctl restart php8.4-fpm
  ```

⚠️ **Caché de validaciones:**
- Los datos de validación se cachean por 1 hora
- Si actualizas clases, marcas, etc., limpia el caché:
  ```bash
  php artisan cache:clear
  ```

⚠️ **Memoria PHP-FPM:**
- Con 20 workers y 256MB cada uno = ~5GB máximo
- Asegúrate de tener suficiente RAM disponible
- Monitorea el uso de memoria del servidor

---

## 10. Resultados Esperados

Con estas optimizaciones, deberías ver:
- ✅ Tiempo de respuesta < 1 segundo para la mayoría de solicitudes
- ✅ Menor uso de CPU (gracias a OPcache)
- ✅ Menor carga en base de datos (gracias a caché y optimización de consultas)
- ✅ Mejor manejo de carga concurrente (gracias a más workers PHP-FPM)

---

## Contacto y Soporte

Si encuentras problemas después de aplicar estas optimizaciones:
1. Revisa los logs de PHP-FPM: `/var/log/php8.4-fpm-slow.log`
2. Revisa los logs de Laravel: `storage/logs/laravel.log`
3. Verifica el estado de PHP-FPM: `sudo systemctl status php8.4-fpm`
4. Limpia todos los cachés: `php artisan cache:clear && php artisan config:clear`

