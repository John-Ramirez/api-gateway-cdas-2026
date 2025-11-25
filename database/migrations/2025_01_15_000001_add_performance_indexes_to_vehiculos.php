<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Agrega índices compuestos para optimizar las consultas de duplicados
     * y mejorar el rendimiento con 100k solicitudes diarias
     */
    public function up(): void
    {
        $connection = 'data_storage';
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        // Establecer el search_path
        DB::connection($connection)->statement("SET search_path TO {$schema}");
        
        // Verificar si la tabla existe
        $tableExists = DB::connection($connection)
            ->select("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'conf_vehiculos')", [$schema]);
        
        if ($tableExists[0]->exists) {
            // Índice compuesto para la consulta de duplicados
            // Esta es la consulta más crítica: fecha_hora_inicio_prueba, placa, numero_serie_fisico, numero_consecutivo_prueba
            $indexName = 'idx_vehiculos_duplicados';
            $indexExists = DB::connection($connection)
                ->select("SELECT EXISTS (SELECT FROM pg_indexes WHERE schemaname = ? AND tablename = 'conf_vehiculos' AND indexname = ?)", [$schema, $indexName]);
            
            if (!$indexExists[0]->exists) {
                DB::connection($connection)->statement("
                    CREATE INDEX {$indexName} 
                    ON {$schema}.conf_vehiculos 
                    (fecha_hora_inicio_prueba, placa, numero_serie_fisico, numero_consecutivo_prueba)
                ");
            }
            
            // Índice adicional para consultas por placa (muy común)
            $indexNamePlaca = 'idx_vehiculos_placa';
            $indexExistsPlaca = DB::connection($connection)
                ->select("SELECT EXISTS (SELECT FROM pg_indexes WHERE schemaname = ? AND tablename = 'conf_vehiculos' AND indexname = ?)", [$schema, $indexNamePlaca]);
            
            if (!$indexExistsPlaca[0]->exists) {
                DB::connection($connection)->statement("
                    CREATE INDEX {$indexNamePlaca} 
                    ON {$schema}.conf_vehiculos 
                    (placa)
                ");
            }
            
            // Índice para fecha_hora_inicio_prueba (usado en consultas de indicadores)
            $indexNameFecha = 'idx_vehiculos_fecha_inicio';
            $indexExistsFecha = DB::connection($connection)
                ->select("SELECT EXISTS (SELECT FROM pg_indexes WHERE schemaname = ? AND tablename = 'conf_vehiculos' AND indexname = ?)", [$schema, $indexNameFecha]);
            
            if (!$indexExistsFecha[0]->exists) {
                DB::connection($connection)->statement("
                    CREATE INDEX {$indexNameFecha} 
                    ON {$schema}.conf_vehiculos 
                    (fecha_hora_inicio_prueba)
                ");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = 'data_storage';
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        DB::connection($connection)->statement("SET search_path TO {$schema}");
        
        // Eliminar los índices creados
        DB::connection($connection)->statement("DROP INDEX IF EXISTS {$schema}.idx_vehiculos_duplicados");
        DB::connection($connection)->statement("DROP INDEX IF EXISTS {$schema}.idx_vehiculos_placa");
        DB::connection($connection)->statement("DROP INDEX IF EXISTS {$schema}.idx_vehiculos_fecha_inicio");
    }
};



