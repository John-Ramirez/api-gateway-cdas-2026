#!/bin/bash

# Script para instalar y configurar el worker de colas de Laravel como servicio systemd

echo "=========================================="
echo "Instalación del Queue Worker de Laravel"
echo "=========================================="

# Verificar que estamos en el directorio correcto
if [ ! -f "artisan" ]; then
    echo "❌ Error: No se encontró el archivo artisan. Ejecuta este script desde el directorio raíz del proyecto."
    exit 1
fi

# Verificar permisos
if [ "$EUID" -ne 0 ]; then 
    echo "⚠️  Este script requiere permisos de root (sudo)"
    echo "Ejecuta: sudo ./install-queue-worker.sh"
    exit 1
fi

# Copiar el archivo de servicio
echo "📋 Copiando archivo de servicio..."
cp queue-worker.service /etc/systemd/system/laravel-queue-worker.service

# Crear directorio de logs si no existe
echo "📁 Creando directorio de logs..."
mkdir -p /var/www/html/api-cdas/storage/logs
chown -R www-data:www-data /var/www/html/api-cdas/storage/logs

# Recargar systemd
echo "🔄 Recargando systemd..."
systemctl daemon-reload

# Habilitar el servicio para que inicie automáticamente
echo "✅ Habilitando servicio para inicio automático..."
systemctl enable laravel-queue-worker.service

# Iniciar el servicio
echo "🚀 Iniciando servicio..."
systemctl start laravel-queue-worker.service

# Esperar un momento
sleep 2

# Verificar el estado
echo ""
echo "=========================================="
echo "Estado del servicio:"
echo "=========================================="
systemctl status laravel-queue-worker.service --no-pager

echo ""
echo "=========================================="
echo "Comandos útiles:"
echo "=========================================="
echo "Ver estado:     sudo systemctl status laravel-queue-worker"
echo "Ver logs:       sudo journalctl -u laravel-queue-worker -f"
echo "Reiniciar:      sudo systemctl restart laravel-queue-worker"
echo "Detener:        sudo systemctl stop laravel-queue-worker"
echo "Iniciar:        sudo systemctl start laravel-queue-worker"
echo ""



