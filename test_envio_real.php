<?php
/**
 * Script de prueba con JSON real para verificar autenticación y procesamiento
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

echo "==============================================\n";
echo "PRUEBA DE ENVÍO CON JSON REAL\n";
echo "==============================================\n\n";

// Configuración
$clientId = 25;
$clientSecret = 'Yp4NtwnqDXJn1vliyxjBqGCxBk6gtmGef173TRNi';
$baseUrl = 'https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public';

// JSON de prueba proporcionado por el usuario
$jsonData = [
    [
        "id_programa" => 60,
        "tipo_ciclo" => 1,
        "dia_semana" => 3,
        "nombre_entidad_cda" => "RAZON SOCIAL CDA",
        "clase_cda" => "ABCDE",
        "nit" => "154785421-5",
        "ciudad" => "",
        "direccion" => "CRA 26 # 72-34",
        "telefono_cda" => "6054545",
        "persona_contacto_cda" => "JUAN PRUEBA",
        "inspector_realiza_prueba" => "jhon.wilches",
        "id_inspector_prueba" => "17456321",
        "numero_resolucion" => "12345",
        "fecha_resolucion" => "2019/07/15",
        "expediente_autoridad_ambiental" => "EXP-XXX EL PEPE",
        "total_equipos_opacimetros" => 1,
        "total_equipos_analizadores_chispa" => 1,
        "total_equipos_analizadores_motos_4t" => 1,
        "total_equipos_analizadores_motos_2t" => 1,
        "vr_pef_ltoe" => 215,
        "numero_serie_banco" => "255",
        "numero_serie_fisico" => "123456",
        "numero_serie_electronico" => "256",
        "marca_equipo" => "CAPELEC",
        "valor_span_bajo_hc" => null,
        "resultado_de_vr_span_bajo_hc" => null,
        "valor_span_bajo_co" => null,
        "resultado_de_vr_span_bajo_co" => null,
        "valor_span_bajo_co2" => null,
        "resultado_de_vr_span_bajo_co2" => null,
        "valor_span_alto_hc" => null,
        "resultado_de_vr_span_alto_hc" => null,
        "valor_span_alto_co" => null,
        "resultado_de_vr_span_alto_co" => null,
        "valor_span_alto_co2" => null,
        "resultado_de_vr_span_alto_co2" => null,
        "valor_primer_punto_linealidad" => 0,
        "resultado_primer_punto_linealidad" => 0,
        "valor_segundo_punto_linealidad" => 20.5,
        "resultado_segundo_punto_linealidad" => 20.4,
        "valor_tercer_punto_linealidad" => 60.5,
        "resultado_tercer_punto_linealidad" => 60.2,
        "valor_cuarto_punto_linealidad" => 100,
        "resultado_cuarto_punto_linealidad" => 99.9,
        "fecha_hora_ultima_verificacion_ajuste" => "2024/09/20 08:02:58",
        "nombre_software" => "Air Quality",
        "version_software" => "5.2.1",
        "numero_consecutivo_prueba" => 717,
        "fecha_hora_inicio_prueba" => "2025/05/29 08:10:10",
        "fecha_hora_final_prueba" => "2025/05/29 08:14:45",
        "fecha_hora_aborto_prueba" => null,
        "metodo_medicion_temperatura_motor" => 1,
        "temperatura_ambiente" => 22.5,
        "humedad_relativa" => 62.1,
        "causal_aborto_analisis" => null,
        "nombre_razon_social_propietario" => "JUAN CARLOS BELTRAN",
        "tipo_documento" => "C",
        "numero_documento" => "123456789",
        "direccion_propietario" => "CRA 26 # 72-28",
        "telefono" => "6054545",
        "ciudad" => "11001000",
        "nombre_empresa" => "TECNO INGENIERIA LTDA",
        "marca" => 0,
        "linea" => 1,
        "ano_modelo" => 2022,
        "placa" => "DIE012",
        "cilindraje" => 195,
        "diseno" => null,
        "tipo_motor" => 1,
        "clase" => 4,
        "servicio" => 1,
        "modo_transporte" => 10,
        "combustible" => 3,
        "numero_ejes" => 2,
        "capacidad" => 2,
        "numero_motor" => "PES001",
        "numero_vin_serie" => "VIN001",
        "numero_licencia_transito" => 12345689,
        "kilometraje" => 52368,
        "modificaciones_motor" => "NO",
        "potencia_motor" => "N/R",
        "generadores_ruido" => "NO",
        "ausencia_silenciador" => "NO",
        "fugas_tubo_escape" => "NO",
        "fugas_silenciador" => "NO",
        "accesorios_deformaciones_obstrucciones_tubo_escape" => "NO",
        "ausencia_tapa_combustible_fugas" => "NO",
        "ausencia_mal_estado_filtro_aire" => "NO",
        "ausencia_tapa_aceite_fugas_aceite" => "NO",
        "salidas_adicionales_diseno" => "si",
        "pcv" => null,
        "presencia_humo_negro_azul" => null,
        "dispositivos_alteran_rpm" => "NO",
        "revoluciones_inestables" => "NO",
        "falla_sistema_refrigeracion" => "NO",
        "temperatura_inicial_motor" => 61,
        "temperatura_final_motor" => 62,
        "indicacion_mal_funcionamiento_motor" => "NO",
        "sistema_control_velocidad_motor" => "NO",
        "falla_temperatura_motor" => "NO",
        "inestabilidad_durante_ciclos_medicion" => "NO",
        "diferencias_aritmeticas" => "NO",
        "velocidad_no_alcanzada_5_seg" => "NO",
        "rpm_velocidad_gobernada" => 3250,
        "falla_subita_motor" => "NO",
        "resultado_ciclo_preliminar" => 0.5123,
        "rpm_ralenti_ciclo_preliminar" => 850,
        "rpm_gobernada_ciclo_preliminar" => 3250,
        "resultado_opacidad_primer_ciclo" => 0.6123,
        "rpm_ralenti_primer_ciclo" => 860,
        "rpm_gobernada_primer_ciclo" => 3240,
        "resultado_opacidad_segundo_ciclo" => 0.5123,
        "rpm_ralenti_segundo_ciclo" => 850,
        "rpm_gobernada_segundo_ciclo" => 3250,
        "resultado_opacidad_tercer_ciclo" => 0.6123,
        "rpm_ralenti_tercer_ciclo" => 860,
        "rpm_gobernada_tercer_ciclo" => 3250,
        "resultado_final" => 0.5789,
        "hc_ralenti" => null,
        "co_ralenti" => null,
        "co2_ralenti" => null,
        "o2_ralenti" => null,
        "rpm_crucero" => null,
        "hc_crucero" => null,
        "co_crucero" => null,
        "co2_crucero" => null,
        "o2_crucero" => null,
        "presencia_dilucion" => null,
        "causa_rechazo" => [0],
        "concepto_tecnico_vehiculo" => 1,
        "resolucion_limites" => "Resolución 762 del 2022",
        "fecha_actualizacion_equipo" => "2025/05/01"
    ]
];

// 1. Generar token
echo "1. Generando token...\n";
$startTime = microtime(true);

$ch = curl_init("{$baseUrl}/api/oauth/token");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'grant_type' => 'client_credentials',
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
    ]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_TIMEOUT => 30,
]);

$tokenResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$endTime = microtime(true);
$elapsed = ($endTime - $startTime) * 1000;

echo "   Tiempo: {$elapsed} ms\n";
echo "   HTTP Code: $httpCode\n";

if ($httpCode !== 200) {
    echo "   ❌ Error al generar token:\n";
    echo "   $tokenResponse\n";
    exit(1);
}

$tokenData = json_decode($tokenResponse, true);
if (!isset($tokenData['access_token'])) {
    echo "   ❌ Error: No se recibió access_token\n";
    exit(1);
}

$accessToken = $tokenData['access_token'];
echo "   ✅ Token obtenido: " . substr($accessToken, 0, 50) . "...\n\n";

// 2. Esperar un momento para asegurar que el token esté guardado
echo "2. Esperando 1 segundo para asegurar que el token esté guardado...\n";
sleep(1);
echo "   ✅ Espera completada\n\n";

// 3. Enviar datos a la API
echo "3. Enviando datos a la API...\n";
$startTime = microtime(true);

$ch = curl_init("{$baseUrl}/api/gestionarVehiculo");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => [
        'data' => json_encode($jsonData, JSON_UNESCAPED_UNICODE),
    ],
    CURLOPT_TIMEOUT => 60,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

$endTime = microtime(true);
$elapsed = ($endTime - $startTime) * 1000;

echo "   Tiempo de respuesta: {$elapsed} ms\n";
echo "   HTTP Code: $httpCode\n";

if ($curlError) {
    echo "   ❌ Error cURL: $curlError\n";
    exit(1);
}

$responseData = json_decode($response, true);

if (!$responseData) {
    echo "   ❌ Error: Respuesta no es JSON válido\n";
    echo "   Respuesta: " . substr($response, 0, 500) . "...\n";
    exit(1);
}

// 4. Analizar respuesta
echo "\n4. Analizando respuesta...\n";
$message = $responseData['data']['original']['message'] ?? 'Sin mensaje';
$state = $responseData['data']['original']['state'] ?? 'unknown';
$errores = $responseData['data']['original']['aErrores'] ?? [];

echo "   Estado: $state\n";
echo "   Mensaje: $message\n";

if (!empty($errores)) {
    echo "   Errores encontrados:\n";
    foreach ($errores as $i => $error) {
        echo "     " . ($i + 1) . ". $error\n";
    }
}

// 5. Verificar resultado
echo "\n5. Verificación final...\n";

if ($httpCode === 401) {
    echo "   ❌ ERROR: Autenticación falló (401)\n";
    echo "   El token no fue aceptado por el servidor\n";
    exit(1);
} elseif (stripos($message, 'Token de autenticación') !== false || 
          stripos($message, 'autenticación inválido') !== false ||
          stripos($message, 'autenticación faltante') !== false) {
    echo "   ❌ ERROR: Problema de autenticación detectado en el mensaje\n";
    echo "   Mensaje: $message\n";
    exit(1);
} elseif ($httpCode === 200 || $httpCode === 201) {
    echo "   ✅ ÉXITO: Petición procesada correctamente\n";
    echo "   HTTP Code: $httpCode\n";
} elseif ($httpCode === 422) {
    echo "   ⚠️ ADVERTENCIA: Validación de datos falló (422)\n";
    echo "   Pero la autenticación pasó correctamente ✅\n";
    if (!empty($errores)) {
        echo "   Errores de validación:\n";
        foreach ($errores as $error) {
            echo "     - $error\n";
        }
    }
} else {
    echo "   ⚠️ Código HTTP: $httpCode\n";
    echo "   Mensaje: $message\n";
    if ($state === 'success' || $state === 'info') {
        echo "   ✅ Estado positivo: $state\n";
    } else {
        echo "   ⚠️ Estado: $state\n";
    }
}

echo "\n==============================================\n";
echo "✅ PRUEBA COMPLETADA\n";
echo "==============================================\n";
echo "\nRespuesta completa del servidor:\n";
echo json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";



