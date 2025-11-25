#!/bin/bash

# Script para monitorear el estado de las colas y el worker

cd /var/www/html/api-cdas

echo "=========================================="
echo "Monitoreo de Colas Laravel"
echo "=========================================="
echo ""

# Verificar si el servicio está activo
if systemctl is-active --quiet laravel-queue-worker; then
    echo "✅ Servicio systemd: ACTIVO"
else
    echo "❌ Servicio systemd: INACTIVO"
fi

echo ""

# Verificar procesos en ejecución
PROCESSES=$(ps aux | grep "queue:work" | grep -v grep | wc -l)
echo "📊 Procesos de queue:work en ejecución: $PROCESSES"

if [ "$PROCESSES" -gt 0 ]; then
    echo "Procesos activos:"
    ps aux | grep "queue:work" | grep -v grep
fi

echo ""

# Contar jobs en cola
JOBS_PENDING=$(php artisan tinker --execute="echo \DB::table('jobs')->count();" 2>/dev/null | tail -1)
echo "📋 Jobs pendientes en cola: $JOBS_PENDING"

# Contar jobs fallidos
JOBS_FAILED=$(php artisan tinker --execute="echo \DB::table('failed_jobs')->count();" 2>/dev/null | tail -1)
echo "❌ Jobs fallidos: $JOBS_FAILED"

echo ""

# Ver últimos logs del worker
echo "📝 Últimas 10 líneas del log del worker:"
if [ -f "storage/logs/queue-worker.log" ]; then
    tail -10 storage/logs/queue-worker.log
else
    echo "   (No hay log disponible aún)"
fi

echo ""
echo "=========================================="



