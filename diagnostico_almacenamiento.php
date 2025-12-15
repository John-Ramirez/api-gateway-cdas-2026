<?php

use Illuminate\Support\Facades\DB;
use App\Models\Vehiculo;
use Carbon\Carbon;

require __DIR__ . '/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require __DIR__ . '/bootstrap/app.php';

/** @var \Illuminate\Contracts\Console\Kernel $kernel */
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Asegurar que usamos la conexión correcta
$connectionName = 'data_storage';
$connection = DB::connection($connectionName);

// Obtener schema configurado para data_storage
$schema = config('database.connections.' . $connectionName . '.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));

// Normalizar schema (puede venir con múltiples separados por coma)
if (str_contains($schema, ',')) {
    $schema = explode(',', $schema)[0];
}
$schema = trim($schema);

echo "=== Diagnóstico de Almacenamiento de Pruebas (conf_vehiculos) ===\n\n";

// 1. Total de pruebas registradas
$totalPruebas = Vehiculo::on($connectionName)->count();

// 2. Pruebas desde el 1 de octubre del año actual
$hoy = Carbon::now();
$inicioPeriodo = Carbon::create($hoy->year, 10, 1, 0, 0, 0, $hoy->timezone);

$pruebasDesdeOctubre = Vehiculo::on($connectionName)
    ->whereBetween('fecha_hora_inicio_prueba', [
        $inicioPeriodo->copy()->startOfDay()->toDateTimeString(),
        $hoy->copy()->endOfDay()->toDateTimeString(),
    ])
    ->count();

$diasPeriodo = $inicioPeriodo->diffInDays($hoy) ?: 1;
$promedioDiarioDesdeOctubre = $pruebasDesdeOctubre / $diasPeriodo;

// 3. Tamaño real en disco de la tabla de pruebas
$tablaFullName = sprintf('"%s".conf_vehiculos', $schema);

$sizeRow = $connection->selectOne("
    SELECT 
        pg_total_relation_size(:tabla) AS bytes,
        pg_size_pretty(pg_total_relation_size(:tabla)) AS human
", ['tabla' => $tablaFullName]);

$tamanoTablaBytes = $sizeRow->bytes ?? 0;
$tamanoTablaHumano = $sizeRow->human ?? '0 bytes';

$bytesPorPrueba = $totalPruebas > 0 ? $tamanoTablaBytes / $totalPruebas : 0;

// 4. Tamaño estimado de la base de datos completa (misma conexión)
$dbSizeRow = $connection->selectOne("
    SELECT 
        pg_database_size(current_database()) AS bytes,
        pg_size_pretty(pg_database_size(current_database())) AS human
");
$tamanoDbBytes = $dbSizeRow->bytes ?? 0;
$tamanoDbHumano = $dbSizeRow->human ?? '0 bytes';

// 5. Espacio en disco del servidor (asumiendo mismo servidor que la app)
$diskRoot = '/';
$diskTotal = @disk_total_space($diskRoot);
$diskFree = @disk_free_space($diskRoot);

function humanBytes($bytes): string {
    if ($bytes <= 0) {
        return '0 B';
    }
    $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    $power = (int) floor(log($bytes, 1024));
    $power = min($power, count($units) - 1);
    return number_format($bytes / (1024 ** $power), 2) . ' ' . $units[$power];
}

$diskTotalHuman = $diskTotal !== false ? humanBytes($diskTotal) : 'N/D';
$diskFreeHuman = $diskFree !== false ? humanBytes($diskFree) : 'N/D';

// 6. Estimación de capacidad restante para más pruebas
$pruebasAdicionalesPosibles = 0;
if ($bytesPorPrueba > 0 && $diskFree !== false) {
    $pruebasAdicionalesPosibles = (int) floor($diskFree / $bytesPorPrueba);
}

// 7. Proyección de tiempo restante (en días) al ritmo observado y con crecimiento anual del 15%
$diasCapacidadRestante = 0;
if ($promedioDiarioDesdeOctubre > 0 && $pruebasAdicionalesPosibles > 0) {
    // Ritmo actual (sin crecimiento)
    $diasCapacidadRestante = (int) floor($pruebasAdicionalesPosibles / $promedioDiarioDesdeOctubre);
}

// Ajuste por crecimiento anual del 15% (mayor consumo => menos días de capacidad)
$factorCrecimientoAnual = 1.15;
$promedioDiarioAjustado = $promedioDiarioDesdeOctubre * $factorCrecimientoAnual;
$diasCapacidadRestanteAjustado = 0;
if ($promedioDiarioAjustado > 0 && $pruebasAdicionalesPosibles > 0) {
    $diasCapacidadRestanteAjustado = (int) floor($pruebasAdicionalesPosibles / $promedioDiarioAjustado);
}

echo "1) Tamaño actual de la tabla de pruebas (conf_vehiculos)\n";
echo "   - Esquema: {$schema}\n";
echo "   - Tamaño total tabla: {$tamanoTablaHumano} ({$tamanoTablaBytes} bytes)\n";
echo "   - Total de pruebas registradas: {$totalPruebas}\n";
echo "   - Tamaño promedio por prueba: " . ($bytesPorPrueba > 0 ? humanBytes($bytesPorPrueba) . " (" . (int)$bytesPorPrueba . " bytes)" : "N/D") . "\n\n";

echo "2) Actividad desde el 1 de octubre del año actual\n";
echo "   - Periodo analizado: " . $inicioPeriodo->toDateString() . " a " . $hoy->toDateString() . " ({$diasPeriodo} días)\n";
echo "   - Pruebas en el periodo: {$pruebasDesdeOctubre}\n";
echo "   - Promedio diario (desde octubre): " . number_format($promedioDiarioDesdeOctubre, 2) . " pruebas/día\n\n";

echo "3) Tamaño actual de la base de datos (conexión data_storage)\n";
echo "   - Tamaño total BD: {$tamanoDbHumano} ({$tamanoDbBytes} bytes)\n\n";

echo "4) Capacidad de disco del servidor (filesystem {$diskRoot})\n";
echo "   - Espacio total: {$diskTotalHuman}\n";
echo "   - Espacio libre: {$diskFreeHuman}\n\n";

echo "5) Estimación de capacidad restante para pruebas\n";
echo "   - Tamaño promedio por prueba: " . ($bytesPorPrueba > 0 ? humanBytes($bytesPorPrueba) : "N/D") . "\n";
echo "   - Pruebas adicionales posibles (estimado): {$pruebasAdicionalesPosibles}\n";
echo "   - Días estimados de capacidad al ritmo actual: {$diasCapacidadRestante} días\n";
echo "   - Días estimados de capacidad con crecimiento anual del 15%: {$diasCapacidadRestanteAjustado} días\n";


