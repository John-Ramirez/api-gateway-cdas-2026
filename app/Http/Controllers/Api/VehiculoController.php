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
        try {
            // Identificar quién está enviando la petición
            $user = $request->user(); // Usuario autenticado
            $client = null;
            
            // Obtener el client_id del token desde el JWT decodificado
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
                        // Agregar errores de validación y continuar (NO verificar duplicados si hay errores)
                        foreach ($validator->errors()->all() as $error) {
                            $errores[] = "Vehiculo " . ($index + 1) . ": " . $error;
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
                        $marca = \App\Models\Marca::where('codigo_marca', '=', $vehiculoData['marca'])->where('id_estado', '=', 1)->first();
                        if (!$marca) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La marca ingresada no corresponde con ninguna de las marcas de vehiculos establecidas. [Campo JSON: 'marca']";
                        }
                    }
                    
                    // Validar línea (solo si existe la marca)
                    if ($marca && isset($vehiculoData['linea'])) {
                        $linea = $this->buscarLineaVehiculo($vehiculoData['linea'], $marca, false, $vehiculoData['id_programa'] ?? null);
                        if (!$linea) {
                            // Intentar con codigo_web_service como alternativa
                            $lineaAlternativa = \App\Models\Linea::where('codigo_web_service', '=', $vehiculoData['linea'])
                                ->where('id_estado', '=', 1)
                                ->where('id_marca', '=', $marca->id)
                                ->first();
                            
                            if ($lineaAlternativa) {
                                $linea = $lineaAlternativa;
                            } else {
                                $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La linea ingresada no corresponde con ninguna de las lineas de vehiculos establecidas para la marca indicada. [Campo JSON: 'linea']";
                            }
                        } elseif ($linea && $linea->id_marca != $marca->id) {
                            $erroresAdicionales[] = "Vehiculo " . ($index + 1) . ": La línea indicada no pertenece a la marca enviada. [Campos JSON: 'marca', 'linea']";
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
                    Log::error('Error al validar vehículo: ' . $e->getMessage(), [
                        'data' => $vehiculoData,
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            // Determinar el estado de la respuesta
            $proveedor = $client->name ?? 'N/A';
            $vehiculosProcesados = count($vehiculosValidos);
            
            if (!empty($errores) || !empty($repetidos)) {
                $name = 'Alerta';
                $state = 'warning';
                $message = empty($vehiculosValidos) ? 'Datos no cargados' : 'Algunos vehículos presentan errores o están repetidos';
            } else {
                $name = 'Correcto';
                $state = 'success';
                $message = 'Cargue realizado correctamente.';
            }

            // GUARDADO EN SEGUNDO PLANO: Solo guardar los vehículos válidos
            if (!empty($vehiculosValidos)) {
                $dataJsonValidos = json_encode($vehiculosValidos);
                
                // Enviar a la cola para guardado asíncrono con alta prioridad
                // Usar afterCommit para asegurar que se guarde solo si la transacción es exitosa
                ProcesarVehiculosJob::dispatch(
                    $dataJsonValidos,
                    $client->id ?? null,
                    $client->name ?? 'N/A',
                    $request->ip(),
                    $request->userAgent(),
                    $vehiculosValidos
                )->onQueue('vehiculos')->afterCommit();
            }

            // Guardar el JSON completo comprimido cuando hay errores de validación O repetidos
            // Se guarda para trazabilidad cuando hay errores o cuando hay vehículos repetidos
            if (!empty($errores) || !empty($repetidos)) {
                $dataJsonCompleto = json_encode($vehiculosTraducidos);
                
                // Log para debugging
                $tipo = !empty($errores) ? 'Errores de validación' : 'Vehículos repetidos';
                Log::info("Dispatching GuardarErrorJob - {$tipo} detectados", [
                    'client_id' => $client->id ?? null,
                    'client_name' => $client->name ?? 'N/A',
                    'total_errores' => count($errores),
                    'total_repetidos' => count($repetidos),
                    'total_vehiculos' => $totalVehiculos,
                    'vehiculos_validos' => $vehiculosProcesados,
                    'estado' => $state,
                ]);
                
                // Guardar en la tabla de errores de forma asíncrona
                // Se guarda cuando hay errores de validación O cuando hay vehículos repetidos
                GuardarErrorJob::dispatch(
                    $dataJsonCompleto,
                    $client->id ?? null,
                    $client->name ?? 'N/A',
                    $request->ip(),
                    $request->userAgent(),
                    $errores,
                    $repetidos, // Se guarda cuando hay repetidos, incluso si no hay errores
                    $state,
                    $totalVehiculos,
                    $vehiculosProcesados
                )->onQueue('errores');
            }

            // Responder inmediatamente con los resultados de validación
            // Asegurar que el proveedor siempre esté presente
            $proveedorFinal = $proveedor ?? ($client->name ?? 'N/A');
            
            // Asegurar que aErrores y aRepetidos siempre sean arrays
            $aErrores = is_array($errores) ? $errores : [];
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
}
