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
        $connection = $this->getConnection() ?? 'api_users';
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        // Solo crear la tabla si no existe (verificar en el esquema correcto)
        $tableExists = \DB::connection($connection)
            ->select("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'oauth_refresh_tokens')", [$schema]);
        
        if (!$tableExists[0]->exists) {
            Schema::connection($connection)->create('oauth_refresh_tokens', function (Blueprint $table) {
                $table->char('id', 80)->primary();
                $table->char('access_token_id', 80)->index();
                $table->boolean('revoked');
                $table->dateTime('expires_at')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oauth_refresh_tokens');
    }

    /**
     * Get the migration connection name.
     */
    public function getConnection(): ?string
    {
        return $this->connection ?? config('passport.connection');
    }
};
