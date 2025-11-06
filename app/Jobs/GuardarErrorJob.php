<?php

namespace App\Jobs;

use App\Models\VehiculoError;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GuardarErrorJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $tries = 5; // Más intentos para asegurar que no se pierda información
    public $timeout = 120; // 2 minutos de timeout
    public $backoff = [30, 60, 120, 300]; // Backoff exponencial

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $dataJson,
        public ?int $clientId,
        public ?string $clientName,
        public string $ipAddress,
        public ?string $userAgent,
        public array $errores,
        public array $repetidos,
        public string $estado,
        public int $totalVehiculos,
        public int $vehiculosProcesados
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('GuardarErrorJob iniciado', [
                'client_id' => $this->clientId,
                'total_vehiculos' => $this->totalVehiculos,
                'total_errores' => count($this->errores),
                'total_repetidos' => count($this->repetidos),
            ]);
            
            // Comprimir el JSON
            $compressed = gzcompress($this->dataJson, 9);
            
            // Convertir a formato hexadecimal para PostgreSQL bytea
            $hex = bin2hex($compressed);
            
            // Usar parámetros preparados para insertar el bytea de forma segura
            $connection = \DB::connection('data_storage');
            $schema = config('database.connections.data_storage.search_path', 'public');
            
            // Establecer el search_path
            $connection->statement("SET search_path TO {$schema}");
            
            // Insertar usando formato hexadecimal (\x seguido de hex)
            // PostgreSQL acepta este formato para bytea
            // IMPORTANTE: Siempre insertar, sin verificar duplicados, para guardar TODOS los intentos
            $result = $connection->select(
                "INSERT INTO {$schema}.vehiculos_errores 
                (client_id, client_name, errores, repetidos, json_data, ip_address, user_agent, estado, total_vehiculos, vehiculos_procesados, created_at, updated_at) 
                VALUES (?, ?, ?, ?, decode(?, 'hex'), ?, ?, ?, ?, ?, ?, ?)
                RETURNING id",
                [
                    $this->clientId,
                    $this->clientName ?? 'N/A',
                    json_encode($this->errores),
                    json_encode($this->repetidos),
                    $hex, // Usar decode() para convertir hex a bytea
                    $this->ipAddress,
                    $this->userAgent,
                    $this->estado,
                    $this->totalVehiculos,
                    $this->vehiculosProcesados,
                    now(),
                    now(),
                ]
            );
            
            // Obtener el ID del registro insertado para confirmación
            $lastId = $result[0]->id ?? null;
            
            Log::info('Error guardado exitosamente en vehiculos_errores', [
                'id' => $lastId,
                'client_id' => $this->clientId,
                'client_name' => $this->clientName,
                'total_vehiculos' => $this->totalVehiculos,
                'vehiculos_procesados' => $this->vehiculosProcesados,
                'total_errores' => count($this->errores),
                'total_repetidos' => count($this->repetidos),
                'estado' => $this->estado,
                'fecha' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error crítico al guardar en VehiculoError desde Job: ' . $e->getMessage(), [
                'client_id' => $this->clientId,
                'client_name' => $this->clientName,
                'total_vehiculos' => $this->totalVehiculos,
                'trace' => $e->getTraceAsString()
            ]);
            
            // Re-lanzar para que se reintente
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        // Si falla después de todos los intentos, guardar en log crítico
        Log::critical('GuardarErrorJob falló después de todos los intentos - INFORMACIÓN PERDIDA', [
            'client_id' => $this->clientId,
            'client_name' => $this->clientName,
            'total_vehiculos' => $this->totalVehiculos,
            'error' => $exception->getMessage(),
            'json_preview' => substr($this->dataJson, 0, 500), // Primeros 500 caracteres para debugging
        ]);
    }
}
