# Configuración de Colas para Procesamiento Masivo

Este proyecto está configurado para procesar más de 10,000 solicitudes diarias usando colas asíncronas.

## Configuración

### 1. Verificar configuración de colas

La cola está configurada para usar `database` como driver. Verifica en `.env`:

```env
QUEUE_CONNECTION=database
```

### 2. Ejecutar migraciones

Las tablas necesarias ya están creadas:
- `jobs`: Para almacenar los trabajos en cola
- `failed_jobs`: Para trabajos que fallan

### 3. Iniciar el Worker

#### Opción A: Ejecutar manualmente (desarrollo)

```bash
php artisan queue:work database --queue=vehiculos,default --tries=3 --timeout=300
```

#### Opción B: Usar el script proporcionado

```bash
./start-queue-worker.sh
```

#### Opción C: Configurar como servicio systemd (RECOMENDADO - Producción)

**Instalación automática:**
```bash
sudo ./install-queue-worker.sh
```

**Instalación manual:**
1. Copiar el archivo de servicio:
```bash
sudo cp queue-worker.service /etc/systemd/system/laravel-queue-worker.service
```

2. Recargar systemd:
```bash
sudo systemctl daemon-reload
```

3. Habilitar y iniciar el servicio:
```bash
sudo systemctl enable laravel-queue-worker
sudo systemctl start laravel-queue-worker
```

4. Verificar el estado:
```bash
sudo systemctl status laravel-queue-worker
```

**El servicio procesa las colas en este orden:**
- `vehiculos` (prioridad alta)
- `errores` (prioridad media)
- `default` (prioridad baja)

**Características del servicio:**
- ✅ Se reinicia automáticamente si falla (`Restart=always`)
- ✅ Se reinicia después de 1000 jobs o 1 hora (evita memory leaks)
- ✅ Logs en `/var/www/html/api-cdas/storage/logs/queue-worker.log`
- ✅ Inicia automáticamente al arrancar el servidor

#### Opción D: Usar Supervisor (para múltiples workers en alta carga)

Crear archivo `/etc/supervisor/conf.d/laravel-queue-worker.conf`:

```ini
[program:laravel-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/api-cdas/artisan queue:work database --queue=vehiculos,errores,default --tries=3 --timeout=300 --max-jobs=1000 --max-time=3600 --sleep=3 --rest
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/www/html/api-cdas/storage/logs/queue-worker.log
stopwaitsecs=3600
```

Luego ejecutar:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-queue-worker:*
```

## Monitoreo

### Script de monitoreo rápido

```bash
./monitor-queue.sh
```

Este script muestra:
- Estado del servicio systemd
- Procesos activos de queue:work
- Jobs pendientes en cola
- Jobs fallidos
- Últimos logs del worker

### Ver trabajos en cola

```bash
php artisan queue:monitor vehiculos,errores,default
```

### Ver trabajos fallidos

```bash
php artisan queue:failed
```

### Reintentar trabajos fallidos

```bash
php artisan queue:retry all
```

### Limpiar trabajos fallidos

```bash
php artisan queue:flush
```

### Ver logs del worker

```bash
# Logs del servicio systemd
sudo journalctl -u laravel-queue-worker -f

# O ver el archivo de log directamente
tail -f storage/logs/queue-worker.log
```

## Optimización

### Múltiples Workers

Para procesar más de 10,000 solicitudes diarias, se recomienda ejecutar múltiples workers:

- **4-8 workers** para cargas normales
- **8-16 workers** para cargas altas (más de 10,000/día)

Cada worker puede procesar aproximadamente 100-200 trabajos por hora dependiendo de la complejidad.

### Ajustar parámetros según carga

- `--max-jobs`: Número de trabajos antes de reiniciar (evita memory leaks)
- `--max-time`: Tiempo máximo antes de reiniciar
- `--sleep`: Segundos de espera entre trabajos cuando la cola está vacía
- `--tries`: Número de intentos antes de marcar como fallido
- `--timeout`: Tiempo máximo por trabajo

## Troubleshooting

### Los trabajos no se procesan

1. Verificar que el worker esté ejecutándose:
```bash
ps aux | grep queue:work
```

2. Verificar los logs:
```bash
tail -f storage/logs/laravel.log
```

3. Verificar la tabla de jobs:
```sql
SELECT * FROM jobs LIMIT 10;
```

### Trabajos fallan constantemente

1. Ver trabajos fallidos:
```bash
php artisan queue:failed
```

2. Revisar los logs para ver el error específico

3. Ajustar `--tries` y `--timeout` según sea necesario

