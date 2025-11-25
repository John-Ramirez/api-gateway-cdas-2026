<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Token;

class ReiniciarTokens extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reiniciar-tokens 
                            {--confirm : Confirmar la acción sin preguntar}
                            {--client= : Revocar tokens solo de un cliente específico}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Revoca todos los tokens de acceso OAuth activos, forzando a los clientes a generar nuevos tokens';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $connection = config('passport.connection', 'api_users');
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        $this->info("=== REINICIO DE TOKENS OAUTH ===");
        $this->info("Conexión: {$connection}");
        $this->info("Schema: {$schema}");
        $this->newLine();
        
        // Establecer el search_path para PostgreSQL
        DB::connection($connection)->statement("SET search_path TO {$schema}, public");
        
        // Verificar si hay tokens activos
        $tokensActivos = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', false)
            ->where(function($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            });
        
        // Si se especificó un cliente, filtrar por cliente
        if ($this->option('client')) {
            $tokensActivos->where('client_id', $this->option('client'));
            $this->info("Filtrando tokens del cliente: {$this->option('client')}");
        }
        
        $totalTokens = $tokensActivos->count();
        
        if ($totalTokens === 0) {
            $this->info("✅ No hay tokens activos para revocar.");
            return 0;
        }
        
        $this->warn("⚠️  Se encontraron {$totalTokens} token(s) activo(s) que serán revocados.");
        $this->newLine();
        
        // Mostrar estadísticas
        $tokensPorCliente = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', false)
            ->where(function($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->when($this->option('client'), function($query) {
                $query->where('client_id', $this->option('client'));
            })
            ->select('client_id', DB::raw('count(*) as total'))
            ->groupBy('client_id')
            ->get();
        
        if ($tokensPorCliente->count() > 0) {
            $this->info("Tokens por cliente:");
            $this->table(
                ['Client ID', 'Total Tokens'],
                $tokensPorCliente->map(function($item) {
                    return [$item->client_id, $item->total];
                })->toArray()
            );
            $this->newLine();
        }
        
        // Confirmar acción
        if (!$this->option('confirm')) {
            if (!$this->confirm('¿Está seguro de que desea revocar TODOS los tokens activos? Esto forzará a todos los clientes a generar nuevos tokens.')) {
                $this->info("Operación cancelada.");
                return 0;
            }
        }
        
        // Revocar todos los tokens activos
        $this->info("Revocando tokens...");
        
        $tokensRevocados = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', false)
            ->where(function($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->when($this->option('client'), function($query) {
                $query->where('client_id', $this->option('client'));
            })
            ->update([
                'revoked' => true,
                'updated_at' => now()
            ]);
        
        // También revocar refresh tokens asociados
        // Primero obtener los IDs de los tokens revocados
        $tokenIdsRevocados = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', true)
            ->where('updated_at', '>=', now()->subMinute())
            ->pluck('id')
            ->toArray();
        
        $refreshTokensRevocados = 0;
        if (!empty($tokenIdsRevocados)) {
            $refreshTokensRevocados = DB::connection($connection)
                ->table('oauth_refresh_tokens')
                ->whereIn('access_token_id', $tokenIdsRevocados)
                ->where('revoked', false)
                ->update([
                    'revoked' => true,
                    'updated_at' => now()
                ]);
        }
        
        $this->newLine();
        $this->info("✅ Operación completada:");
        $this->info("   - Tokens de acceso revocados: {$tokensRevocados}");
        $this->info("   - Refresh tokens revocados: {$refreshTokensRevocados}");
        $this->newLine();
        $this->warn("⚠️  Todos los clientes deberán generar nuevos tokens para continuar usando la API.");
        
        return 0;
    }
}
