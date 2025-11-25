<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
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
        
        // Establecer el search_path para PostgreSQL
        DB::connection($connection)->statement("SET search_path TO {$schema}, public");
        
        // Índice compuesto para optimizar la consulta de tokens activos por cliente
        // Usado en: WHERE client_id = ? AND revoked = false AND (expires_at IS NULL OR expires_at > ?)
        $indexName1 = 'idx_oauth_access_tokens_client_revoked_expires';
        $indexExists1 = DB::connection($connection)
            ->select("SELECT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = ? AND tablename = 'oauth_access_tokens' AND indexname = ?)", [$schema, $indexName1]);
        
        if (!$indexExists1[0]->exists) {
            DB::connection($connection)->statement("
                CREATE INDEX {$indexName1} 
                ON {$schema}.oauth_access_tokens (client_id, revoked, expires_at NULLS LAST, created_at)
                WHERE revoked = false
            ");
        }
        
        // Índice adicional para la ordenación por created_at
        $indexName2 = 'idx_oauth_access_tokens_client_created';
        $indexExists2 = DB::connection($connection)
            ->select("SELECT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = ? AND tablename = 'oauth_access_tokens' AND indexname = ?)", [$schema, $indexName2]);
        
        if (!$indexExists2[0]->exists) {
            DB::connection($connection)->statement("
                CREATE INDEX {$indexName2} 
                ON {$schema}.oauth_access_tokens (client_id, created_at, id)
                WHERE revoked = false
            ");
        }
        
        // Índice para oauth_refresh_tokens
        $indexName3 = 'idx_oauth_refresh_tokens_access_token_revoked';
        $indexExists3 = DB::connection($connection)
            ->select("SELECT EXISTS (SELECT 1 FROM pg_indexes WHERE schemaname = ? AND tablename = 'oauth_refresh_tokens' AND indexname = ?)", [$schema, $indexName3]);
        
        if (!$indexExists3[0]->exists) {
            DB::connection($connection)->statement("
                CREATE INDEX {$indexName3} 
                ON {$schema}.oauth_refresh_tokens (access_token_id, revoked)
                WHERE revoked = false
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $connection = config('passport.connection', 'api_users');
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        DB::connection($connection)->statement("SET search_path TO {$schema}, public");
        
        DB::connection($connection)->statement("DROP INDEX IF EXISTS {$schema}.idx_oauth_access_tokens_client_revoked_expires");
        DB::connection($connection)->statement("DROP INDEX IF EXISTS {$schema}.idx_oauth_access_tokens_client_created");
        DB::connection($connection)->statement("DROP INDEX IF EXISTS {$schema}.idx_oauth_refresh_tokens_access_token_revoked");
    }
};
