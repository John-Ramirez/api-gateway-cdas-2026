# Optimizaciones para 100,000 Solicitudes Diarias

Este documento describe las optimizaciones implementadas para soportar 100,000 solicitudes diarias.

## 1. Logs Diarios

### Configuración
- **Archivo**: `config/logging.php`
- **Cambio**: Configurado para usar logs diarios con fecha en el nombre del archivo
- **Retención**: 30 días (configurable via `LOG_DAILY_DAYS`)
- **Formato**: `laravel-YYYY-MM-DD.log`

### Beneficios
- Archivos de log más manejables
- Rotación automática diaria
- Mejor organización y búsqueda de logs históricos

## 2. Optimizaciones de Base de Datos

### Índices Compuestos
- **Migración**: `2025_01_15_000001_add_performance_indexes_to_vehiculos.php`
- **Índices creados**:
  1. `idx_vehiculos_duplicados`: Índice compuesto para consulta de duplicados
     - Campos: `fecha_hora_inicio_prueba`, `placa`, `numero_serie_fisico`, `numero_consecutivo_prueba`
  2. `idx_vehiculos_placa`: Índice simple para consultas por placa
  3. `idx_vehiculos_fecha_inicio`: Índice para consultas por fecha

### Configuración de Conexión
- **Archivo**: `config/database.php`
- **Optimizaciones**:
  - `PDO::ATTR_EMULATE_PREPARES => false`: Usar prepared statements nativos
  - `PDO::ATTR_TIMEOUT => 30`: Timeout de 30 segundos
  - Pool de conexiones configurable (min: 5, max: 20)

### Consultas Optimizadas
- Uso de `select('id')` en consultas de duplicados para reducir transferencia de datos
- Cambio de `get()` a `first()` cuando solo se necesita un resultado

## 3. Optimizaciones de Procesamiento

### Controlador
- **Archivo**: `app/Http/Controllers/Api/VehiculoController.php`
- Validación síncrona rápida antes de responder
- Procesamiento asíncrono de vehículos válidos mediante Jobs
- Consulta de duplicados optimizada con `select('id')`

### Trait GestionVehiculo
- **Archivo**: `app/Traits/GestionVehiculo.php`
- Procesamiento en chunks de 100 vehículos
- Batch insert para múltiples vehículos
- Manejo de errores mejorado sin interrumpir el procesamiento completo

## 4. Optimizaciones de Colas

### Configuración
- **Archivo**: `config/queue.php`
- `retry_after`: Aumentado a 300 segundos (5 minutos)
- `block_for`: 5 segundos para reducir polling innecesario

### Queue Worker
- **Archivo**: `queue-worker.service`
- `--sleep=1`: Reducido de 3 a 1 segundo para procesamiento más rápido
- `--memory=512`: Límite de memoria explícito
- `--max-jobs=1000`: Reinicio después de 1000 jobs para evitar memory leaks
- `--max-time=3600`: Reinicio cada hora

## 5. Recomendaciones Adicionales

### Infraestructura

1. **Base de Datos PostgreSQL**:
   - Configurar `shared_buffers` adecuadamente (25% de RAM)
   - Ajustar `max_connections` según carga esperada
   - Considerar usar `pgBouncer` para connection pooling
   - Habilitar `log_min_duration_statement` para identificar queries lentas

2. **Servidor Web (Nginx/Apache)**:
   - Configurar worker processes según CPU cores
   - Ajustar `worker_connections` para alta concurrencia
   - Habilitar compresión gzip
   - Configurar timeouts apropiados

3. **PHP-FPM**:
   - Ajustar `pm.max_children` según memoria disponible
   - Configurar `pm.start_servers`, `pm.min_spare_servers`, `pm.max_spare_servers`
   - Considerar usar `pm = ondemand` o `pm = dynamic`

4. **Redis** (si se usa para colas):
   - Configurar persistencia según necesidades
   - Ajustar `maxmemory` y política de eviction
   - Considerar Redis Cluster para alta disponibilidad

### Monitoreo

1. **Métricas a monitorear**:
   - Tiempo de respuesta de la API
   - Tamaño de la cola de jobs
   - Uso de CPU y memoria
   - Conexiones a base de datos
   - Tasa de errores

2. **Herramientas recomendadas**:
   - Laravel Telescope (desarrollo)
   - Laravel Pulse (producción)
   - New Relic / Datadog
   - Prometheus + Grafana

### Escalabilidad Horizontal

1. **Múltiples Workers**:
   - Ejecutar múltiples instancias del queue worker
   - Usar Supervisor para gestionar múltiples procesos
   - Balancear carga entre workers

2. **Load Balancer**:
   - Configurar load balancer (Nginx, HAProxy) para múltiples servidores
   - Session affinity si es necesario
   - Health checks

3. **Base de Datos**:
   - Considerar read replicas para consultas de solo lectura
   - Particionamiento de tablas grandes
   - Archivo de datos antiguos

### Caché

1. **Laravel Cache**:
   - Usar Redis para caché
   - Cachear consultas frecuentes (marcas, líneas, clases, etc.)
   - Implementar cache warming

2. **OPcache**:
   - Habilitar OPcache en PHP
   - Configurar `opcache.memory_consumption` adecuadamente

### Seguridad y Rate Limiting

1. **Rate Limiting**:
   - Implementar rate limiting por cliente/IP
   - Usar Laravel's rate limiter middleware
   - Considerar throttling por endpoint

2. **Autenticación**:
   - Cachear tokens OAuth válidos
   - Implementar token refresh eficiente

## 6. Ejecutar Migraciones

Para aplicar las optimizaciones de base de datos:

```bash
php artisan migrate
```

Esto creará los índices necesarios para mejorar el rendimiento.

## 7. Verificar Configuración

1. Verificar que los logs se están creando diariamente:
```bash
ls -lh storage/logs/
```

2. Verificar índices en base de datos:
```sql
SELECT indexname, indexdef 
FROM pg_indexes 
WHERE tablename = 'conf_vehiculos' 
AND schemaname = 'public';
```

3. Monitorear cola de jobs:
```bash
php artisan queue:monitor
```

## 8. Pruebas de Carga

Recomendado realizar pruebas de carga para validar:
- Tiempo de respuesta bajo carga
- Capacidad de procesamiento
- Identificar cuellos de botella
- Validar escalabilidad

Herramientas recomendadas:
- Apache Bench (ab)
- wrk
- JMeter
- k6

## Notas Finales

- Las optimizaciones están diseñadas para manejar 100k solicitudes diarias (~1.16 solicitudes/segundo promedio, con picos esperados)
- Ajustar parámetros según hardware disponible
- Monitorear constantemente y ajustar según métricas reales
- Considerar escalamiento horizontal si se superan los límites del servidor único

