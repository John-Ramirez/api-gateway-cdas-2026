#!/bin/bash

# Script para iniciar el worker de colas de Laravel
# Este script debe ejecutarse como un servicio o con supervisor/systemd

cd /var/www/html/api-cdas

# Ejecutar el worker de colas
# --queue=vehiculos,errores,default: procesa primero 'vehiculos', luego 'errores', luego 'default'
# --tries=3: número de intentos antes de marcar como fallido
# --timeout=300: timeout de 5 minutos por job
# --max-jobs=1000: reiniciar después de 1000 jobs para evitar memory leaks
# --max-time=3600: reiniciar después de 1 hora
# --sleep=3: esperar 3 segundos cuando la cola está vacía
# --rest: reiniciar automáticamente después de max-jobs o max-time
php artisan queue:work database \
    --queue=vehiculos,errores,default \
    --tries=3 \
    --timeout=300 \
    --max-jobs=1000 \
    --max-time=3600 \
    --sleep=3 \
    --rest \
    --quiet

