# 📊 REPORTE DE ESTADO DEL SERVIDOR Y API CDAS

**Fecha de Verificación:** 18 de Febrero 2026, 11:20 AM  
**Servidor:** 192.168.175.77  
**Proyecto:** API CDAS (Control de Emisiones y Calidad del Aire)

---

## ✅ RESUMEN EJECUTIVO

**Estado General:** 🟢 **OPERATIVO**

Todos los servicios principales están funcionando correctamente. La API está procesando solicitudes activamente y los sistemas de respaldo (colas, base de datos) están operativos.

---

## 🖥️ ESTADO DEL SERVIDOR

### Información del Sistema
- **Uptime:** 44 días, 18 horas, 39 minutos
- **Load Average:** 2.95, 1.75, 1.16 (últimos 1, 5, 15 minutos)
- **Memoria Total:** 3.8 GB
- **Memoria Usada:** 2.6 GB (68%)
- **Memoria Disponible:** 1.3 GB
- **Swap Usado:** 475 MB / 4.0 GB
- **Disco:** 18 GB usado / 60 GB total (30% usado, 43 GB libres)

### Estado de los Servicios

#### ✅ Apache HTTP Server
- **Estado:** 🟢 **ACTIVO Y FUNCIONANDO**
- **Proceso Principal:** PID 511717
- **Tiempo Activo:** Desde 17 de Febrero 2026, 06:43:17 (1 día 4 horas)
- **Procesos Hijos:** 4 procesos activos
- **Memoria:** 24.1 MB (pico: 32.4 MB)
- **CPU:** 42 minutos 35 segundos de tiempo total
- **Configuración:** VirtualHost configurado en `/etc/apache2/sites-available/api-cdas.conf`
- **DocumentRoot:** `/var/www/html/api-cdas/public`

#### ✅ PHP-FPM
- **Estado:** 🟢 **ACTIVO Y FUNCIONANDO**
- **Versión:** PHP 8.4
- **Proceso Master:** PID 511868
- **Procesos Worker:** 9 procesos activos procesando solicitudes
- **Memoria Total:** ~450 MB (distribuida entre workers)

#### ✅ Queue Worker (Laravel)
- **Estado:** 🟢 **ACTIVO Y FUNCIONANDO**
- **Proceso:** PID 531615
- **Comando:** `php artisan queue:work database --queue=vehiculos,errores,default`
- **Configuración:**
  - Intentos máximos: 3
  - Timeout: 300 segundos
  - Max jobs: 1000
  - Max time: 3600 segundos
  - Sleep: 3 segundos
- **Colas Monitoreadas:**
  - `database:vehiculos` - ✅ 0 trabajos pendientes
  - `database:errores` - ✅ 0 trabajos pendientes
  - `database:default` - ✅ 0 trabajos pendientes

#### ⚠️ PostgreSQL
- **Estado:** ⚠️ **NO LOCAL** (Base de datos remota)
- **Servidor Remoto:** 192.168.175.67:5432
- **Conexiones Configuradas:**
  - `api_users` (esquema: `sda_gateway_pruebas`) - ✅ **CONECTADO**
  - `data_storage` (esquema: `fuentes_moviles_pruebas`) - ✅ **CONECTADO**

---

## 🔌 ESTADO DE LA API

### Información de la Aplicación
- **Framework:** Laravel 12.37.0
- **PHP Version:** 8.4.14
- **Composer Version:** 2.7.1
- **Entorno:** Production
- **Debug Mode:** OFF ✅
- **URL Base:** `dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/`
- **Timezone:** America/Bogota
- **Locale:** es (Español)

### Estado de Configuración
- ✅ **Config Cache:** CACHED
- ✅ **Views Cache:** CACHED
- ⚠️ **Routes Cache:** NOT CACHED (considerar cachear para producción)
- ⚠️ **Events Cache:** NOT CACHED
- ⚠️ **public/storage:** NOT LINKED (verificar si se necesita)

### Drivers y Servicios
- **Broadcasting:** log
- **Cache:** database
- **Database:** pgsql
- **Logs:** stack / daily
- **Mail:** log
- **Queue:** database
- **Session:** database

### Endpoints Disponibles
La API tiene **30+ endpoints** configurados, incluyendo:

#### Endpoints Principales:
- `POST /api/gestionarVehiculo` - Gestión de vehículos
- `POST /api/oauth/token` - Autenticación OAuth 2.0

#### Endpoints de Sincronización (BlueSky):
- `POST /api/sincronizarMarcas`
- `POST /api/sincronizarLineas`
- `POST /api/sincronizarClases`
- `POST /api/sincronizarTiposCombustible`
- `POST /api/sincronizarTiposServicio`
- `POST /api/sincronizarEquipos`
- `POST /api/sincronizarCda`
- `POST /api/sincronizarUsuarios`
- Y 20+ endpoints adicionales de sincronización

---

## 📊 ESTADO DE LAS COLAS

### Trabajos en Cola
- **Trabajos Pendientes:** 0 ✅
- **Trabajos Retrasados:** 0 ✅
- **Trabajos Reservados:** 0 ✅

### Trabajos Fallidos
- **Total de Trabajos Fallidos:** 20+ trabajos
- **Último Trabajo Fallido:** 2025-12-04 19:45:57
- **Tipos de Trabajos Fallidos:**
  - `App\Jobs\GuardarErrorJob` (2 trabajos recientes)
  - `App\Jobs\ProcesarVehiculosJob` (18+ trabajos antiguos)

**Nota:** Los trabajos fallidos más recientes son de diciembre 2025. Los trabajos antiguos pueden ser de pruebas iniciales.

### Actividad Reciente del Queue Worker
El worker está procesando trabajos activamente:
- Última actividad: 18 de Febrero 2026, 11:20:26
- Trabajos procesados: `GuardarErrorJob` (múltiples ejecuciones exitosas)
- Tiempo promedio de procesamiento: ~10-17 ms por trabajo

---

## 📝 LOGS Y MONITOREO

### Archivos de Log
- **Log Principal (Hoy):** `storage/logs/laravel-2026-02-18.log` - 90 MB
- **Log Principal (Ayer):** `storage/logs/laravel-2026-02-17.log` - 194 MB
- **Log de Queue Worker:** `storage/logs/queue-worker.log` - 210 MB

### Actividad Reciente en Logs
Los logs muestran actividad normal:
- ✅ Tokens OAuth siendo generados correctamente
- ✅ Endpoint `/api/gestionarVehiculo` procesando solicitudes
- ✅ Middleware de autenticación funcionando correctamente
- ✅ No se detectaron errores críticos en los últimos registros

### Análisis de Errores
- **Errores Recientes:** No se encontraron errores críticos en los últimos registros
- **Excepciones:** Ninguna excepción reciente detectada
- **Fallos:** Solo trabajos fallidos antiguos (diciembre 2025)

---

## 🔐 CONEXIONES A BASE DE DATOS

### Conexión `api_users`
- **Estado:** ✅ **CONECTADO**
- **Host:** 192.168.175.67:5432
- **Base de Datos:** sda
- **Esquema:** sda_gateway_pruebas
- **Usuario:** postgres

### Conexión `data_storage`
- **Estado:** ✅ **CONECTADO**
- **Host:** 192.168.175.67:5432
- **Base de Datos:** sda
- **Esquema:** fuentes_moviles_pruebas
- **Usuario:** postgres

**Nota:** Ambas conexiones están funcionando correctamente y responden a consultas de prueba.

---

## ⚠️ OBSERVACIONES Y RECOMENDACIONES

### ⚠️ Puntos de Atención

1. **Trabajos Fallidos en Cola**
   - Hay 20+ trabajos fallidos en la cola
   - La mayoría son antiguos (noviembre-diciembre 2025)
   - **Recomendación:** Revisar y limpiar trabajos fallidos antiguos con:
     ```bash
     php artisan queue:flush
     ```

2. **Cache de Rutas No Activado**
   - Las rutas no están cacheadas
   - **Recomendación:** Para producción, considerar cachear rutas:
     ```bash
     php artisan route:cache
     ```

3. **Tamaño de Logs**
   - Los logs están creciendo significativamente (90 MB hoy, 194 MB ayer)
   - **Recomendación:** Implementar rotación de logs más agresiva o limpiar logs antiguos

4. **public/storage No Enlazado**
   - El enlace simbólico de storage público no está configurado
   - **Recomendación:** Si se necesita almacenamiento público, ejecutar:
     ```bash
     php artisan storage:link
     ```

### ✅ Puntos Positivos

1. ✅ Todos los servicios principales están funcionando
2. ✅ Las conexiones a base de datos están operativas
3. ✅ El queue worker está procesando trabajos correctamente
4. ✅ No hay errores críticos en los logs recientes
5. ✅ La API está procesando solicitudes activamente
6. ✅ El servidor tiene recursos disponibles (43 GB libres, 1.3 GB RAM disponible)
7. ✅ El sistema está estable (44 días de uptime)

---

## 📈 MÉTRICAS DE RENDIMIENTO

### Recursos del Sistema
- **CPU Load:** 2.95 (moderado, aceptable para el sistema)
- **Memoria:** 68% usado (dentro de parámetros normales)
- **Disco:** 30% usado (excelente margen disponible)
- **Swap:** 12% usado (uso moderado)

### Rendimiento de la API
- **Queue Worker:** Procesando trabajos en ~10-17 ms promedio
- **Colas:** Sin trabajos pendientes (procesamiento eficiente)
- **Logs:** Actividad constante indica uso activo de la API

---

## 🔧 COMANDOS ÚTILES PARA MONITOREO

### Verificar Estado de Servicios
```bash
systemctl status apache2
systemctl status php8.4-fpm
ps aux | grep "queue:work"
```

### Monitorear Colas
```bash
php artisan queue:monitor database:vehiculos,database:errores,database:default
php artisan queue:failed
```

### Verificar Conexiones de Base de Datos
```bash
php artisan tinker --execute="DB::connection('api_users')->select('SELECT 1'); DB::connection('data_storage')->select('SELECT 1');"
```

### Ver Logs en Tiempo Real
```bash
tail -f storage/logs/laravel-$(date +%Y-%m-%d).log
tail -f storage/logs/queue-worker.log
```

### Verificar Rutas de la API
```bash
php artisan route:list --path=api
```

---

## ✅ CONCLUSIÓN

**Estado General:** 🟢 **SISTEMA OPERATIVO Y FUNCIONANDO CORRECTAMENTE**

La API CDAS está funcionando correctamente con todos los servicios principales activos. Las conexiones a base de datos están operativas, el queue worker está procesando trabajos eficientemente, y no se detectaron errores críticos en los logs recientes.

El servidor tiene recursos adecuados y el sistema muestra estabilidad (44 días de uptime). Las recomendaciones mencionadas son mejoras opcionales para optimizar aún más el rendimiento.

---

**Generado el:** 18 de Febrero 2026, 11:20 AM  
**Por:** Sistema de Monitoreo API CDAS
