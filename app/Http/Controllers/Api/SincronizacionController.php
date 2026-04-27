<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Laravel\Passport\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Controlador para sincronización de datos de BLUESKY
 * 
 * NOTA: Este controlador contiene rutas exclusivas para la herramienta complementaria BlueSky
 * Todas las rutas están restringidas al client_id 5
 * Todas las consultas usan el esquema DATA_STORAGE_DB_PREFIX
 */
class SincronizacionController extends Controller
{
    /**
     * Verifica que el token pertenezca al cliente autorizado (client_id 5) o al usuario con id 5.
     * Permite acceso cuando: client_id del token es 5 O user_id (sub del JWT) es 5.
     */
    private function verificarClientId(Request $request): ?array
    {
        $client = null;
        $clientId = null;
        $userId = null;
        $autorizado = false;

        try {
            $bearerToken = $request->bearerToken();
            if ($bearerToken) {
                $parts = explode('.', $bearerToken);
                if (count($parts) === 3) {
                    $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
                    if (is_array($payload)) {
                        // aud puede ser string o array (estándar JWT)
                        $aud = $payload['aud'] ?? null;
                        if ($aud !== null) {
                            $clientId = is_array($aud) ? (reset($aud) ?: null) : $aud;
                            $client = $clientId ? Client::on('api_users')->find($clientId) : null;
                        }
                        $userId = isset($payload['sub']) ? (int) $payload['sub'] : null;
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning('Error al obtener cliente del token: ' . $e->getMessage());
        }

        // Permitir si client_id es 5 (Bluesky) o si el usuario autenticado tiene id 5
        if ($clientId !== null && (int) $clientId === 5) {
            $autorizado = true;
        }
        if ($userId === 5) {
            $autorizado = true;
        }

        if (!$autorizado) {
            return [
                'error' => true,
                'response' => response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado. Esta ruta solo está disponible para el cliente o usuario autorizado.',
                    'error' => 'forbidden'
                ], 403, [], JSON_UNESCAPED_UNICODE)
            ];
        }

        return ['error' => false, 'client' => $client, 'clientId' => $clientId, 'userId' => $userId];
    }

    /**
     * Sincroniza marcas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarMarcas(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_marcas', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_marcas no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $marcasRemotoDif = DB::connection('data_storage')
                ->table('conf_marcas')
                ->select('conf_marcas.id', 'conf_marcas.nombre', 'conf_marcas.codigo_marca', 
                        'conf_marcas.id_estado', 'conf_marcas.id_usuario', 
                        'conf_marcas.created_at', 'conf_marcas.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_marcas.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_marcas.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Marcas sincronizadas correctamente',
                'data' => $marcasRemotoDif,
                'total' => $marcasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar marcas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar marcas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza líneas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarLineas(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si las tablas existen
            $tieneLineas = $this->tablaExiste($connection, 'conf_lineas', $schema);
            $tieneMarcas = $this->tablaExiste($connection, 'conf_marcas', $schema);
            
            if (!$tieneLineas || !$tieneMarcas) {
                return response()->json([
                    'success' => false,
                    'message' => 'Las tablas requeridas no existen en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $lineasRemotoDif = DB::connection('data_storage')
                ->table('conf_lineas')
                ->join('conf_marcas', 'conf_marcas.id', '=', 'conf_lineas.id_marca')
                ->select('conf_lineas.id', 'conf_lineas.nombre', 'conf_lineas.codigo_linea', 
                        'conf_lineas.id_marca', 'conf_lineas.id_estado', 'conf_lineas.id_usuario', 
                        'conf_lineas.created_at', 'conf_lineas.updated_at', 'conf_lineas.codigo_web_service')
                ->where(function($query) use ($request) {
                    $query->where('conf_lineas.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_lineas.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Líneas sincronizadas correctamente',
                'data' => $lineasRemotoDif,
                'total' => $lineasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar líneas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar líneas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza clases desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarClases(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_clases', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_clases no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $clasesRemotoDif = DB::connection('data_storage')
                ->table('conf_clases')
                ->select('conf_clases.id', 'conf_clases.nombre', 'conf_clases.codigo_clase', 
                        'conf_clases.id_estado', 'conf_clases.id_usuario', 
                        'conf_clases.created_at', 'conf_clases.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_clases.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_clases.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Clases sincronizadas correctamente',
                'data' => $clasesRemotoDif,
                'total' => $clasesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar clases: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar clases',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza tipos de servicio desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarTiposServicio(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_tipos_servicio', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_tipos_servicio no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $tiposSRemotoDif = DB::connection('data_storage')
                ->table('conf_tipos_servicio')
                ->select('conf_tipos_servicio.id', 'conf_tipos_servicio.nombre', 'conf_tipos_servicio.codigo_tipo_servicio', 
                        'conf_tipos_servicio.id_estado', 'conf_tipos_servicio.id_usuario', 
                        'conf_tipos_servicio.created_at', 'conf_tipos_servicio.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_tipos_servicio.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_tipos_servicio.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Tipos de servicio sincronizados correctamente',
                'data' => $tiposSRemotoDif,
                'total' => $tiposSRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar tipos de servicio: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar tipos de servicio',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza tipos de combustible desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarTiposCombustible(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_tipos_combustible', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_tipos_combustible no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $tiposCRemotoDif = DB::connection('data_storage')
                ->table('conf_tipos_combustible')
                ->select('conf_tipos_combustible.id', 'conf_tipos_combustible.nombre', 'conf_tipos_combustible.codigo_tipo_combustible', 
                        'conf_tipos_combustible.id_estado', 'conf_tipos_combustible.id_usuario', 
                        'conf_tipos_combustible.created_at', 'conf_tipos_combustible.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_tipos_combustible.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_tipos_combustible.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Tipos de combustible sincronizados correctamente',
                'data' => $tiposCRemotoDif,
                'total' => $tiposCRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar tipos de combustible: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar tipos de combustible',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza avenidas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarAvenidas(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connection = DB::connection('config_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'param_avenidas', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla param_avenidas no existe en el esquema config_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde config_storage (sin filtro de fecha)
            $avenidasRemotoDif = DB::connection('config_storage')
                ->table('param_avenidas')
                ->select('param_avenidas.id', 'param_avenidas.nombre', 
                        'param_avenidas.created_at', 'param_avenidas.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Avenidas sincronizadas correctamente',
                'data' => $avenidasRemotoDif,
                'total' => $avenidasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar avenidas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar avenidas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza direcciones desde data_storage (conf_direcciones)
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarDirecciones(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_direcciones', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_direcciones no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro, retorna todo)
            $direccionesRemotoDif = DB::connection('data_storage')
                ->table('conf_direcciones')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Direcciones sincronizadas correctamente',
                'data' => $direccionesRemotoDif,
                'total' => $direccionesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar direcciones: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar direcciones',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza marcas de equipos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarMarcasEquipos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_marcas_equipos', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_marcas_equipos no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $marcasEquiposRemotoDif = DB::connection('data_storage')
                ->table('conf_marcas_equipos')
                ->select('conf_marcas_equipos.id', 'conf_marcas_equipos.nombre', 
                        'conf_marcas_equipos.id_estado', 'conf_marcas_equipos.id_usuario', 
                        'conf_marcas_equipos.created_at', 'conf_marcas_equipos.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_marcas_equipos.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_marcas_equipos.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Marcas de equipos sincronizadas correctamente',
                'data' => $marcasEquiposRemotoDif,
                'total' => $marcasEquiposRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar marcas de equipos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar marcas de equipos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza modelos de equipos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarModelosEquipos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si las tablas existen
            $tieneModelos = $this->tablaExiste($connection, 'conf_modelos_equipos', $schema);
            $tieneMarcas = $this->tablaExiste($connection, 'conf_marcas_equipos', $schema);
            
            if (!$tieneModelos || !$tieneMarcas) {
                return response()->json([
                    'success' => false,
                    'message' => 'Las tablas requeridas no existen en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $modelosEquiposRemotoDif = DB::connection('data_storage')
                ->table('conf_modelos_equipos')
                ->join('conf_marcas_equipos', 'conf_marcas_equipos.id', '=', 'conf_modelos_equipos.id_marca')
                ->select('conf_modelos_equipos.id', 'conf_modelos_equipos.nombre', 
                        'conf_modelos_equipos.id_marca', 'conf_modelos_equipos.id_estado', 
                        'conf_modelos_equipos.id_usuario', 'conf_modelos_equipos.created_at', 
                        'conf_modelos_equipos.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_modelos_equipos.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_modelos_equipos.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Modelos de equipos sincronizados correctamente',
                'data' => $modelosEquiposRemotoDif,
                'total' => $modelosEquiposRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar modelos de equipos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar modelos de equipos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza modos de transporte desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarModosTransporte(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_modos_transporte', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_modos_transporte no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $modosTransporteRemotoDif = DB::connection('data_storage')
                ->table('conf_modos_transporte')
                ->select('conf_modos_transporte.id', 'conf_modos_transporte.nombre', 
                        'conf_modos_transporte.codigo_modo_transporte', 'conf_modos_transporte.id_estado', 
                        'conf_modos_transporte.id_usuario', 'conf_modos_transporte.created_at', 
                        'conf_modos_transporte.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_modos_transporte.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_modos_transporte.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Modos de transporte sincronizados correctamente',
                'data' => $modosTransporteRemotoDif,
                'total' => $modosTransporteRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar modos de transporte: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar modos de transporte',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza lista de diccionarios desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarListaDiccionario(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connection = DB::connection('config_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'param_diccionario_lista', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla param_diccionario_lista no existe en el esquema config_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde config_storage (sin filtro de fecha)
            $diccionarioListasRemotoDif = DB::connection('config_storage')
                ->table('param_diccionario_lista')
                ->select('param_diccionario_lista.id_diccionario_lista', 'param_diccionario_lista.descripcion', 
                        'param_diccionario_lista.created_at', 'param_diccionario_lista.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Lista de diccionarios sincronizada correctamente',
                'data' => $diccionarioListasRemotoDif,
                'total' => $diccionarioListasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar lista de diccionarios: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar lista de diccionarios',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza diccionarios desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarDiccionario(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connection = DB::connection('config_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si las tablas existen
            $tieneDiccionario = $this->tablaExiste($connection, 'param_diccionario', $schema);
            $tieneLista = $this->tablaExiste($connection, 'param_diccionario_lista', $schema);
            
            if (!$tieneDiccionario || !$tieneLista) {
                return response()->json([
                    'success' => false,
                    'message' => 'Las tablas requeridas no existen en el esquema config_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde config_storage
            $diccionariosRemotoDif = DB::connection('config_storage')
                ->table('param_diccionario')
                ->join("{$schema}.param_diccionario_lista", 'param_diccionario_lista.id_diccionario_lista', '=', 'param_diccionario.id_diccionario_lista')
                ->select('param_diccionario.id_diccionario', 'param_diccionario.es', 'param_diccionario.en', 
                        'param_diccionario.id_diccionario_lista', 'param_diccionario.created_at', 
                        'param_diccionario.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Diccionarios sincronizados correctamente',
                'data' => $diccionariosRemotoDif,
                'total' => $diccionariosRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar diccionarios: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar diccionarios',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza puntos operativos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarPuntosOperativos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_puntos_operativos', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_puntos_operativos no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro de fecha)
            $puntosOperativosRemotoDif = DB::connection('data_storage')
                ->table('conf_puntos_operativos')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Puntos operativos sincronizados correctamente',
                'data' => $puntosOperativosRemotoDif,
                'total' => $puntosOperativosRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar puntos operativos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar puntos operativos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza tipos de unidad desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarTiposUnidades(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connection = DB::connection('config_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'param_unidad_tipo', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla param_unidad_tipo no existe en el esquema config_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde config_storage (sin filtro de fecha)
            $tiposUnidadRemotoDif = DB::connection('config_storage')
                ->table('param_unidad_tipo')
                ->select('param_unidad_tipo.id', 'param_unidad_tipo.descripcion', 
                        'param_unidad_tipo.created_at', 'param_unidad_tipo.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Tipos de unidad sincronizados correctamente',
                'data' => $tiposUnidadRemotoDif,
                'total' => $tiposUnidadRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar tipos de unidad: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar tipos de unidad',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza unidades desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarUnidades(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connection = DB::connection('config_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si las tablas existen
            $tieneUnidad = $this->tablaExiste($connection, 'param_unidad', $schema);
            $tieneTipo = $this->tablaExiste($connection, 'param_unidad_tipo', $schema);
            
            if (!$tieneUnidad || !$tieneTipo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Las tablas requeridas no existen en el esquema config_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde config_storage
            $unidadesRemotoDif = DB::connection('config_storage')
                ->table('param_unidad')
                ->join("{$schema}.param_unidad_tipo", 'param_unidad_tipo.id', '=', 'param_unidad.id_unidad_tipo')
                ->select('param_unidad.id', 'param_unidad.nombre', 'param_unidad.id_unidad_tipo', 
                        'param_unidad.created_at', 'param_unidad.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Unidades sincronizadas correctamente',
                'data' => $unidadesRemotoDif,
                'total' => $unidadesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar unidades: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar unidades',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza tipos de documento desde el esquema config_storage (sda_conf)
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarTiposDocumento(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connection = DB::connection('config_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'tipo_documento', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla tipo_documento no existe en el esquema config_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde config_storage (sin filtro de fecha)
            $tiposDocumentoRemotoDif = DB::connection('config_storage')
                ->table('tipo_documento')
                ->select('tipo_documento.id', 'tipo_documento.name', 'tipo_documento.codigo', 
                        'tipo_documento.created_at', 'tipo_documento.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Tipos de documento sincronizados correctamente',
                'data' => $tiposDocumentoRemotoDif,
                'total' => $tiposDocumentoRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar tipos de documento: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar tipos de documento',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza CDAs desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarCda(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'cda_lista', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla cda_lista no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $cdasRemotoDif = DB::connection('data_storage')
                ->table('cda_lista')
                ->select('cda_lista.id', 'cda_lista.nombre', 'cda_lista.nit', 'cda_lista.direccion', 
                        'cda_lista.telefono', 'cda_lista.departamento', 'cda_lista.municipio', 
                        'cda_lista.email', 'cda_lista.representante_legal', 'cda_lista.id_estado', 
                        'cda_lista.codigo', 'cda_lista.id_usuario', 'cda_lista.created_at', 
                        'cda_lista.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('cda_lista.updated_at', '>=', $request->fecha)
                          ->orWhere('cda_lista.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'CDAs sincronizados correctamente',
                'data' => $cdasRemotoDif,
                'total' => $cdasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar CDAs: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar CDAs',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza variables desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVariables(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_variables', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_variables no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $variablesRemotoDif = DB::connection('data_storage')
                ->table('conf_variables')
                ->select('conf_variables.id', 'conf_variables.nombre', 'conf_variables.sigla', 
                        'conf_variables.id_unidad', 'conf_variables.id_estado', 'conf_variables.id_usuario', 
                        'conf_variables.created_at', 'conf_variables.updated_at', 'conf_variables.label_vehiculos')
                ->where(function($query) use ($request) {
                    $query->where('conf_variables.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_variables.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Variables sincronizadas correctamente',
                'data' => $variablesRemotoDif,
                'total' => $variablesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar variables: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar variables',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza límites legales desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarLimitesLegales(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_limites_legales', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_limites_legales no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro de fecha)
            $limitesLegalesRemotoDif = DB::connection('data_storage')
                ->table('conf_limites_legales')
                ->select('conf_limites_legales.id', 'conf_limites_legales.nombre', 'conf_limites_legales.articulo', 
                        'conf_limites_legales.descripcion', 'conf_limites_legales.tipo_ciclo', 
                        'conf_limites_legales.tipo_motor', 'conf_limites_legales.id_estado', 
                        'conf_limites_legales.id_usuario', 'conf_limites_legales.created_at', 
                        'conf_limites_legales.updated_at')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Límites legales sincronizados correctamente',
                'data' => $limitesLegalesRemotoDif,
                'total' => $limitesLegalesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar límites legales: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar límites legales',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza límites legales variables desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarLimitesLegalesVariables(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_limites_legales_variables', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_limites_legales_variables no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro de fecha, retorna todos los campos)
            $limitesLegalesVariablesRemotoDif = DB::connection('data_storage')
                ->table('conf_limites_legales_variables')
                ->select('conf_limites_legales_variables.*')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Límites legales variables sincronizados correctamente',
                'data' => $limitesLegalesVariablesRemotoDif,
                'total' => $limitesLegalesVariablesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar límites legales variables: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar límites legales variables',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza tipos de equipos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarTiposEquipos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_tipo_equipo', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_tipo_equipo no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $tiposEquiposRemotoDif = DB::connection('data_storage')
                ->table('conf_tipo_equipo')
                ->select('conf_tipo_equipo.id', 'conf_tipo_equipo.nombre', 'conf_tipo_equipo.b_serial', 
                        'conf_tipo_equipo.b_serial_electronico', 'conf_tipo_equipo.b_serial_banco', 
                        'conf_tipo_equipo.b_etiqueta', 'conf_tipo_equipo.b_pef', 'conf_tipo_equipo.b_ltoe', 
                        'conf_tipo_equipo.b_observaciones', 'conf_tipo_equipo.b_marca', 'conf_tipo_equipo.b_modelo', 
                        'conf_tipo_equipo.b_editable', 'conf_tipo_equipo.b_tipo_ciclo', 'conf_tipo_equipo.id_estado', 
                        'conf_tipo_equipo.id_usuario', 'conf_tipo_equipo.created_at', 'conf_tipo_equipo.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('conf_tipo_equipo.updated_at', '>=', $request->fecha)
                          ->orWhere('conf_tipo_equipo.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Tipos de equipos sincronizados correctamente',
                'data' => $tiposEquiposRemotoDif,
                'total' => $tiposEquiposRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar tipos de equipos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar tipos de equipos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza equipos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarEquipos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_equipos', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_equipos no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (filtro whereIn tipo_equipo 2,3)
            $equiposRemotoDif = DB::connection('data_storage')
                ->table('conf_equipos')
                ->select('conf_equipos.*')
                ->whereIn('tipo_equipo', [2, 3])
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Equipos sincronizados correctamente',
                'data' => $equiposRemotoDif,
                'total' => $equiposRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar equipos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar equipos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza usuarios externos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarUsuariosExternos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'usuarios_externos', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla usuarios_externos no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $usuariosExternosRemotoDif = DB::connection('data_storage')
                ->table('usuarios_externos')
                ->select('usuarios_externos.*')
                ->where(function($query) use ($request) {
                    $query->where('usuarios_externos.updated_at', '>=', $request->fecha)
                          ->orWhere('usuarios_externos.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Usuarios externos sincronizados correctamente',
                'data' => $usuariosExternosRemotoDif,
                'total' => $usuariosExternosRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar usuarios externos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar usuarios externos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza visitas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVisitas(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'visita', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla visita no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro, retorna todo)
            $visitasRemotoDif = DB::connection('data_storage')
                ->table('visita')
                ->select('visita.*')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Visitas sincronizadas correctamente',
                'data' => $visitasRemotoDif,
                'total' => $visitasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar visitas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar visitas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza detalles de visitas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVisitasDetalle(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'visita_detalle', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla visita_detalle no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro, retorna todo)
            $visitasRemotoDif = DB::connection('data_storage')
                ->table('visita_detalle')
                ->select('visita_detalle.*')
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Detalles de visitas sincronizados correctamente',
                'data' => $visitasRemotoDif,
                'total' => $visitasRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar detalles de visitas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar detalles de visitas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza personal de visitas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVisitasPersonal(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'visita_personal', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla visita_personal no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $visitasPersonalRemotoDif = DB::connection('data_storage')
                ->table('visita_personal')
                ->select('visita_personal.id', 'visita_personal.id_visita', 'visita_personal.id_visita_detalle', 
                        'visita_personal.usuario_asignado', 'visita_personal.id_estado', 'visita_personal.id_usuario', 
                        'visita_personal.created_at', 'visita_personal.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('visita_personal.updated_at', '>=', $request->fecha)
                          ->orWhere('visita_personal.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Personal de visitas sincronizado correctamente',
                'data' => $visitasPersonalRemotoDif,
                'total' => $visitasPersonalRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar personal de visitas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar personal de visitas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza vehículos desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVehiculos(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'conf_vehiculos', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla conf_vehiculos no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (distinct por placa, ordenado)
            // Usar DISTINCT ON para PostgreSQL - obtener el primer registro por placa ordenado por fecha_hora_inicio_prueba DESC
            // Filtros: b_herramienta = true, id_programa != 60, fecha_hora_inicio_prueba >= (hace 6 meses)
            $fecha6MesesAtras = now()->subMonths(6)->format('Y-m-d H:i:s');
            
            $sql = "
                SELECT DISTINCT ON (placa) conf_vehiculos.*
                FROM conf_vehiculos
                WHERE placa IS NOT NULL
                AND (conf_vehiculos.updated_at >= ? OR conf_vehiculos.created_at >= ?)
                AND conf_vehiculos.b_herramienta = true
                AND conf_vehiculos.id_programa != 60
                AND conf_vehiculos.fecha_hora_inicio_prueba >= ?
                ORDER BY placa, fecha_hora_inicio_prueba DESC
            ";
            
            $aVehiculos = DB::connection('data_storage')->select($sql, [$request->fecha, $request->fecha, $fecha6MesesAtras]);
            
            // Convertir a colección para poder usar count()
            $aVehiculos = collect($aVehiculos);
            
            return response()->json([
                'success' => true,
                'message' => 'Vehículos sincronizados correctamente',
                'data' => $aVehiculos->values(),
                'total' => $aVehiculos->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar vehículos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar vehículos',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza lotes de visitas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVisitasLote(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'visita_lotes', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla visita_lotes no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $visitasLoteRemotoDif = DB::connection('data_storage')
                ->table('visita_lotes')
                ->select('visita_lotes.id', 'visita_lotes.personal_visita', 'visita_lotes.numero_lote', 
                        'visita_lotes.id_marca', 'visita_lotes.id_linea', 'visita_lotes.cantidad_vehiculos', 
                        'visita_lotes.cantidad_revisados', 'visita_lotes.porcentaje_revisados', 'visita_lotes.id_visita', 
                        'visita_lotes.id_estado', 'visita_lotes.id_usuario', 'visita_lotes.created_at', 
                        'visita_lotes.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('visita_lotes.updated_at', '>=', $request->fecha)
                          ->orWhere('visita_lotes.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Lotes de visitas sincronizados correctamente',
                'data' => $visitasLoteRemotoDif,
                'total' => $visitasLoteRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar lotes de visitas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar lotes de visitas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza VINs de lotes de visitas desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarVisitasLoteVin(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            // Validar fecha
            if (!$request->has('fecha') || is_null($request->fecha)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha es requerida para la sincronización'
                ], 400, [], JSON_UNESCAPED_UNICODE);
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'visita_lotes_vin', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla visita_lotes_vin no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage
            $visitasLoteVinRemotoDif = DB::connection('data_storage')
                ->table('visita_lotes_vin')
                ->select('visita_lotes_vin.id', 'visita_lotes_vin.vin', 'visita_lotes_vin.numero_lote', 
                        'visita_lotes_vin.b_medicion', 'visita_lotes_vin.id_lote', 'visita_lotes_vin.id_estado', 
                        'visita_lotes_vin.id_usuario', 'visita_lotes_vin.created_at', 'visita_lotes_vin.updated_at')
                ->where(function($query) use ($request) {
                    $query->where('visita_lotes_vin.updated_at', '>=', $request->fecha)
                          ->orWhere('visita_lotes_vin.created_at', '>=', $request->fecha);
                })
                ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'VINs de lotes de visitas sincronizados correctamente',
                'data' => $visitasLoteVinRemotoDif,
                'total' => $visitasLoteVinRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar VINs de lotes de visitas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar VINs de lotes de visitas',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza sedes desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarSedes(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'sedes', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla sedes no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage (sin filtro de fecha, retorna todo)
            $sedesRemotoDif = \App\Models\Sede::get();
            
            return response()->json([
                'success' => true,
                'message' => 'Sedes sincronizadas correctamente',
                'data' => $sedesRemotoDif,
                'total' => $sedesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar sedes: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar sedes',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza ubicaciones desde el esquema data_storage
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     */
    public function sincronizarUbicaciones(Request $request): JsonResponse
    {
        try {
            $verificacion = $this->verificarClientId($request);
            if ($verificacion['error']) {
                return $verificacion['response'];
            }
            
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar si la tabla existe
            $tieneTabla = $this->tablaExiste($connection, 'ubicaciones', $schema);
            if (!$tieneTabla) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla ubicaciones no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Consulta desde data_storage con filtro de fecha si se proporciona
            $query = \App\Models\Ubicacion::query();
            
            if ($request->has('fecha') && !is_null($request->fecha)) {
                $query->where(function($q) use ($request) {
                    $q->where('updated_at', '>=', $request->fecha)
                      ->orWhere('created_at', '>=', $request->fecha);
                });
            }
            
            $ubicacionesRemotoDif = $query->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Ubicaciones sincronizadas correctamente',
                'data' => $ubicacionesRemotoDif,
                'total' => $ubicacionesRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar ubicaciones: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar ubicaciones',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Verifica si una tabla existe en la base de datos
     * Busca en múltiples esquemas: el especificado y 'public'
     */
    private function tablaExiste($connection, $tableName, $schema = 'public'): bool
    {
        try {
            $esquemas = array_unique([$schema, 'public']);
            
            foreach ($esquemas as $esq) {
                $result = $connection->select(
                    "SELECT EXISTS (
                        SELECT FROM information_schema.tables 
                        WHERE table_schema = ? AND table_name = ?
                    )",
                    [$esq, $tableName]
                );
                
                if ($result[0]->exists ?? false) {
                    return true;
                }
            }
            
            return false;
        } catch (\Exception $e) {
            Log::warning("Error al verificar existencia de tabla {$tableName}: " . $e->getMessage());
            return false;
        }
    }
}

