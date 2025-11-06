<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehiculoError extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'vehiculos_errores';
    
    protected $fillable = [
        'client_id',
        'client_name',
        'errores',
        'repetidos',
        'json_data',
        'ip_address',
        'user_agent',
        'estado',
        'total_vehiculos',
        'vehiculos_procesados',
    ];
    
    protected $casts = [
        'errores' => 'array',
        'repetidos' => 'array',
        'total_vehiculos' => 'integer',
        'vehiculos_procesados' => 'integer',
    ];
    
    /**
     * Guarda el JSON comprimido usando gzip
     * En PostgreSQL, bytea necesita ser escapado correctamente
     */
    public function setJsonDataAttribute($value)
    {
        if (is_string($value)) {
            // Comprimir el JSON con gzip (nivel 9 = máxima compresión)
            $compressed = gzcompress($value, 9);
        } else {
            $jsonString = json_encode($value);
            $compressed = gzcompress($jsonString, 9);
        }
        
        // En PostgreSQL, necesitamos usar pg_escape_bytea o convertir a hex
        // Usar \x para formato hexadecimal que PostgreSQL entiende
        if (function_exists('pg_escape_bytea')) {
            $this->attributes['json_data'] = pg_escape_bytea($compressed);
        } else {
            // Si no está disponible pg_escape_bytea, usar formato hexadecimal
            // PostgreSQL acepta \x seguido de hex
            $hex = bin2hex($compressed);
            $this->attributes['json_data'] = '\\x' . $hex;
        }
    }
    
    /**
     * Obtiene el JSON descomprimido
     */
    public function getJsonDataAttribute($value)
    {
        if ($value) {
            // En PostgreSQL, bytea puede venir como string o como resource
            if (is_resource($value)) {
                $value = stream_get_contents($value);
            }
            
            // Si viene como string binario, intentar descomprimir directamente
            $decompressed = @gzuncompress($value);
            if ($decompressed === false) {
                // Si falla, puede que venga en formato hexadecimal o escapado
                // Intentar descomprimir de nuevo
                $decompressed = @gzuncompress($value);
                if ($decompressed === false) {
                    // Si aún falla, intentar usar el valor directamente
                    return $value;
                }
            }
            return $decompressed;
        }
        return null;
    }
    
    /**
     * Obtiene el JSON como array
     */
    public function getJsonDataAsArray()
    {
        $json = $this->getJsonDataAttribute($this->attributes['json_data'] ?? null);
        if ($json) {
            $decoded = json_decode($json, true);
            return $decoded !== null ? $decoded : [];
        }
        return null;
    }
}
