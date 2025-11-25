<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ListarTokensActivos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:listar-tokens-activos 
                            {--client= : Filtrar tokens por client_id específico}
                            {--expired : Incluir tokens expirados}
                            {--revoked : Incluir tokens revocados}
                            {--limit=50 : Limitar número de resultados}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Lista todos los tokens de acceso OAuth activos con información del cliente y fechas de expiración';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $connection = config('passport.connection', 'api_users');
        $schema = config("database.connections.{$connection}.search_path", 'public');
        
        $this->info("=== TOKENS OAUTH ACTIVOS ===");
        $this->info("Conexión: {$connection}");
        $this->info("Schema: {$schema}");
        $this->newLine();
        
        // Establecer el search_path para PostgreSQL
        DB::connection($connection)->statement("SET search_path TO {$schema}, public");
        
        // Construir la consulta base
        $query = DB::connection($connection)
            ->table('oauth_access_tokens as t')
            ->leftJoin('oauth_clients as c', 't.client_id', '=', 'c.id')
            ->select(
                't.id as token_id',
                't.client_id',
                'c.name as client_name',
                't.user_id',
                't.name as token_name',
                't.revoked',
                't.created_at',
                't.expires_at',
                DB::raw("CASE 
                    WHEN t.expires_at IS NULL THEN 'Sin expiración'
                    WHEN t.expires_at < NOW() THEN 'Expirado'
                    ELSE 'Activo'
                END as estado"),
                DB::raw("CASE 
                    WHEN t.expires_at IS NULL THEN NULL
                    WHEN t.expires_at < NOW() THEN NULL
                    ELSE EXTRACT(EPOCH FROM (t.expires_at::timestamp - NOW()::timestamp)) / 86400
                END as dias_restantes")
            );
        
        // Aplicar filtros según opciones
        if (!$this->option('expired')) {
            $query->where(function($q) {
                $q->whereNull('t.expires_at')
                  ->orWhere('t.expires_at', '>', now());
            });
        }
        
        if (!$this->option('revoked')) {
            $query->where('t.revoked', false);
        }
        
        if ($this->option('client')) {
            $query->where('t.client_id', $this->option('client'));
            $this->info("Filtrando tokens del cliente: {$this->option('client')}");
        }
        
        // Ordenar por fecha de creación (más recientes primero)
        $query->orderBy('t.created_at', 'desc');
        
        // Aplicar límite
        $limit = (int) $this->option('limit');
        $tokens = $query->limit($limit)->get();
        
        if ($tokens->isEmpty()) {
            $this->info("✅ No se encontraron tokens con los criterios especificados.");
            return 0;
        }
        
        // Mostrar estadísticas
        $totalActivos = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', false)
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->count();
        
        $totalExpirados = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', false)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->count();
        
        $totalRevocados = DB::connection($connection)
            ->table('oauth_access_tokens')
            ->where('revoked', true)
            ->count();
        
        $this->info("=== ESTADÍSTICAS ===");
        $this->table(
            ['Estado', 'Cantidad'],
            [
                ['Activos', $totalActivos],
                ['Expirados', $totalExpirados],
                ['Revocados', $totalRevocados],
                ['Total mostrados', $tokens->count()],
            ]
        );
        $this->newLine();
        
        // Preparar datos para la tabla
        $tableData = $tokens->map(function($token) {
            $expiresAt = $token->expires_at 
                ? Carbon::parse($token->expires_at)->format('Y-m-d H:i:s')
                : 'Sin expiración';
            
            $diasRestantes = $token->dias_restantes !== null
                ? number_format($token->dias_restantes, 1) . ' días'
                : '-';
            
            $estado = $token->revoked 
                ? '❌ Revocado' 
                : ($token->estado === 'Expirado' 
                    ? '⏰ Expirado' 
                    : '✅ Activo');
            
            $createdAt = Carbon::parse($token->created_at)->format('Y-m-d H:i:s');
            
            return [
                'Client ID' => $token->client_id,
                'Cliente' => $token->client_name ?? 'N/A',
                'Estado' => $estado,
                'Creado' => $createdAt,
                'Expira' => $expiresAt,
                'Días restantes' => $diasRestantes,
                'Token ID' => substr($token->token_id, 0, 20) . '...',
            ];
        })->toArray();
        
        $this->info("=== TOKENS ===");
        $this->table(
            ['Client ID', 'Cliente', 'Estado', 'Creado', 'Expira', 'Días restantes', 'Token ID'],
            $tableData
        );
        
        // Mostrar advertencias si hay tokens próximos a expirar
        $tokensProximosExpirar = $tokens->filter(function($token) {
            return $token->dias_restantes !== null 
                && $token->dias_restantes > 0 
                && $token->dias_restantes <= 7
                && !$token->revoked;
        });
        
        if ($tokensProximosExpirar->count() > 0) {
            $this->newLine();
            $this->warn("⚠️  Hay {$tokensProximosExpirar->count()} token(s) que expiran en los próximos 7 días.");
        }
        
        return 0;
    }
}
