<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LimpiarTokensViejos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:limpiar-tokens-viejos 
                            {--dias=30 : Eliminar tokens expirados hace más de X días}
                            {--solo-expirados : Solo eliminar tokens expirados (no revocados)}
                            {--confirm : Confirmar la acción sin preguntar}
                            {--dry-run : Simular la operación sin eliminar nada}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Elimina tokens OAuth viejos (expirados y/o revocados) para limpiar la base de datos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $connection = config('passport.connection', 'api_users');
        $schema = config("database.connections.{$connection}.search_path", 'public');
        $dias = (int) $this->option('dias');
        $soloExpirados = $this->option('solo-expirados');
        $dryRun = $this->option('dry-run');
        
        $this->info("=== LIMPIEZA DE TOKENS VIEJOS ===");
        $this->info("Conexión: {$connection}");
        $this->info("Schema: {$schema}");
        $this->info("Días de antigüedad: {$dias}");
        $this->info("Modo: " . ($dryRun ? "SIMULACIÓN (no se eliminará nada)" : "REAL"));
        $this->newLine();
        
        // Establecer el search_path para PostgreSQL
        DB::connection($connection)->statement("SET search_path TO {$schema}, public");
        
        $fechaLimite = now()->subDays($dias);
        
        // Contar tokens a eliminar
        $queryExpirados = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $fechaLimite);
        
        $queryRevocados = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', true)
            ->where('updated_at', '<', $fechaLimite);
        
        $totalExpirados = $queryExpirados->count();
        $totalRevocados = $soloExpirados ? 0 : $queryRevocados->count();
        $totalEliminar = $totalExpirados + $totalRevocados;
        
        if ($totalEliminar === 0) {
            $this->info("✅ No hay tokens viejos para eliminar.");
            return 0;
        }
        
        // Mostrar estadísticas
        $this->info("=== TOKENS A ELIMINAR ===");
        $this->table(
            ['Tipo', 'Cantidad'],
            [
                ['Tokens expirados (hace más de ' . $dias . ' días)', $totalExpirados],
                ['Tokens revocados (hace más de ' . $dias . ' días)', $totalRevocados],
                ['TOTAL', $totalEliminar],
            ]
        );
        $this->newLine();
        
        // Mostrar detalles por cliente
        $tokensPorCliente = DB::connection($connection)
            ->table('oauth_access_tokens as t')
            ->leftJoin('oauth_clients as c', 't.client_id', '=', 'c.id')
            ->where(function($query) use ($fechaLimite, $soloExpirados) {
                $query->where(function($q) use ($fechaLimite) {
                    $q->whereNotNull('t.expires_at')
                      ->where('t.expires_at', '<', $fechaLimite);
                });
                
                if (!$soloExpirados) {
                    $query->orWhere(function($q) use ($fechaLimite) {
                        $q->where('t.revoked', true)
                          ->where('t.updated_at', '<', $fechaLimite);
                    });
                }
            })
            ->select('t.client_id', 'c.name as client_name', DB::raw('count(*) as total'))
            ->groupBy('t.client_id', 'c.name')
            ->get();
        
        if ($tokensPorCliente->count() > 0) {
            $this->info("Tokens por cliente:");
            $this->table(
                ['Client ID', 'Cliente', 'Tokens a eliminar'],
                $tokensPorCliente->map(function($item) {
                    return [
                        $item->client_id,
                        $item->client_name ?? 'N/A',
                        $item->total
                    ];
                })->toArray()
            );
            $this->newLine();
        }
        
        // Confirmar acción
        if (!$dryRun && !$this->option('confirm')) {
            if (!$this->confirm("¿Está seguro de que desea eliminar {$totalEliminar} token(s)? Esta acción no se puede deshacer.")) {
                $this->info("Operación cancelada.");
                return 0;
            }
        }
        
        if ($dryRun) {
            $this->info("🔍 MODO SIMULACIÓN: No se eliminará nada.");
            $this->info("   - Se eliminarían {$totalExpirados} token(s) expirado(s)");
            $this->info("   - Se eliminarían {$totalRevocados} token(s) revocado(s)");
            return 0;
        }
        
        // Eliminar tokens expirados
        $this->info("Eliminando tokens...");
        
        $eliminadosExpirados = 0;
        $eliminadosRevocados = 0;
        
        // Obtener IDs de tokens expirados antes de eliminar
        $tokenIdsExpirados = $queryExpirados->pluck('id')->toArray();
        
        if (!empty($tokenIdsExpirados)) {
            // Eliminar refresh tokens asociados primero
            $refreshEliminados = DB::connection($connection)
                ->table('oauth_refresh_tokens')
                ->whereIn('access_token_id', $tokenIdsExpirados)
                ->delete();
            
            // Eliminar access tokens expirados
            $eliminadosExpirados = DB::connection($connection)
                ->table('oauth_access_tokens')
                ->whereIn('id', $tokenIdsExpirados)
                ->delete();
        }
        
        // Eliminar tokens revocados (si no es solo-expirados)
        if (!$soloExpirados && $totalRevocados > 0) {
            $tokenIdsRevocados = $queryRevocados->pluck('id')->toArray();
            
            if (!empty($tokenIdsRevocados)) {
                // Eliminar refresh tokens asociados primero
                DB::connection($connection)
                    ->table('oauth_refresh_tokens')
                    ->whereIn('access_token_id', $tokenIdsRevocados)
                    ->delete();
                
                // Eliminar access tokens revocados
                $eliminadosRevocados = DB::connection($connection)
                    ->table('oauth_access_tokens')
                    ->whereIn('id', $tokenIdsRevocados)
                    ->delete();
            }
        }
        
        $this->newLine();
        $this->info("✅ Operación completada:");
        $this->info("   - Tokens expirados eliminados: {$eliminadosExpirados}");
        $this->info("   - Tokens revocados eliminados: {$eliminadosRevocados}");
        $this->info("   - Total eliminado: " . ($eliminadosExpirados + $eliminadosRevocados));
        
        return 0;
    }
}
