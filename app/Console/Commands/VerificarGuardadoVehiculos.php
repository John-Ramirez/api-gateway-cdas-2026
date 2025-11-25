<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Vehiculo;
use App\Models\DataRecord;
use App\Models\VehiculoError;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class VerificarGuardadoVehiculos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vehiculos:verificar-guardado 
                            {--horas=24 : Número de horas hacia atrás para verificar}
                            {--detallado : Mostrar información detallada}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifica que los vehículos se están guardando correctamente en la base de datos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $horas = (int) $this->option('horas');
        $detallado = $this->option('detallado');
        
        $this->info("Verificando guardado de vehículos en las últimas {$horas} horas...");
        $this->newLine();
        
        $fechaInicio = Carbon::now()->subHours($horas);
        
        // 1. Verificar vehículos guardados en la base de datos
        $vehiculosGuardados = Vehiculo::where('created_at', '>=', $fechaInicio)->count();
        
        // 2. Verificar registros en DataRecord (si existe el modelo)
        $dataRecords = 0;
        try {
            if (class_exists(DataRecord::class)) {
                $dataRecords = DataRecord::where('created_at', '>=', $fechaInicio)->count();
            }
        } catch (\Exception $e) {
            // Modelo no existe o no está disponible
        }
        
        // 3. Verificar errores registrados
        $erroresRegistrados = VehiculoError::where('created_at', '>=', $fechaInicio)->count();
        
        // 4. Verificar jobs en cola (usar conexión default para jobs)
        $jobsPendientes = DB::connection()->table('jobs')->count();
        $jobsFallidos = 0;
        try {
            $jobsFallidos = DB::connection()->table('failed_jobs')
                ->where('failed_at', '>=', $fechaInicio->toDateTimeString())
                ->count();
        } catch (\Exception $e) {
            // Tabla puede no existir
        }
        
        // 5. Verificar jobs procesados recientemente (últimas 24 horas)
        $jobsProcesados = 0;
        try {
            $jobsProcesados = DB::connection()->table('jobs')
                ->where('created_at', '>=', $fechaInicio->toDateTimeString())
                ->whereNull('reserved_at')
                ->count();
        } catch (\Exception $e) {
            // Tabla puede no existir
        }
        
        // Mostrar resumen
        $this->info("=== RESUMEN ===");
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Vehículos guardados', $vehiculosGuardados],
                ['Registros en DataRecord', $dataRecords],
                ['Errores registrados', $erroresRegistrados],
                ['Jobs pendientes en cola', $jobsPendientes],
                ['Jobs procesados', $jobsProcesados],
                ['Jobs fallidos', $jobsFallidos],
            ]
        );
        
        // Verificaciones
        $this->newLine();
        $this->info("=== VERIFICACIONES ===");
        
        $problemas = [];
        
        if ($jobsPendientes > 100) {
            $problemas[] = "⚠️  Hay {$jobsPendientes} jobs pendientes en la cola. El worker puede estar lento o detenido.";
        }
        
        if ($jobsFallidos > 0) {
            $problemas[] = "❌ Hay {$jobsFallidos} jobs fallidos. Revisar logs para más detalles.";
        }
        
        if ($vehiculosGuardados === 0 && $dataRecords > 0) {
            $problemas[] = "⚠️  Se registraron datos en DataRecord pero no se guardaron vehículos. Verificar logs del Job.";
        }
        
        if (empty($problemas)) {
            $this->info("✅ Todo parece estar funcionando correctamente.");
        } else {
            foreach ($problemas as $problema) {
                $this->warn($problema);
            }
        }
        
        // Información detallada si se solicita
        if ($detallado) {
            $this->newLine();
            $this->info("=== INFORMACIÓN DETALLADA ===");
            
            // Últimos vehículos guardados
            $ultimosVehiculos = Vehiculo::where('created_at', '>=', $fechaInicio)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(['id', 'placa', 'numero_serie_fisico', 'fecha_hora_inicio_prueba', 'created_at']);
            
            if ($ultimosVehiculos->count() > 0) {
                $this->info("Últimos 10 vehículos guardados:");
                $this->table(
                    ['ID', 'Placa', 'Serial Físico', 'Fecha Inicio Prueba', 'Creado'],
                    $ultimosVehiculos->map(function ($v) {
                        return [
                            $v->id,
                            $v->placa ?? 'N/A',
                            $v->numero_serie_fisico ?? 'N/A',
                            $v->fecha_hora_inicio_prueba ?? 'N/A',
                            $v->created_at->format('Y-m-d H:i:s'),
                        ];
                    })->toArray()
                );
            }
            
            // Últimos errores
            if ($erroresRegistrados > 0) {
                $ultimosErrores = VehiculoError::where('created_at', '>=', $fechaInicio)
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get(['id', 'client_name', 'estado', 'total_vehiculos', 'vehiculos_procesados', 'created_at']);
                
                $this->info("Últimos 5 errores registrados:");
                $this->table(
                    ['ID', 'Cliente', 'Estado', 'Total Vehículos', 'Procesados', 'Creado'],
                    $ultimosErrores->map(function ($e) {
                        return [
                            $e->id,
                            $e->client_name ?? 'N/A',
                            $e->estado ?? 'N/A',
                            $e->total_vehiculos ?? 0,
                            $e->vehiculos_procesados ?? 0,
                            $e->created_at->format('Y-m-d H:i:s'),
                        ];
                    })->toArray()
                );
            }
        }
        
        return Command::SUCCESS;
    }
}
