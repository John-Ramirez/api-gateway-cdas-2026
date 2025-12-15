<?php
/**
 * Script de prueba completo para verificar el proceso de autenticación
 * Ejecutar desde la línea de comandos: php test_auth_completo.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Passport\Client;

echo "==============================================\n";
echo "SCRIPT DE PRUEBA COMPLETO DE AUTENTICACIÓN\n";
echo "==============================================\n\n";

// Configuración
$clientId = 25;
$clientSecret = 'Yp4NtwnqDXJn1vliyxjBqGCxBk6gtmGef173TRNi';
$baseUrl = 'https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public';

// 1. Generar un token de prueba
echo "1. Generando token de prueba...\n";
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
$curlError = curl_error($ch);
curl_close($ch);

$endTime = microtime(true);
$elapsed = ($endTime - $startTime) * 1000;

echo "   Tiempo de generación: {$elapsed} ms\n";
echo "   HTTP Code: $httpCode\n";

if ($curlError) {
    echo "   ❌ Error cURL: $curlError\n";
    exit(1);
}

if ($httpCode !== 200) {
    echo "   ❌ Error al generar token:\n";
    echo "   $tokenResponse\n";
    exit(1);
}

$tokenData = json_decode($tokenResponse, true);
if (!isset($tokenData['access_token'])) {
    echo "   ❌ Error: No se recibió access_token\n";
    echo "   Respuesta: $tokenResponse\n";
    exit(1);
}

$accessToken = $tokenData['access_token'];
echo "   ✅ Token generado: " . substr($accessToken, 0, 50) . "...\n\n";

// 2. Decodificar el JWT para obtener el token_id
echo "2. Decodificando JWT...\n";
$parts = explode('.', $accessToken);
if (count($parts) !== 3) {
    echo "   ❌ Error: JWT con formato incorrecto\n";
    exit(1);
}

$payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
if (!isset($payload['jti']) || !isset($payload['aud'])) {
    echo "   ❌ Error: JWT sin jti o aud\n";
    exit(1);
}

$tokenId = $payload['jti'];
$clientIdFromToken = $payload['aud'];
echo "   ✅ Token ID (jti): " . substr($tokenId, 0, 30) . "...\n";
echo "   ✅ Client ID (aud): $clientIdFromToken\n\n";

// 3. Esperar un momento para que se complete la transacción
echo "3. Esperando 500ms para que se complete la transacción...\n";
usleep(500000); // 500ms
echo "   ✅ Espera completada\n\n";

// 4. Verificar que el token está en la base de datos
echo "4. Verificando token en la base de datos...\n";
$tokenDb = DB::connection('api_users')
    ->table('oauth_access_tokens')
    ->where('id', $tokenId)
    ->where('client_id', $clientIdFromToken)
    ->first(['id', 'client_id', 'revoked', 'expires_at', 'created_at']);

if (!$tokenDb) {
    echo "   ❌ Error: Token NO encontrado en la base de datos\n";
    echo "   Buscando token_id: " . substr($tokenId, 0, 30) . "...\n";
    echo "   Buscando client_id: $clientIdFromToken\n";
    
    // Verificar si existe con otro client_id
    $tokenAny = DB::connection('api_users')
        ->table('oauth_access_tokens')
        ->where('id', $tokenId)
        ->first(['id', 'client_id', 'revoked', 'expires_at', 'created_at']);
    
    if ($tokenAny) {
        echo "   ⚠️ Token encontrado pero con client_id diferente: {$tokenAny->client_id}\n";
    }
    
    exit(1);
}

echo "   ✅ Token encontrado en BD:\n";
echo "      - ID: " . substr($tokenDb->id, 0, 30) . "...\n";
echo "      - Client ID: {$tokenDb->client_id}\n";
echo "      - Revoked: " . ($tokenDb->revoked ? 'SI ❌' : 'NO ✅') . "\n";
echo "      - Expires At: {$tokenDb->expires_at}\n";
echo "      - Created At: {$tokenDb->created_at}\n";

if ($tokenDb->revoked) {
    echo "\n   ❌ Error: Token está revocado\n";
    exit(1);
}

$now = now();
if ($tokenDb->expires_at && strtotime($tokenDb->expires_at) < $now->timestamp) {
    echo "\n   ❌ Error: Token expirado\n";
    exit(1);
}

echo "\n";

// 5. Verificar que el cliente existe
echo "5. Verificando cliente...\n";
$client = Client::on('api_users')->find($clientIdFromToken);
if (!$client) {
    echo "   ❌ Error: Cliente no encontrado\n";
    exit(1);
}
echo "   ✅ Cliente encontrado: {$client->name}\n\n";

// 6. Probar la validación del token (simulando lo que hace el controlador)
echo "6. Probando validación del token (simulando controlador)...\n";
$tokenValido = DB::connection('api_users')
    ->table('oauth_access_tokens')
    ->where('id', $tokenId)
    ->where('client_id', $clientIdFromToken)
    ->where('revoked', false)
    ->where(function($query) {
        $query->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
    })
    ->exists();

if (!$tokenValido) {
    echo "   ❌ Error: Validación del token falló\n";
    exit(1);
}
echo "   ✅ Validación del token exitosa\n\n";

// 7. Probar una petición real a la API con datos mínimos
echo "7. Probando petición real a la API...\n";
$testData = [
    'vehiculos' => [
        [
            'placa' => 'TEST123',
            'fecha' => now()->toDateTimeString(),
        ]
    ]
];

$ch = curl_init("{$baseUrl}/api/gestionarVehiculo");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => [
        'data' => json_encode($testData),
    ],
    CURLOPT_TIMEOUT => 30,
]);

$startTime = microtime(true);
$response = curl_exec($ch);
$endTime = microtime(true);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

$elapsed = ($endTime - $startTime) * 1000; // ms

echo "   Tiempo de respuesta: {$elapsed} ms\n";
echo "   HTTP Code: $httpCode\n";

if ($curlError) {
    echo "   ❌ Error cURL: $curlError\n";
} else {
    $responseData = json_decode($response, true);
    if ($responseData) {
        $message = $responseData['data']['original']['message'] ?? 'Sin mensaje';
        $state = $responseData['data']['original']['state'] ?? 'unknown';
        echo "   Estado: $state\n";
        echo "   Mensaje: $message\n";
        
        if ($httpCode === 401) {
            echo "\n   ❌ Error: Autenticación falló (401)\n";
            echo "   Respuesta completa:\n";
            echo "   " . json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
            exit(1);
        } elseif ($httpCode === 422) {
            echo "   ⚠️ Validación de datos falló (esperado con datos de prueba)\n";
            echo "   ✅ Pero la autenticación pasó correctamente\n";
        } else {
            echo "   ✅ Petición procesada correctamente\n";
        }
    } else {
        echo "   Respuesta: " . substr($response, 0, 200) . "...\n";
    }
}

echo "\n==============================================\n";
echo "✅ PRUEBA COMPLETADA EXITOSAMENTE\n";
echo "==============================================\n";



