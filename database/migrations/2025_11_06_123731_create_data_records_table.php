<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connection = 'data_storage';
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        // Crear el esquema si no existe
        \DB::connection($connection)->statement("CREATE SCHEMA IF NOT EXISTS {$schema}");
        
        // Establecer el search_path para esta conexión
        \DB::connection($connection)->statement("SET search_path TO {$schema}");
        
        // Solo crear la tabla si no existe (verificar en el esquema correcto)
        $tableExists = \DB::connection($connection)
            ->select("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'data_records')", [$schema]);
        
        if (!$tableExists[0]->exists) {
            Schema::connection($connection)->create('data_records', function (Blueprint $table) {
                $table->id();
                $table->json('data')->comment('Datos validados en formato JSON'); // Laravel maneja json/jsonb automáticamente
                $table->json('raw_data')->nullable()->comment('Datos originales recibidos'); // Laravel maneja json/jsonb automáticamente
                $table->string('ip_address', 45)->nullable()->comment('Dirección IP del cliente');
                $table->text('user_agent')->nullable()->comment('User Agent del cliente');
                $table->timestamps();
                
                // Índices para mejorar las consultas
                $table->index('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('data_storage')->dropIfExists('data_records');
    }
};
