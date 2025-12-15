<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DataRecord;
use App\Models\Vehiculo;
use App\Models\VehiculoError;
use App\Models\User;
use App\Jobs\ProcesarVehiculosJob;
use App\Jobs\GuardarErrorJob;
use Laravel\Passport\Client;
use App\Traits\GestionVehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class VehiculoController extends Controller
{
    use GestionVehiculo;
    /**
     * Gestiona el envío de datos de vehículos
     * Acepta JSON directamente o form-data con variable "data" que contiene un JSON
     * Requiere autenticación Bearer token
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function gestionar(Request $request): JsonResponse
    {
        // Log para verificar que el controlador se está ejecutando
        Log::info('VehiculoController@gestionar ejecutado', [
            'path' => $request->path(),
            'method' => $request->method(),
            'has_auth_header' => $request->hasHeader('Authorization'),
        ]);
        
        try {
            // IMPORTANTE: NO llamar a $request->user() ni usar auth() porque activa Passport automáticamente
            // y lanza AuthenticationException si el token no es válido según Passport.
            // En su lugar, obtenemos el client_id directamente del JWT decodificado.
            $client = null;
            
            // Obtener el token Bearer directamente del header sin usar métodos de Laravel que activen Passport
            $rawAuthorization = $request->header('Authorization', '');
            $bearerToken = null;
            if (!empty($rawAuthorization) && str_starts_with($rawAuthorization, 'Bearer ')) {
                $bearerToken = substr($rawAuthorization, 7); // Quitar "Bearer "
            }
            
            // Si no hay token, devolver error inmediatamente sin intentar procesar datos
            if (empty($bearerToken)) {
                Log::warning('Token Bearer no encontrado en el header Authorization');
                return response()->json([
                    'data' => [
                        'headers' => (object)[],
                        'original' => [
                            'name' => 'Alerta',
                            'state' => 'warning',
                            'message' => 'Token de autenticación inválido o faltante.',
                            'aErrores' => ['Token de autenticación inválido o faltante.'],
                            'aRepetidos' => [],
                            'proveedor' => 'N/A',
                        ],
                        'exception' => null,
                    ],
                ], 401, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Validar el token: verificar que existe en la BD y no está revocado
            // OPTIMIZADO: Validación rápida sin múltiples consultas
            $tokenValido = false;
            $clientId = null;
            $tokenId = null;
            
            try {
                if ($bearerToken) {
                    $parts = explode('.', $bearerToken);
                    if (count($parts) === 3) {
                        // Decodificar el payload del JWT de forma rápida
                        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
                        
                        if (isset($payload['jti']) && isset($payload['aud'])) {
                            $tokenId = $payload['jti'];
                            $clientId = $payload['aud'];
                            
                            // OPTIMIZADO: Una sola consulta para verificar token y obtener cliente
                            $tokenDb = DB::connection('api_users')
                                ->table('oauth_access_tokens')
                                ->where('id', $tokenId)
                                ->where('client_id', $clientId)
                                ->where('revoked', false)
                                ->where(function($query) {
                                    $query->whereNull('expires_at')
                                          ->orWhere('expires_at', '>', now());
                                })
                                ->first(['id', 'client_id']);
                            
                            if ($tokenDb) {
                                $tokenValido = true;
                                // Obtener el cliente solo si el token es válido
                                $client = Client::on('api_users')->find($clientId);
                            } else {
                                // Token no encontrado o inválido - log solo en modo debug
                                if (config('app.debug')) {
                                    Log::warning('Token inválido o no encontrado', [
                                        'token_id' => substr($tokenId, 0, 20) . '...',
                                        'client_id' => $clientId,
                                    ]);
                                }
                            }
                        } else {
                            Log::warning('JWT sin jti o aud', [
                                'has_jti' => isset($payload['jti']),
                                'has_aud' => isset($payload['aud']),
                            ]);
                        }
                    } else {
                        Log::warning('JWT con formato incorrecto', [
                            'parts_count' => count($parts),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Error al validar token: ' . $e->getMessage(), [
                    'exception' => get_class($e),
                    'token_preview' => substr($bearerToken ?? '', 0, 40) . '...',
                ]);
            }
            
            // Si el token no es válido, devolver error
            if (!$tokenValido) {
                return response()->json([
                    'data' => [
                        'headers' => (object)[],
                        'original' => [
                            'name' => 'Alerta',
                            'state' => 'warning',
                            'message' => 'Token de autenticación inválido o faltante.',
                            'aErrores' => ['Token de autenticación inválido o faltante.'],
                            'aRepetidos' => [],
                            'proveedor' => 'N/A',
                        ],
                        'exception' => null,
                    ],
                ], 401, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Determinar si el contenido viene como JSON directo o en form-data
            $contentType = $request->header('Content-Type', '');
            $isJson = str_contains($contentType, 'application/json');
            
            $dataArray = [];
            if ($isJson) {
                // Si viene como JSON directo
                $dataArray = $request->all();
                if (empty($dataArray)) {
                    $proveedorTemp = $client->name ?? 'N/A';
                    return response()->json([
                        'data' => [
                            'headers' => (object)[],
                            'original' => [
                                'name' => 'Alerta',
                                'state' => 'warning',
                                'message' => 'Datos no cargados',
                                'aErrores' => ['El cuerpo de la petición debe contener un JSON válido.'],
                                'aRepetidos' => [],
                                'proveedor' => $proveedorTemp,
                            ],
                            'exception' => null,
                        ],
                    ], 422, [], JSON_UNESCAPED_UNICODE);
                }
            } else {
                // Si viene como form-data, buscar en la variable "data"
                $dataContent = $request->input('data');
                
                if (empty($dataContent)) {
                    $proveedorTemp = $client->name ?? 'N/A';
                    return response()->json([
                        'data' => [
                            'headers' => (object)[],
                            'original' => [
                                'name' => 'Alerta',
                                'state' => 'warning',
                                'message' => 'Datos no cargados',
                                'aErrores' => ['El campo data es obligatorio cuando se envía como form-data.'],
                                'aRepetidos' => [],
                                'proveedor' => $proveedorTemp,
                            ],
                            'exception' => null,
                        ],
                    ], 422, [], JSON_UNESCAPED_UNICODE);
                }
                
                // Si viene como string, decodificarlo
                if (is_string($dataContent)) {
                    $dataArray = json_decode($dataContent, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $proveedorTemp = $client->name ?? 'N/A';
                        return response()->json([
                            'data' => [
                                'headers' => (object)[],
                                'original' => [
                                    'name' => 'Alerta',
                                    'state' => 'warning',
                                    'message' => 'Datos no cargados',
                                    'aErrores' => ['El campo data debe contener un JSON válido: ' . json_last_error_msg()],
                                    'aRepetidos' => [],
                                    'proveedor' => $proveedorTemp,
                                ],
                                'exception' => null,
                            ],
                        ], 422, [], JSON_UNESCAPED_UNICODE);
                    }
                } else {
                    // Si viene como array, usarlo directamente
                    $dataArray = $dataContent;
                }
            }

            // Validar que sea un array
            if (!is_array($dataArray)) {
                $proveedorTemp = $client->name ?? 'N/A';
                return response()->json([
                    'data' => [
                        'headers' => (object)[],
                        'original' => [
                            'name' => 'Alerta',
                            'state' => 'warning',
                            'message' => 'Datos no cargados',
                            'aErrores' => ['El contenido debe ser un objeto o array JSON válido.'],
                            'aRepetidos' => [],
                            'proveedor' => $proveedorTemp,
                        ],
                        'exception' => null,
                    ],
                ], 422, [], JSON_UNESCAPED_UNICODE);
            }

            // Si los datos vienen como un array de vehículos, procesar cada uno
            // Si viene como un solo objeto, convertirlo a array
            $vehiculos = [];
            if (isset($dataArray[0]) && is_array($dataArray[0])) {
                // Es un array de vehículos
                $vehiculos = $dataArray;
            } else {
                // Es un solo vehículo
                $vehiculos = [$dataArray];
            }

            // Traducir las claves de cada vehículo usando labelsCdas
            $vehiculosTraducidos = [];
            foreach ($vehiculos as $vehiculo) {
                $vehiculoTraducido = [];
                foreach ($vehiculo as $key => $value) {
                    // Traducir la clave usando labelsCdas
                    $translatedKey = trans('labelsCdas.' . $key);
                    
                    // Si la traducción no existe (devuelve 'labelsCdas.key'), mantener la clave original
                    if ($translatedKey === 'labelsCdas.' . $key) {
                        $translatedKey = $key;
                    }
                    
                    $vehiculoTraducido[$translatedKey] = $value;
                }
                $vehiculosTraducidos[] = $vehiculoTraducido;
            }

            // VALIDACIÓN SÍNCRONA: Validar todos los vehículos antes de responder
            $errores = [];
            $repetidos = [];
            $vehiculosValidos = [];
            $totalVehiculos = count($vehiculosTraducidos);

            foreach ($vehiculosTraducidos as $index => $vehiculoData) {
                try {
                    // Limpiar datos según el tipo de ciclo
                    if (isset($vehiculoData['tipo_ciclo']) && in_array($vehiculoData['tipo_ciclo'], [1, 2, 3])) {
                        $vehiculoData = $this->limpiarCiclo($vehiculoData);
                    }

                    // Limpiar y transformar los datos antes del procesamiento
                    $vehiculoData = $this->limpiarDatosParaInsercion($vehiculoData);

                    // PASO 1: Validar los datos básicos primero
                    $validator = $this->validarDatosVehiculo($vehiculoData);

                    if ($validator->fails()) {
                        // Agregar errores de validación con nombre del campo y continuar (NO verificar duplicados si hay errores)
                        foreach ($validator->errors()->toArray() as $campo => $mensajes) {
                            foreach ($mensajes as $mensaje) {
                                // Obtener el valor recibido para el campo
                                $valorRecibido = isset($vehiculoData[$campo]) ? json_encode($vehiculoData[$campo]) : 'no proporcionado';
                                
                                // Mejorar mensajes genéricos para que incluyan el nombre del campo y el valor
                                $mensajeMejorado = $mensaje;
                                
                                // Reemplazar :attribute con el nombre del campo
                                $mensajeMejorado = str_replace(':attribute', $campo, $mensajeMejorado);
                                
                                // Reemplazar :input con el valor recibido
                                $mensajeMejorado = str_replace(':input', $valorRecibido, $mensajeMejorado);
                                
                                // Si el mensaje todavía contiene 'validation.', mejorarlo
                                if (str_contains($mensajeMejorado, 'validation.numeric')) {
                                    $mensajeMejorado = "El campo '{$campo}' debe ser un número. Valor recibido: {$valorRecibido}";
                                } elseif (str_contains($mensajeMejorado, 'validation.required')) {
                                    $mensajeMejorado = "El campo '{$campo}' es obligatorio y no fue proporcionado";
                                } elseif (str_contains($mensajeMejorado, 'validation.')) {
                                    // Extraer el tipo de validación y hacer el mensaje más descriptivo
                                    $tipoValidacion = str_replace('validation.', '', $mensajeMejorado);
                                    $mensajeMejorado = "El campo '{$campo}' no cumple con la validación requerida. Tipo: {$tipoValidacion}. Valor recibido: {$valorRecibido}";
                                }
                                
                                // Si el mensaje no incluye el nombre del campo, agregarlo
                                if (!str_contains($mensajeMejorado, $campo)) {
                                    $mensajeMejorado = "El campo '{$campo}': {$mensajeMejorado}";
                                }
                                
                                // Si el mensaje no incluye el valor recibido, agregarlo
                                if (!str_contains($mensajeMejorado, 'Valor recibido') && !str_contains($mensajeMejorado, 'no proporcionado')) {
                                    $mensajeMejorado .= ". Valor recibido: {$valorRecibido}";
                                }
                                
                                $errores[] = "Vehiculo " . ($index + 1) . ": {$mensajeMejorado} [Campo JSON: '{$campo}']";
                            }
                        }
                        continue; // Si hay errores de validación, NO se verifica duplicados
                    }

                    // PASO 2: Validaciones adicionales según ciclo y programa
                    $erroresAdicionales = [];
                    
                    // Validar ciclo (validaciones específicas según tipo_ciclo)
                    if (isset($vehiculoData['tipo_ciclo']) && in_array($vehiculoData['tipo_ciclo'], [1, 2, 3])) {
                        $erroresCiclo = $this->validarCiclo($vehiculoData, $index + 1);
                        if (!empty($erroresCiclo)) {
                            $erroresAdicionales = array_merge($erroresAdicionales, $erroresCiclo);
                        }
                    }
                    
                    // Validar programa (validaciones específicas según id_programa)
                    if (isset($vehiculoData['id_programa'])) {
                        $erroresPrograma = $this->validarPrograma($vehiculoData, $index + 1);
                        if (!empty($erroresPrograma)) {
                            $erroresAdicionales = array_merge($erroresAdicionales, $erroresPrograma);
                        }
                    }
                    
                    // Validar existencia de modelos (clase, combustible, marca, línea)
                    $clase = null;
                    $combustible = null;
                    $marca = null;
                    $linea = null;
                    
                    if (isset($vehiculoData['clase'])) {
                        $clase = \App\Models\Clase::where('codigo_clase', '=', $vehiculoData['clase'])->where('id_estado', '=', 1)->first();
                        if (!$clase) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La Clase de vehículo ingresada no corresponde con ninguna de las clases de vehiculos establecidas. [Campo JSON: 'clase']";
                        }
                    }
                    
                    if (isset($vehiculoData['combustible'])) {
                        $combustible = \App\Models\TipoCombustible::where('codigo_tipo_combustible', '=', $vehiculoData['combustible'])->where('id_estado', '=', 1)->first();
                        if (!$combustible) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El combustible ingresado no corresponde con ninguno de los combustibles establecidos. [Campo JSON: 'combustible']";
                        }
                    }
                    
                    if (isset($vehiculoData['marca'])) {
                        // Asegurar que el valor sea tratado como string para la comparación
                        $codigoMarca = (string) $vehiculoData['marca'];
                        $marca = \App\Models\Marca::where('codigo_marca', '=', $codigoMarca)->where('id_estado', '=', 1)->first();
                        if (!$marca) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La marca ingresada no corresponde con ninguna de las marcas de vehiculos establecidas. [Campo JSON: 'marca']";
                        }
                    }
                    
                    // Validar línea (solo si existe la marca)
                    if ($marca && isset($vehiculoData['linea'])) {
                        $linea = null;
                        $codigoLinea = (string) $vehiculoData['linea']; // Asegurar que sea string
                        
                        // Intentar múltiples estrategias de búsqueda para encontrar la línea
                        // 1. Buscar por codigo_linea con marca
                        $linea = \App\Models\Linea::where('codigo_linea', '=', $codigoLinea)
                            ->where('id_estado', '=', 1)
                            ->where('id_marca', '=', $marca->id)
                            ->first();
                        
                        // 2. Si no se encuentra, intentar por codigo_web_service con marca
                        if (!$linea) {
                            $linea = \App\Models\Linea::where('codigo_web_service', '=', $codigoLinea)
                                ->where('id_estado', '=', 1)
                                ->where('id_marca', '=', $marca->id)
                                ->first();
                        }
                        
                        // 3. Si no se encuentra, intentar por codigo_linea sin filtrar por marca (puede haber líneas compartidas)
                        if (!$linea) {
                            $linea = \App\Models\Linea::where('codigo_linea', '=', $codigoLinea)
                                ->where('id_estado', '=', 1)
                                ->first();
                            
                            // Si se encuentra sin marca, verificar que pertenezca a la marca
                            if ($linea && $linea->id_marca != $marca->id) {
                                $linea = null; // No pertenece a la marca, descartar
                            }
                        }
                        
                        // 4. Si no se encuentra, intentar por codigo_web_service sin filtrar por marca
                        if (!$linea) {
                            $linea = \App\Models\Linea::where('codigo_web_service', '=', $codigoLinea)
                                ->where('id_estado', '=', 1)
                                ->first();
                            
                            // Si se encuentra sin marca, verificar que pertenezca a la marca
                            if ($linea && $linea->id_marca != $marca->id) {
                                $linea = null; // No pertenece a la marca, descartar
                            }
                        }
                        
                        if (!$linea) {
                            // Error de validación ya se guarda en BD, no registrar en log
                            
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La linea ingresada ({$codigoLinea}) no corresponde con ninguna de las lineas de vehiculos establecidas para la marca indicada (marca: {$vehiculoData['marca']}). [Campo JSON: 'linea']";
                        } elseif ($linea->id_marca != $marca->id) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La línea indicada no pertenece a la marca enviada. [Campos JSON: 'marca', 'linea']";
                        }
                    }
                    
                    // Validar modo_transporte si está presente
                    if (isset($vehiculoData['modo_transporte']) && $vehiculoData['modo_transporte'] !== null) {
                        $modoTransporte = \App\Models\ModoTransporte::where('codigo_modo_transporte', '=', $vehiculoData['modo_transporte'])
                            ->where('id_estado', '=', 1)
                            ->first();
                        if (!$modoTransporte) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El modo de transporte ingresado no corresponde con ninguno de los modos de transporte establecidos. [Campo JSON: 'modo_transporte']";
                        }
                    }
                    
                    // Validar servicio si está presente
                    if (isset($vehiculoData['servicio']) && $vehiculoData['servicio'] !== null) {
                        $servicio = \App\Models\TipoServicio::where('codigo_tipo_servicio', '=', $vehiculoData['servicio'])
                            ->where('id_estado', '=', 1)
                            ->first();
                        if (!$servicio) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El tipo de servicio ingresado no corresponde con ninguno de los tipos de servicio establecidos. [Campo JSON: 'servicio']";
                        }
                    }
                    
                    // Validar tipo_documento si está presente (verificar si la tabla existe primero)
                    if (isset($vehiculoData['tipo_documento']) && $vehiculoData['tipo_documento'] !== null) {
                        try {
                            // Verificar si la tabla existe en data_storage
                            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
                            $connection = \Illuminate\Support\Facades\DB::connection('data_storage');
                            $connection->statement("SET search_path TO {$schema}, public");
                            
                            $tablaExiste = $connection->select(
                                "SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_schema = ? AND table_name = 'tipo_documento')",
                                [$schema]
                            );
                            
                            if ($tablaExiste[0]->exists ?? false) {
                                $tipoDocumento = \App\Models\TipoDocumento::where('codigo', '=', $vehiculoData['tipo_documento'])->first();
                                if (!$tipoDocumento) {
                                    $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El tipo de documento ingresado no corresponde con ninguno de los tipos de documento establecidos. [Campo JSON: 'tipo_documento']";
                                }
                            } else {
                                // Si la tabla no existe, intentar buscar en sda_conf
                                try {
                                    $tipoDocumento = \Illuminate\Support\Facades\DB::connection('pgsql')
                                        ->table('sda_conf.tipo_documento')
                                        ->where('codigo', '=', $vehiculoData['tipo_documento'])
                                        ->first();
                                    if (!$tipoDocumento) {
                                        $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El tipo de documento ingresado no corresponde con ninguno de los tipos de documento establecidos. [Campo JSON: 'tipo_documento']";
                                    }
                                } catch (\Exception $e) {
                                    // Error de validación ya se guarda en BD, no registrar en log
                                }
                            }
                        } catch (\Exception $e) {
                            // Error de validación ya se guarda en BD, no registrar en log
                        }
                    }
                    
                    // Validar cda si está presente
                    if (isset($vehiculoData['cda']) && $vehiculoData['cda'] !== null) {
                        $cda = \App\Models\ListaCda::where('codigo', '=', $vehiculoData['cda'])->first();
                        if (!$cda) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El CDA ingresado no corresponde con ninguno de los CDAs establecidos. [Campo JSON: 'cda']";
                        }
                    }
                    
                    // Validar nit (usuario_externo) si está presente
                    if (isset($vehiculoData['nit']) && $vehiculoData['nit'] !== null) {
                        $usuarioExterno = \App\Models\UsuariosExternos::where('numero_documento', '=', $vehiculoData['nit'])
                            ->activo()
                            ->first();
                        if (!$usuarioExterno) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El NIT ingresado no corresponde con ningún usuario externo activo. [Campo JSON: 'nit']";
                        } elseif (isset($vehiculoData['id_programa']) && $usuarioExterno->id_programa != $vehiculoData['id_programa']) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": El usuario externo con NIT {$vehiculoData['nit']} no pertenece al programa indicado. [Campo JSON: 'nit', 'id_programa']";
                        }
                    }
                    
                    // Validar id_sede si está presente (usar conexión data_storage con schema correcto)
                    if (isset($vehiculoData['id_sede']) && $vehiculoData['id_sede'] !== null) {
                        try {
                            // Obtener el schema de data_storage
                            $schema = config('database.connections.data_storage.search_path', env('DATA_STORAGE_DB_PREFIX', 'public'));
                            $connection = \Illuminate\Support\Facades\DB::connection('data_storage');
                            
                            // Establecer el search_path para esta consulta
                            $connection->statement("SET search_path TO {$schema}, public");
                            
                            // Validar que la sede existe y está activa en data_storage
                            $sedeExiste = $connection
                                ->table('sedes')
                                ->where('id', $vehiculoData['id_sede'])
                                ->where('id_estado', 1)
                                ->exists();
                            
                            if (!$sedeExiste) {
                                $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La sede ingresada (id_sede: {$vehiculoData['id_sede']}) no corresponde con ninguna de las sedes establecidas en data_storage o no está activa. [Campo JSON: 'id_sede']";
                            }
                        } catch (\Exception $e) {
                            // Si hay error al consultar, agregar error pero no bloquear completamente
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": Error al validar la sede (id_sede: {$vehiculoData['id_sede']}). " . $e->getMessage() . " [Campo JSON: 'id_sede']";
                            // Error de validación ya se guarda en BD, no registrar en log
                        }
                    }
                    
                    // Validar placas según tipo de ciclo
                    if (isset($vehiculoData['placa']) && isset($vehiculoData['tipo_ciclo'])) {
                        $re_tradicional = '/(^[a-zA-Z]{3}[0-9]{3}$)/um'; // ABC123
                        $re_moto1 = '/(^[a-zA-Z]{3}[0-9]{2}$)/um'; // ABC12
                        $re_moto2 = '/(^[a-zA-Z]{3}[0-9]{2}[a-zA-Z0-9]{0,1}$)/um'; // ABC12D
                        $re_moto3 = '/(^[0-9]{3}[a-zA-Z]{3}$)/um'; // 123ABC
                        
                        $es_valida = false;
                        
                        // Si es moto (tipo_ciclo = 3), aceptar tres formatos: ABC12, ABC12D, 123ABC
                        if ($vehiculoData['tipo_ciclo'] == 3) {
                            $es_valida = preg_match($re_moto1, $vehiculoData['placa']) || 
                                        preg_match($re_moto2, $vehiculoData['placa']) || 
                                        preg_match($re_moto3, $vehiculoData['placa']);
                        } elseif ($vehiculoData['tipo_ciclo'] == 1) {
                            // Diesel (tipo_ciclo = 1): permitir ABC123 y 123ABC
                            $es_valida = preg_match($re_tradicional, $vehiculoData['placa']) ||
                                        preg_match($re_moto3, $vehiculoData['placa']);
                        } else {
                            // Otto u otros: solo formato tradicional ABC123
                            $es_valida = preg_match($re_tradicional, $vehiculoData['placa']);
                        }
                        
                        if (!$es_valida) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": " . trans('app.placaIncorrecta', ["fila" => ($index + 1)]) . " [Campo JSON: 'placa']";
                        }
                    }
                    
                    // Si hay errores adicionales, agregarlos y continuar (NO verificar duplicados si hay errores)
                    if (!empty($erroresAdicionales)) {
                        $errores = array_merge($errores, $erroresAdicionales);
                        continue; // Si hay errores de validación, NO se verifica duplicados
                    }

                    // PASO 3: Solo si pasa TODAS las validaciones, verificar si el vehículo ya existe (duplicado)
                    // Un vehículo es repetido si coinciden: fecha_hora_inicio_prueba, placa, numero_serie_fisico, numero_consecutivo_prueba
                    // Optimizado: usar select('id') para solo obtener el ID y mejorar rendimiento
                    $existe = Vehiculo::where('fecha_hora_inicio_prueba', $vehiculoData['fecha_hora_inicio_prueba'] ?? null)
                        ->where('placa', $vehiculoData['placa'] ?? null)
                        ->where('numero_serie_fisico', $vehiculoData['numero_serie_fisico'] ?? null)
                        ->where('numero_consecutivo_prueba', $vehiculoData['numero_consecutivo_prueba'] ?? null)
                        ->select('id')
                        ->first();

                    if ($existe) {
                        // Obtener los 4 valores usados para determinar que es repetido
                        $placa = $vehiculoData['placa'] ?? 'N/A';
                        $fechaInicioPrueba = $vehiculoData['fecha_hora_inicio_prueba'] ?? 'N/A';
                        $serialEquipo = $vehiculoData['numero_serie_fisico'] ?? 'N/A';
                        $consecutivoPrueba = $vehiculoData['numero_consecutivo_prueba'] ?? 'N/A';
                        
                        // Formato para guardar en la tabla y mostrar en la respuesta
                        // Incluye los 4 criterios de validación para determinar duplicados
                        $repetidos[] = "Placa: {$placa}, Fecha Inicio Prueba: {$fechaInicioPrueba}, Serial del Equipo: {$serialEquipo}, Consecutivo de la Prueba: {$consecutivoPrueba}";
                        continue;
                    }

                    // Si pasa todas las validaciones Y no es duplicado, agregarlo a la lista de válidos
                    $vehiculosValidos[] = $vehiculoData;

                } catch (\Exception $e) {
                    $errores[] = "Vehiculo " . ($index + 1) . ": Error al procesar - " . $e->getMessage();
                    // Error de validación ya se guarda en BD, no registrar en log
                }
            }

            // Determinar el estado de la respuesta
            $proveedor = $client->name ?? 'N/A';
            $vehiculosProcesados = count($vehiculosValidos);
            $erroresGuardado = [];
            $vehiculosGuardadosExitosamente = 0;
            
            // GUARDADO SÍNCRONO: Guardar los vehículos válidos inmediatamente para capturar errores
            if (!empty($vehiculosValidos)) {
                try {
                    $dataJsonValidos = json_encode($vehiculosValidos);
                    
                    // Guardar usando el método gestionVehiculo de forma síncrona
                    // IMPORTANTE: Pasar false como $bWebService para que se ejecute la validación de duplicados en el trait
                    // Pasar el clientId para marcar b_herramienta = true si es el usuario 5 (BlueSky)
                    $responseGuardado = $this->gestionVehiculo($dataJsonValidos, false, '', $clientId ?? null);
                    
                    // Verificar la respuesta del guardado
                    $responseData = null;
                    if ($responseGuardado instanceof \Illuminate\Http\JsonResponse) {
                        $responseData = json_decode($responseGuardado->getContent(), true);
                    } elseif (is_array($responseGuardado)) {
                        $responseData = $responseGuardado;
                    }
                    
                    // Si el guardado fue exitoso, usar el conteo del response
                    if (isset($responseData['state']) && $responseData['state'] === 'success') {
                        $vehiculosGuardadosExitosamente = $responseData['vehiculos_guardados'] ?? count($vehiculosValidos);
                    } else {
                        // Si hubo errores en el guardado, agregarlos
                        if (isset($responseData['aErrores']) && is_array($responseData['aErrores'])) {
                            $erroresGuardado = array_merge($erroresGuardado, $responseData['aErrores']);
                        } else {
                            $erroresGuardado[] = "Error al guardar vehículos: " . ($responseData['message'] ?? 'Error desconocido durante el guardado');
                        }
                    }
                    
                } catch (\Exception $e) {
                    // Capturar errores durante el guardado
                    $erroresGuardado[] = "Error crítico al guardar vehículos: " . $e->getMessage();
                    // Error de guardado ya se guarda en BD, no registrar en log
                }
            }
            
            // Combinar errores de validación con errores de guardado
            $erroresTotales = array_merge($errores, $erroresGuardado);
            
            // Determinar el estado final de la respuesta
            if (!empty($erroresTotales) || !empty($repetidos)) {
                $name = 'Alerta';
                $state = 'warning';
                if (!empty($erroresGuardado)) {
                    $message = 'Algunos vehículos no se pudieron guardar correctamente';
                } else {
                    $message = empty($vehiculosValidos) ? 'Datos no cargados' : 'Algunos vehículos presentan errores o están repetidos';
                }
            } else {
                $name = 'Correcto';
                $state = 'success';
                $message = 'Cargue realizado correctamente. ' . $vehiculosGuardadosExitosamente . ' vehículo(s) guardado(s).';
            }

            // Guardar el JSON completo comprimido cuando hay errores de validación, guardado O repetidos
            // Se guarda para trazabilidad cuando hay errores o cuando hay vehículos repetidos
            if (!empty($erroresTotales) || !empty($repetidos)) {
                $dataJsonCompleto = json_encode($vehiculosTraducidos);
                
                // Guardar en la tabla de errores de forma asíncrona
                // Se guarda cuando hay errores de validación/guardado O cuando hay vehículos repetidos
                GuardarErrorJob::dispatch(
                    $dataJsonCompleto,
                    $client->id ?? null,
                    $client->name ?? 'N/A',
                    $request->ip(),
                    $request->userAgent(),
                    $erroresTotales, // Incluir todos los errores (validación + guardado)
                    $repetidos, // Se guarda cuando hay repetidos, incluso si no hay errores
                    $state,
                    $totalVehiculos,
                    $vehiculosGuardadosExitosamente
                )->onQueue('errores');
            }

            // Responder inmediatamente con los resultados de validación
            // Asegurar que el proveedor siempre esté presente
            $proveedorFinal = $proveedor ?? ($client->name ?? 'N/A');
            
            // Asegurar que aErrores y aRepetidos siempre sean arrays
            // Incluir TODOS los errores: validación + guardado
            $aErrores = is_array($erroresTotales) ? $erroresTotales : [];
            $aRepetidos = is_array($repetidos) ? $repetidos : [];
            
            return response()->json([
                'data' => [
                    'headers' => (object)[],
                    'original' => [
                        'name' => $name,
                        'state' => $state,
                        'message' => $message,
                        'aErrores' => $aErrores,
                        'aRepetidos' => $aRepetidos,
                        'proveedor' => $proveedorFinal,
                    ],
                    'exception' => null,
                ],
            ], $state === 'success' ? 200 : 422, [], JSON_UNESCAPED_UNICODE);

        } catch (\Exception $e) {
            Log::error('Error al gestionar vehículo: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            // Intentar obtener el cliente si no se obtuvo antes
            $proveedorError = 'N/A';
            try {
                if (!isset($client) || !$client) {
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
                }
                $proveedorError = $client->name ?? 'N/A';
            } catch (\Exception $clientError) {
                // Si falla, usar N/A
            }

            return response()->json([
                'data' => [
                    'headers' => (object)[],
                    'original' => [
                        'name' => 'Alerta',
                        'state' => 'warning',
                        'message' => 'Datos no cargados',
                        'aErrores' => [config('app.debug') ? $e->getMessage() : 'Error interno del servidor'],
                        'aRepetidos' => [],
                        'proveedor' => $proveedorError,
                    ],
                    'exception' => config('app.debug') ? $e->getMessage() : null,
                ],
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Ajusta los datos de herramientas transformando las claves usando traducciones
     * y ajustando el tipo de ciclo
     */
    public function ajustarDatosHerramienta($aData)
    {
        $aDatosPruebas = array();

        foreach($aData as $index=>$prueba){
            $aDatosPruebas[$index] = array();

            foreach($prueba as $key=>$dato){
                if($key == 'tipo_ciclo'){
                    $dato = $dato == 0 ? 2 : ($dato == 1 ? 1 : 3);
                }
                $aDatosPruebas[$index][trans('labelsHerramienta.'.$key)] = $dato;
            }
        }

        return $aDatosPruebas;
    }

    /**
     * Obtiene y procesa datos de vehículos para mostrar en tabla
     */
    public function tablaVehiculos(Request $request)
    {
        $aTiposCiclos = ['Diesel (NTC 4231)','Otto (NTC 4983)','Motocicleta (NTC 5365)'];
        $aDiaSemana = ['Lunes','Martes','Miercoles','Jueves','Viernes','Sabado','Domingo'];
        $aTiposMedicion = ["ACEITE","BLOQUE","TIEMPO"];
        $aTiposMotores = ['4 Tiempos','2 Tiempos'];
        $aTiposDisenos = ['Convencional','Scooter'];
        $aConceptosFinal = ['APROBADO', 'RECHAZADO', 'ABORTADO']; 

        if(!isset($request->fechaInicio) && isset($request->fechaFin)){
            return response()->json([
                'name' => trans('app.alerta'),
                'state' => 'warning',
                'aErrores' => 'Se debe establecer una fecha de inicio'
            ]);
        }

        $aVehiculos = Vehiculo::infoVehiculo();

        if(isset($request->fechaInicio) && isset($request->fechaFin) && ($request->fechaFin<$request->fechaInicio)){
            return response()->json([
                'name' => trans('app.alerta'),
                'state' => 'warning',
                'aErrores' => 'La fecha de filtro inicial no puede ser mayor a la fecha final'
            ]);
        }

        if(isset($request->fechaInicio)){
            $aVehiculos = $aVehiculos->filtroFecha($request->fechaInicio,$request->fechaFin);
        }

        if(isset($request->bCda) && $request->bCda == "false"){
            $aVehiculos= $aVehiculos->noPrograma(60);
        }

        $aVehiculos = $aVehiculos->get();

        $aRemove = array('id_usuario_externo','id_programa','controlador','inspector_realiza_prueba','nit','numero_resolucion','fecha_resolucion','vr_pef_ltoe',
        'numero_serie_banco','numero_serie_fisico','numero_serie_electronico','marca_equipo','valor_span_bajo_hc','resultado_de_vr_span_bajo_hc','valor_span_bajo_co','resultado_de_vr_span_bajo_co',
        'valor_span_bajo_co2','resultado_de_vr_span_bajo_co2','valor_span_alto_hc','resultado_de_vr_span_alto_hc','valor_span_alto_co','resultado_de_vr_span_alto_co','valor_span_alto_co2','resultado_de_vr_span_alto_co2',
        'valor_primer_punto_linealidad','resultado_primer_punto_linealidad','valor_segundo_punto_linealidad','resultado_segundo_punto_linealidad','valor_tercer_punto_linealidad','resultado_tercer_punto_linealidad','valor_cuarto_punto_linealidad','resultado_cuarto_punto_linealidad',
        'fecha_hora_ultima_verificacion_ajuste','numero_consecutivo_prueba','created_at','updated_at','fecha_citacion','nombre_anexo','archivo_anexo','radicado_forest',
        'id_usuario','id_usuario_web_service','id_estado','id_visita','b_herramienta','proveniencia','punto_type','punto_id','b_prueba_revisada_alerta','usuario','tercero','visita_detalle');

        $aVehiculos = json_encode($aVehiculos);
        $aVehiculos = json_decode($aVehiculos);

        foreach ($aVehiculos as $vehiculo) {
            $vehiculo->id_tipo_ciclo = isset($vehiculo->tipo_ciclo) ? $vehiculo->tipo_ciclo : null;
            
            // Validar tipo_ciclo antes de usarlo como índice
            if(isset($vehiculo->tipo_ciclo) && $vehiculo->tipo_ciclo >= 1 && $vehiculo->tipo_ciclo <= count($aTiposCiclos)){
                $vehiculo->tipo_ciclo = $aTiposCiclos[$vehiculo->tipo_ciclo-1];
            } else {
                $vehiculo->tipo_ciclo = null;
            }
            
            // Validar dia_semana antes de usarlo como índice
            if(isset($vehiculo->dia_semana) && $vehiculo->dia_semana >= 1 && $vehiculo->dia_semana <= count($aDiaSemana)){
                $vehiculo->dia_semana = $aDiaSemana[$vehiculo->dia_semana-1];
            } else {
                $vehiculo->dia_semana = null;
            }
            $vehiculo->codigo_clase = isset($vehiculo->nombre_clase) ? $vehiculo->nombre_clase->codigo_clase : null;
            $vehiculo->nombre_clase = isset($vehiculo->nombre_clase) ? $vehiculo->nombre_clase->nombre : null;
            $vehiculo->codigo_tipo_combustible = isset($vehiculo->tipo_combustible) ? $vehiculo->tipo_combustible->codigo_tipo_combustible : null;
            $vehiculo->tipo_combustible = isset($vehiculo->tipo_combustible) ? $vehiculo->tipo_combustible->nombre : null;
            $vehiculo->codigo_linea = isset($vehiculo->nombre_linea) ? $vehiculo->nombre_linea->codigo_linea : null;
            $vehiculo->nombre_linea = isset($vehiculo->nombre_linea) ? $vehiculo->nombre_linea->nombre : null;
            $vehiculo->codigo_marca = isset($vehiculo->nombre_marca) ? $vehiculo->nombre_marca->codigo_marca : null;
            $vehiculo->nombre_marca = isset($vehiculo->nombre_marca) ? $vehiculo->nombre_marca->nombre : null;
            $vehiculo->codigo_modo_transporte = isset($vehiculo->nombre_modo_transporte) ? $vehiculo->nombre_modo_transporte->codigo_modo_transporte : null;
            $vehiculo->nombre_modo_transporte = isset($vehiculo->nombre_modo_transporte) ? $vehiculo->nombre_modo_transporte->nombre : null;
            $vehiculo->codigo_tipo_servicio = isset($vehiculo->tipo_servicio) ? $vehiculo->tipo_servicio->codigo_tipo_servicio : null;
            $vehiculo->tipo_servicio = isset($vehiculo->tipo_servicio) ? $vehiculo->tipo_servicio->nombre : null;
            $vehiculo->nombre_ciudad = isset($vehiculo->nombre_ciudad) ? $vehiculo->nombre_ciudad->nombre : null;
            $vehiculo->nombre_tipo_documento = isset($vehiculo->nombre_tipo_documento) ? $vehiculo->nombre_tipo_documento->name : null;
            $vehiculo->programa = isset($vehiculo->programa) ? $vehiculo->programa->es : null;
            $vehiculo->b_avenida_principal = false;
            $vehiculo->avenida = null;
            
            // Validar que concepto_tecnico_vehiculo existe y está en rango válido
            if(isset($vehiculo->concepto_tecnico_vehiculo) && $vehiculo->concepto_tecnico_vehiculo >= 1 && $vehiculo->concepto_tecnico_vehiculo <= count($aConceptosFinal)){
                $vehiculo->concepto_tecnico_vehiculo = $aConceptosFinal[$vehiculo->concepto_tecnico_vehiculo-1];
            } else {
                $vehiculo->concepto_tecnico_vehiculo = null;
            }

            // Validar acceso a propiedades anidadas de forma segura
            if(isset($vehiculo->visita_detalle) && 
               isset($vehiculo->visita_detalle->visita) && 
               isset($vehiculo->visita_detalle->visita->punto) && 
               isset($vehiculo->visita_detalle->visita->punto->ubicacion) &&
               isset($vehiculo->visita_detalle->visita->punto->ubicacion->direccion) && 
               isset($vehiculo->visita_detalle->visita->punto->ubicacion->direccion->avenida) &&
               isset($vehiculo->visita_detalle->visita->punto->ubicacion->direccion->avenida->nombre)){
                $vehiculo->b_avenida_principal = true;
                $vehiculo->avenida = $vehiculo->visita_detalle->visita->punto->ubicacion->direccion->avenida->nombre;
            }

            foreach ($aRemove as $remove) {
                unset($vehiculo->{$remove});
            }
        }

        return $aVehiculos;
    }

    /**
     * Consulta vía principal (función vacía por ahora)
     */
    private function consultaViaPrincipal($aVehiculos)
    {
        // Función vacía - pendiente de implementación
    }
}
