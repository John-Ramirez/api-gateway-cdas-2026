<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\User;
use App\Models\Personal;
use App\Models\UserDataStorage;
use Laravel\Passport\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Controlador para sincronización de usuarios
 * 
 * NOTA: Este controlador contiene rutas exclusivas para la herramienta complementaria BlueSky
 * Todas las rutas están restringidas al client_id 5
 */
class UsuarioController extends Controller
{
    /**
     * Sincroniza usuarios desde la base de datos
     * 
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function sincronizarUsuarios(Request $request): JsonResponse
    {
        try {
            // Obtener el client_id del token desde el JWT decodificado
            $client = null;
            $clientId = null;
            
            try {
                $bearerToken = $request->bearerToken();
                if ($bearerToken) {
                    $parts = explode('.', $bearerToken);
                    if (count($parts) === 3) {
                        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
                        if (isset($payload['aud'])) {
                            $clientId = $payload['aud'];
                            $client = Client::on('api_users')->find($clientId);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Error al obtener cliente del token: ' . $e->getMessage());
            }
            
            // Verificar que el client_id sea 5
            if (!$client || (int)$clientId !== 5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado. Esta ruta solo está disponible para el cliente autorizado.',
                    'error' => 'forbidden'
                ], 403, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Obtener el esquema de DATA_STORAGE desde las variables de entorno
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            
            // Establecer el search_path para esta consulta
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar qué tablas existen en el esquema data_storage
            $tieneUsers = $this->tablaExiste($connection, 'users', $schema);
            
            if (!$tieneUsers) {
                return response()->json([
                    'success' => false,
                    'message' => 'La tabla users no existe en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            $tieneModelHasRoles = $this->tablaExiste($connection, 'model_has_roles', $schema);
            $tieneRoles = $this->tablaExiste($connection, 'roles', $schema);
            $tieneConfPersonal = $this->tablaExiste($connection, 'conf_personal', $schema);
            
            // Verificar param_diccionario en config_storage
            $schemaConfig = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connectionConfig = DB::connection('config_storage');
            $connectionConfig->statement("SET search_path TO {$schemaConfig}, public");
            $tieneParamDiccionario = $this->tablaExiste($connectionConfig, 'param_diccionario', $schemaConfig);
            
            // Construir la consulta base desde data_storage
            $query = DB::connection('data_storage')->table('users');
            
            // Joins opcionales usando LEFT JOIN
            if ($tieneModelHasRoles && $tieneRoles) {
                $query->leftJoin('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
                      ->leftJoin('roles', 'roles.id', '=', 'model_has_roles.role_id');
            }
            
            if ($tieneConfPersonal) {
                $query->leftJoin('conf_personal', 'conf_personal.id_usuario_personal', '=', 'users.id');
            }
            
            if ($tieneParamDiccionario) {
                $query->leftJoin("{$schemaConfig}.param_diccionario as tipo_usuario_dic", function($join) {
                    $join->on('tipo_usuario_dic.id_diccionario', '=', 'users.tipo_usuario');
                })
                ->leftJoin("{$schemaConfig}.param_diccionario as estado_dic", function($join) {
                    $join->on('estado_dic.id_diccionario', '=', 'users.id_estado');
                });
            }
            
            // Verificar qué columnas existen en la tabla users
            $columnasUsers = $this->obtenerColumnas($connection, 'users', $schema);
            
            // Construir SELECT solo con columnas que existen
            $selects = [];
            
            // Campos básicos que siempre deberían existir
            $camposBase = ['id', 'name', 'email', 'created_at', 'updated_at'];
            foreach ($camposBase as $campo) {
                if (in_array($campo, $columnasUsers)) {
                    $selects[] = "users.{$campo}";
                }
            }
            
            // Campos opcionales de users
            $camposOpcionales = [
                'last_name', 'cedula', 'tipo_usuario', 'email_verified_at', 
                'remember_token', 'usuario_directorio', 'cambiarContrasenia', 
                'fecha_contrasenia', 'id_estado'
            ];
            
            foreach ($camposOpcionales as $campo) {
                if (in_array($campo, $columnasUsers)) {
                    $selects[] = "users.{$campo}";
                }
            }
            
            // Seguimiento de campos agregados
            $camposAgregados = [];
            foreach ($selects as $sel) {
                if (is_string($sel)) {
                    // Extraer nombre del campo de strings como "users.id" o "users.id_estado"
                    if (preg_match('/\.(\w+)$/', $sel, $matches)) {
                        $camposAgregados[] = $matches[1];
                    }
                }
            }
            
            // Agregar campos de conf_personal si existe
            if ($tieneConfPersonal) {
                $columnasConfPersonal = $this->obtenerColumnas($connection, 'conf_personal', $schema);
                
                if (in_array('id_estado', $columnasConfPersonal)) {
                    $selects[] = DB::raw('conf_personal.id_estado AS id_estado');
                    $camposAgregados[] = 'id_estado';
                }
                if (in_array('password_hc', $columnasConfPersonal)) {
                    $selects[] = DB::raw('conf_personal.password_hc AS password');
                    $camposAgregados[] = 'password';
                }
            }
            
            // Si no se obtuvo id_estado de conf_personal, intentar de users
            if (!in_array('id_estado', $camposAgregados)) {
                if (in_array('id_estado', $columnasUsers)) {
                    $selects[] = 'users.id_estado';
                } else {
                    $selects[] = DB::raw('NULL AS id_estado');
                }
            }
            
            // Si no se obtuvo password, agregar NULL
            if (!in_array('password', $camposAgregados)) {
                $selects[] = DB::raw('NULL AS password');
            }
            
            $usuariosRemotoDif = $query->select($selects)->distinct()->get();
            
            return response()->json([
                'success' => true,
                'message' => 'Usuarios sincronizados correctamente',
                'data' => $usuariosRemotoDif,
                'total' => $usuariosRemotoDif->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar usuarios: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'client_id' => $clientId ?? 'N/A'
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar usuarios',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sincroniza usuarios desde la tabla conf_personal
     * 
     * Ruta exclusiva para BlueSky - Solo accesible para client_id 5
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function sincronizarUsuariosPersonal(Request $request): JsonResponse
    {
        try {
            // Obtener el client_id del token desde el JWT decodificado
            $client = null;
            $clientId = null;
            
            try {
                $bearerToken = $request->bearerToken();
                if ($bearerToken) {
                    $parts = explode('.', $bearerToken);
                    if (count($parts) === 3) {
                        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
                        if (isset($payload['aud'])) {
                            $clientId = $payload['aud'];
                            $client = Client::on('api_users')->find($clientId);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Error al obtener cliente del token: ' . $e->getMessage());
            }
            
            // Verificar que el client_id sea 5
            if (!$client || (int)$clientId !== 5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado. Esta ruta solo está disponible para el cliente autorizado.',
                    'error' => 'forbidden'
                ], 403, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Obtener el esquema de DATA_STORAGE desde las variables de entorno
            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
            
            // Establecer el search_path para esta consulta
            $connection = DB::connection('data_storage');
            $connection->statement("SET search_path TO {$schema}, public");
            
            // Verificar qué tablas existen en el esquema data_storage
            $tieneConfPersonal = $this->tablaExiste($connection, 'conf_personal', $schema);
            $tieneUsers = $this->tablaExiste($connection, 'users', $schema);
            $tieneModelHasRoles = $this->tablaExiste($connection, 'model_has_roles', $schema);
            $tieneRoles = $this->tablaExiste($connection, 'roles', $schema);
            
            // Verificar param_diccionario en config_storage
            $schemaConfig = config('database.connections.config_storage.search_path', env('CONFIG_STORAGE_DB_PREFIX', 'sda_conf'));
            $connectionConfig = DB::connection('config_storage');
            $connectionConfig->statement("SET search_path TO {$schemaConfig}, public");
            $tieneParamDiccionario = $this->tablaExiste($connectionConfig, 'param_diccionario', $schemaConfig);
            
            // Si no existe conf_personal o users, retornar error
            if (!$tieneConfPersonal || !$tieneUsers) {
                return response()->json([
                    'success' => false,
                    'message' => 'Las tablas requeridas (conf_personal o users) no existen en el esquema data_storage',
                    'data' => [],
                    'total' => 0
                ], 200, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Verificar qué columnas existen en las tablas
            $columnasConfPersonal = $this->obtenerColumnas($connection, 'conf_personal', $schema);
            $columnasUsers = $this->obtenerColumnas($connection, 'users', $schema);
            
            // Construir SELECT exactamente como en el código original de BLUESKY
            $selectsPersonal = [];
            
            // Campos de conf_personal - SIEMPRE incluir password_hc (contraseña de BLUESKY)
            if (in_array('password_hc', $columnasConfPersonal)) {
                $selectsPersonal[] = 'conf_personal.password_hc AS password';
            } else {
                // Si no existe password_hc, retornar NULL pero es crítico que exista
                $selectsPersonal[] = DB::raw('NULL AS password');
            }
            
            // id_estado de conf_personal
            if (in_array('id_estado', $columnasConfPersonal)) {
                $selectsPersonal[] = 'conf_personal.id_estado AS id_estado';
            } else {
                $selectsPersonal[] = DB::raw('NULL AS id_estado');
            }
            
            // Campos de users (exactamente como en el código original de BLUESKY)
            $camposUsersPersonal = ['id', 'name', 'last_name', 'email', 'cedula', 'tipo_usuario', 
                                   'email_verified_at', 'remember_token', 'usuario_directorio', 
                                   'cambiarContrasenia', 'fecha_contrasenia'];
            
            foreach ($camposUsersPersonal as $campo) {
                if (in_array($campo, $columnasUsers)) {
                    $selectsPersonal[] = "users.{$campo}";
                }
            }
            
            // 1. PRIMERO: Obtener los primeros 10 usuarios (sin importar acceso a BLUESKY)
            $queryPrimeros10 = DB::connection('data_storage')->table('users')
                ->leftJoin('conf_personal', 'conf_personal.id_usuario_personal', '=', 'users.id');
            
            // Joins opcionales si las tablas existen
            if ($tieneModelHasRoles && $tieneRoles) {
                $queryPrimeros10->leftJoin('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
                      ->leftJoin('roles', 'roles.id', '=', 'model_has_roles.role_id');
            }
            
            // Join con param_diccionario desde config_storage
            if ($tieneParamDiccionario) {
                $queryPrimeros10->leftJoin("{$schemaConfig}.param_diccionario", 'param_diccionario.id_diccionario', '=', 'users.tipo_usuario')
                      ->leftJoin("{$schemaConfig}.param_diccionario as estado", 'estado.id_diccionario', '=', 'users.id_estado');
            }
            
            // Construir SELECT para primeros 10 (con password_hc si existe en conf_personal, sino NULL)
            $selectsPrimeros10 = [];
            if (in_array('password_hc', $columnasConfPersonal)) {
                $selectsPrimeros10[] = 'conf_personal.password_hc AS password';
            } else {
                $selectsPrimeros10[] = DB::raw('NULL AS password');
            }
            
            if (in_array('id_estado', $columnasConfPersonal)) {
                $selectsPrimeros10[] = 'conf_personal.id_estado AS id_estado';
            } else {
                $selectsPrimeros10[] = DB::raw('NULL AS id_estado');
            }
            
            foreach ($camposUsersPersonal as $campo) {
                if (in_array($campo, $columnasUsers)) {
                    $selectsPrimeros10[] = "users.{$campo}";
                }
            }
            
            $primeros10Usuarios = $queryPrimeros10->select($selectsPrimeros10)
                ->orderBy('users.id', 'asc')
                ->limit(10)
                ->distinct()
                ->get();
            
            // 2. SEGUNDO: Obtener solo usuarios con acceso a BLUESKY (existen en conf_personal y están activos)
            $queryConAcceso = DB::connection('data_storage')->table('conf_personal')
                ->join('users', 'users.id', '=', 'conf_personal.id_usuario_personal')
                // Filtrar solo usuarios activos en BLUESKY (id_estado = 1)
                ->where('conf_personal.id_estado', 1);
            
            // Joins obligatorios si las tablas existen (como en el código original)
            if ($tieneModelHasRoles && $tieneRoles) {
                $queryConAcceso->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
                      ->join('roles', 'roles.id', '=', 'model_has_roles.role_id');
            }
            
            // Join con param_diccionario desde config_storage
            if ($tieneParamDiccionario) {
                $queryConAcceso->join("{$schemaConfig}.param_diccionario", 'param_diccionario.id_diccionario', '=', 'users.tipo_usuario')
                      ->join("{$schemaConfig}.param_diccionario as estado", 'estado.id_diccionario', '=', 'users.id_estado');
            }
            
            $usuariosConAcceso = $queryConAcceso->select($selectsPersonal)
                ->distinct()
                ->get();
            
            // Combinar resultados: primero los primeros 10, luego los que tienen acceso
            // Eliminar duplicados por ID de usuario
            $usuariosCombinados = collect();
            $idsProcesados = [];
            
            // Agregar primeros 10
            foreach ($primeros10Usuarios as $usuario) {
                $userId = $usuario->id ?? null;
                if ($userId && !in_array($userId, $idsProcesados)) {
                    $usuariosCombinados->push($usuario);
                    $idsProcesados[] = $userId;
                }
            }
            
            // Agregar usuarios con acceso (evitando duplicados)
            foreach ($usuariosConAcceso as $usuario) {
                $userId = $usuario->id ?? null;
                if ($userId && !in_array($userId, $idsProcesados)) {
                    $usuariosCombinados->push($usuario);
                    $idsProcesados[] = $userId;
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Usuarios personal sincronizados correctamente',
                'data' => $usuariosCombinados->values(),
                'total' => $usuariosCombinados->count()
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            Log::error('Error al sincronizar usuarios personal: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'client_id' => $clientId ?? 'N/A'
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al sincronizar usuarios personal',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Verifica si una tabla existe en la base de datos
     * Busca en múltiples esquemas: el especificado y 'public'
     * 
     * @param \Illuminate\Database\Connection $connection
     * @param string $tableName
     * @param string $schema
     * @return bool
     */
    private function tablaExiste($connection, $tableName, $schema = 'public'): bool
    {
        try {
            // Buscar en el esquema especificado y en 'public'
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

    /**
     * Obtiene la lista de columnas que existen en una tabla
     * 
     * @param \Illuminate\Database\Connection $connection
     * @param string $tableName
     * @param string $schema
     * @return array
     */
    private function obtenerColumnas($connection, $tableName, $schema = 'public'): array
    {
        try {
            $columnas = [];
            $esquemas = array_unique([$schema, 'public']);
            
            foreach ($esquemas as $esq) {
                $result = $connection->select(
                    "SELECT column_name 
                    FROM information_schema.columns 
                    WHERE table_schema = ? AND table_name = ?
                    ORDER BY ordinal_position",
                    [$esq, $tableName]
                );
                
                if (!empty($result)) {
                    foreach ($result as $row) {
                        $columnas[] = $row->column_name;
                    }
                    break; // Si encontramos columnas, no buscar en otros esquemas
                }
            }
            
            return $columnas;
        } catch (\Exception $e) {
            Log::warning("Error al obtener columnas de tabla {$tableName}: " . $e->getMessage());
            return [];
        }
    }
}

