<?php
/**
 * Script para verificar los registros guardados en vehiculos_errores
 * Uso: php verificar_errores.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = \DB::connection('data_storage');
$schema = config('database.connections.data_storage.search_path', 'public');

echo "========================================\n";
echo "Verificación de vehiculos_errores\n";
echo "========================================\n";
echo "Esquema: {$schema}\n";
echo "Conexión: data_storage\n\n";

try {
    // Verificar si la tabla existe
    $tableExists = $connection->select(
        "SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'vehiculos_errores')",
        [$schema]
    );
    
    if (!$tableExists[0]->exists) {
        echo "❌ ERROR: La tabla 'vehiculos_errores' NO existe en el esquema '{$schema}'\n";
        exit(1);
    }
    
    echo "✅ La tabla existe\n\n";
    
    // Contar registros
    $count = $connection->table('vehiculos_errores')->count();
    echo "Total de registros: {$count}\n\n";
    
    if ($count > 0) {
        // Obtener los últimos 10 registros
        $registros = $connection->table('vehiculos_errores')
            ->select('id', 'client_id', 'client_name', 'estado', 'total_vehiculos', 'vehiculos_procesados', 'created_at')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        echo "Últimos registros:\n";
        echo str_repeat("-", 80) . "\n";
        
        foreach ($registros as $r) {
            echo "ID: {$r->id}\n";
            echo "  Cliente ID: {$r->client_id}\n";
            echo "  Cliente: {$r->client_name}\n";
            echo "  Estado: {$r->estado}\n";
            echo "  Total vehículos: {$r->total_vehiculos}\n";
            echo "  Vehículos procesados: {$r->vehiculos_procesados}\n";
            echo "  Fecha: {$r->created_at}\n";
            echo str_repeat("-", 80) . "\n";
        }
        
        // Verificar si hay datos en json_data
        $conJson = $connection->table('vehiculos_errores')
            ->whereNotNull('json_data')
            ->count();
        
        echo "\nRegistros con json_data: {$conJson}\n";
    } else {
        echo "⚠️  No hay registros en la tabla\n";
    }
    
} catch (\Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n✅ Verificación completada\n";



