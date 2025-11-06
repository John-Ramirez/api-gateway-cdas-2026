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
        
        // Solo crear la tabla si no existe
        $tableExists = \DB::connection($connection)
            ->select("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'vehiculos_errores')", [$schema]);
        
        if (!$tableExists[0]->exists) {
            Schema::connection($connection)->create('vehiculos_errores', function (Blueprint $table) {
                $table->id();
                $table->string('client_id')->nullable()->comment('ID del cliente que envió los datos');
                $table->string('client_name')->nullable()->comment('Nombre del cliente/proveedor');
                $table->text('errores')->nullable()->comment('Lista de errores encontrados (JSON)');
                $table->text('repetidos')->nullable()->comment('Lista de vehículos repetidos (JSON)');
                $table->binary('json_data')->comment('JSON comprimido con gzip de los datos recibidos');
                $table->string('ip_address', 45)->nullable()->comment('Dirección IP del cliente');
                $table->text('user_agent')->nullable()->comment('User Agent del cliente');
                $table->string('estado', 20)->default('error')->comment('Estado: error, warning, etc.');
                $table->integer('total_vehiculos')->default(0)->comment('Total de vehículos en el JSON');
                $table->integer('vehiculos_procesados')->default(0)->comment('Vehículos procesados exitosamente');
                $table->timestamps();
                
                // Índices para mejorar las consultas
                $table->index('client_id');
                $table->index('created_at');
                $table->index('estado');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('data_storage')->dropIfExists('vehiculos_errores');
    }
};
