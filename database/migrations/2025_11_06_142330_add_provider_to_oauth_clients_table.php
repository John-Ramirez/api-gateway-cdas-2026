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
        $connection = 'api_users';
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        // Verificar si las columnas existen antes de agregarlas
        $columns = \DB::connection($connection)
            ->select("SELECT column_name FROM information_schema.columns WHERE table_schema = ? AND table_name = 'oauth_clients'", [$schema]);
        
        $existingColumns = array_column($columns, 'column_name');
        
        Schema::connection($connection)->table('oauth_clients', function (Blueprint $table) use ($existingColumns) {
            // Agregar provider si no existe
            if (!in_array('provider', $existingColumns)) {
                $table->string('provider')->nullable()->after('secret');
            }
            
            // Agregar redirect_uris si no existe (la tabla tiene redirect)
            if (!in_array('redirect_uris', $existingColumns) && in_array('redirect', $existingColumns)) {
                $table->text('redirect_uris')->nullable()->after('redirect');
            }
            
            // Agregar grant_types si no existe
            if (!in_array('grant_types', $existingColumns)) {
                $table->text('grant_types')->nullable()->after('redirect_uris');
            }
        });
        
        // Migrar datos de redirect a redirect_uris si es necesario
        if (in_array('redirect', $existingColumns)) {
            \DB::connection($connection)->statement("
                UPDATE {$schema}.oauth_clients 
                SET redirect_uris = COALESCE(redirect_uris, redirect, 'http://localhost')
                WHERE redirect_uris IS NULL OR redirect_uris = ''
            ");
        } else {
            // Si no existe redirect, establecer un valor por defecto
            \DB::connection($connection)->statement("
                UPDATE {$schema}.oauth_clients 
                SET redirect_uris = 'http://localhost'
                WHERE redirect_uris IS NULL OR redirect_uris = ''
            ");
        }
        
        // Establecer grant_types basado en los flags existentes
        \DB::connection($connection)->statement("
            UPDATE {$schema}.oauth_clients 
            SET grant_types = CASE 
                WHEN password_client = true THEN 'password'
                WHEN personal_access_client = true THEN 'personal_access'
                ELSE 'client_credentials'
            END
            WHERE grant_types IS NULL OR grant_types = ''
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = 'api_users';
        
        Schema::connection($connection)->table('oauth_clients', function (Blueprint $table) {
            $table->dropColumn(['provider', 'redirect_uris', 'grant_types']);
        });
    }
};
