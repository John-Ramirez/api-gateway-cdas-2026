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
        
        // Verificar el tipo actual de la columna
        $columnInfo = \DB::connection($connection)
            ->select("SELECT data_type FROM information_schema.columns WHERE table_schema = ? AND table_name = 'oauth_access_tokens' AND column_name = 'client_id'", [$schema]);
        
        if (!empty($columnInfo) && $columnInfo[0]->data_type === 'uuid') {
            // Cambiar de UUID a bigint para que coincida con oauth_clients.id
            \DB::connection($connection)->statement("
                ALTER TABLE {$schema}.oauth_access_tokens 
                ALTER COLUMN client_id TYPE bigint USING client_id::text::bigint
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = 'api_users';
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        // Revertir a UUID (aunque esto puede fallar si hay datos)
        \DB::connection($connection)->statement("
            ALTER TABLE {$schema}.oauth_access_tokens 
            ALTER COLUMN client_id TYPE uuid USING client_id::text::uuid
        ");
    }
};
