<?php

namespace App\Jobs;

use App\Models\Vehiculo;
use App\Models\VehiculoError;
use App\Models\DataRecord;
use App\Traits\GestionVehiculo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProcesarVehiculosJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels, GestionVehiculo;

    public $tries = 3; // Número de intentos antes de fallar
    public $timeout = 300; // 5 minutos de timeout
    public $backoff = [60, 120]; // Esperar 1 min y 2 min entre reintentos

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $dataJson,
        public ?int $clientId,
        public ?string $clientName,
        public string $ipAddress,
        public ?string $userAgent,
        public array $vehiculosTraducidos
    ) {
        //
    }

    /**
     * Execute the job.
     * Este job solo guarda los vehículos válidos (la validación ya se hizo en el controlador)
     */
    public function handle(): void
    {
        try {
            // Los vehículos ya fueron validados en el controlador, solo necesitamos guardarlos
            // Usar el método gestionVehiculo del trait para el guardado completo
            $response = $this->gestionVehiculo($this->dataJson, true, '');
            
            // Guardar en DataRecord para auditoría
            try {
                DataRecord::create([
                    'data' => $this->vehiculosTraducidos,
                    'raw_data' => [
                        'data' => $this->vehiculosTraducidos,
                        'client_id' => $this->clientId,
                        'client_name' => $this->clientName,
                    ],
                    'ip_address' => $this->ipAddress,
                    'user_agent' => $this->userAgent,
                ]);
            } catch (\Exception $e) {
                Log::warning('Error al guardar en DataRecord desde Job: ' . $e->getMessage());
                // No re-lanzar, continuar con el procesamiento
            }

        } catch (\Exception $e) {
            Log::error('Error en ProcesarVehiculosJob al guardar vehículos válidos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'client_id' => $this->clientId,
                'total_vehiculos' => count($this->vehiculosTraducidos),
            ]);
            
            // Guardar el error en la tabla de errores para no perder información
            try {
                VehiculoError::create([
                    'client_id' => $this->clientId,
                    'client_name' => $this->clientName ?? 'N/A',
                    'errores' => ['Error al guardar vehículos válidos: ' . $e->getMessage()],
                    'repetidos' => [],
                    'json_data' => $this->dataJson,
                    'ip_address' => $this->ipAddress,
                    'user_agent' => $this->userAgent,
                    'estado' => 'error',
                    'total_vehiculos' => count($this->vehiculosTraducidos),
                    'vehiculos_procesados' => 0,
                ]);
            } catch (\Exception $saveError) {
                Log::critical('Error crítico al guardar error en VehiculoError: ' . $saveError->getMessage());
            }
            
            throw $e; // Re-lanzar para que el sistema de colas lo maneje
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcesarVehiculosJob falló después de todos los intentos', [
            'client_id' => $this->clientId,
            'error' => $exception->getMessage(),
        ]);
    }
}
