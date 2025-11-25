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
        $vehiculosGuardados = 0;
        $vehiculosConError = 0;
        $totalVehiculos = count($this->vehiculosTraducidos);
        
        try {
            // Obtener los identificadores únicos de los vehículos antes del guardado para validación
            $identificadoresAntes = [];
            foreach ($this->vehiculosTraducidos as $vehiculo) {
                $placa = $vehiculo['placa'] ?? null;
                $fechaInicio = $vehiculo['fecha_hora_inicio_prueba'] ?? null;
                $serialFisico = $vehiculo['numero_serie_fisico'] ?? null;
                $consecutivo = $vehiculo['numero_consecutivo_prueba'] ?? null;
                
                if ($placa && $fechaInicio && $serialFisico && $consecutivo) {
                    $identificadoresAntes[] = [
                        'placa' => $placa,
                        'fecha_hora_inicio_prueba' => $fechaInicio,
                        'numero_serie_fisico' => $serialFisico,
                        'numero_consecutivo_prueba' => $consecutivo,
                    ];
                }
            }
            
            // Los vehículos ya fueron validados en el controlador, solo necesitamos guardarlos
            // Usar el método gestionVehiculo del trait para el guardado completo
            // Pasar el clientId para marcar b_herramienta = true si es el usuario 5 (BlueSky)
            $response = $this->gestionVehiculo($this->dataJson, true, '', $this->clientId);
            
            // Validar que la respuesta indica éxito
            $responseData = null;
            if ($response instanceof \Illuminate\Http\JsonResponse) {
                $responseData = json_decode($response->getContent(), true);
            } elseif (is_array($response)) {
                $responseData = $response;
            }
            
            // Verificar que los vehículos se guardaron correctamente consultando la base de datos
            $vehiculosGuardados = 0;
            foreach ($identificadoresAntes as $identificador) {
                $vehiculoExistente = Vehiculo::where('placa', $identificador['placa'])
                    ->where('fecha_hora_inicio_prueba', $identificador['fecha_hora_inicio_prueba'])
                    ->where('numero_serie_fisico', $identificador['numero_serie_fisico'])
                    ->where('numero_consecutivo_prueba', $identificador['numero_consecutivo_prueba'])
                    ->exists();
                
                if ($vehiculoExistente) {
                    $vehiculosGuardados++;
                } else {
                    $vehiculosConError++;
                    // Error ya se guarda en BD, no registrar en log
                }
            }
            
            // Si no se guardó ningún vehículo pero había vehículos para guardar, es un error crítico
            if ($vehiculosGuardados === 0 && $totalVehiculos > 0) {
                throw new \Exception("No se guardó ningún vehículo de {$totalVehiculos} vehículos procesados. Verificar logs para más detalles.");
            }
            
            // Guardar en DataRecord para auditoría
            try {
                DataRecord::create([
                    'data' => $this->vehiculosTraducidos,
                    'raw_data' => [
                        'data' => $this->vehiculosTraducidos,
                        'client_id' => $this->clientId,
                        'client_name' => $this->clientName,
                        'vehiculos_guardados' => $vehiculosGuardados,
                        'vehiculos_con_error' => $vehiculosConError,
                    ],
                    'ip_address' => $this->ipAddress,
                    'user_agent' => $this->userAgent,
                ]);
            } catch (\Exception $e) {
                // Error no crítico, no registrar en log
                // No re-lanzar, continuar con el procesamiento
            }

        } catch (\Exception $e) {
            // Error ya se guarda en BD, no registrar en log
            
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
                    'total_vehiculos' => $totalVehiculos,
                    'vehiculos_procesados' => $vehiculosGuardados,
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
