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
        $connection = config('passport.connection', 'api_users');
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        // Verificar si las columnas ya existen
        $columns = \DB::connection($connection)
            ->select("SELECT column_name FROM information_schema.columns WHERE table_schema = ? AND table_name = 'oauth_refresh_tokens' AND column_name IN ('created_at', 'updated_at')", [$schema]);
        
        $existingColumns = array_column($columns, 'column_name');
        
        if (!in_array('created_at', $existingColumns) || !in_array('updated_at', $existingColumns)) {
            Schema::connection($connection)->table('oauth_refresh_tokens', function (Blueprint $table) use ($existingColumns) {
                if (!in_array('created_at', $existingColumns)) {
                    $table->timestamp('created_at')->nullable();
                }
                if (!in_array('updated_at', $existingColumns)) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = config('passport.connection', 'api_users');
        
        Schema::connection($connection)->table('oauth_refresh_tokens', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
    }
};
