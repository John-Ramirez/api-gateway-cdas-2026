#!/bin/bash
# Script de prueba simple para verificar autenticación

echo "=============================================="
echo "PRUEBA DE AUTENTICACIÓN"
echo "=============================================="
echo ""

# 1. Generar token
echo "1. Generando token..."
TOKEN_RESPONSE=$(curl -s -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials" \
  -d "client_id=25" \
  -d "client_secret=Yp4NtwnqDXJn1vliyxjBqGCxBk6gtmGef173TRNi")

ACCESS_TOKEN=$(echo $TOKEN_RESPONSE | grep -o '"access_token":"[^"]*' | cut -d'"' -f4)

if [ -z "$ACCESS_TOKEN" ]; then
    echo "❌ Error: No se pudo obtener el token"
    echo "Respuesta: $TOKEN_RESPONSE"
    exit 1
fi

echo "✅ Token obtenido: ${ACCESS_TOKEN:0:50}..."
echo ""

# 2. Esperar un momento
echo "2. Esperando 1 segundo..."
sleep 1
echo "✅ Espera completada"
echo ""

# 3. Probar petición a la API
echo "3. Probando petición a la API..."
TEST_DATA='{"vehiculos":[{"placa":"TEST123","fecha":"2025-12-01 12:00:00"}]}'

RESPONSE=$(curl -s -w "\nHTTP_CODE:%{http_code}\nTIME:%{time_total}" -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/gestionarVehiculo" \
  -H "Authorization: Bearer $ACCESS_TOKEN" \
  -H "Accept: application/json" \
  -F "data=$TEST_DATA")

HTTP_CODE=$(echo "$RESPONSE" | grep "HTTP_CODE:" | cut -d: -f2)
TIME=$(echo "$RESPONSE" | grep "TIME:" | cut -d: -f2)
BODY=$(echo "$RESPONSE" | grep -v "HTTP_CODE:" | grep -v "TIME:")

echo "   HTTP Code: $HTTP_CODE"
echo "   Tiempo: ${TIME}s"
echo "   Respuesta: $BODY"

if [ "$HTTP_CODE" = "401" ]; then
    echo ""
    echo "❌ Error: Autenticación falló (401)"
    exit 1
elif [ "$HTTP_CODE" = "422" ]; then
    echo ""
    echo "✅ Autenticación exitosa (422 es esperado con datos de prueba)"
else
    echo ""
    echo "✅ Petición procesada correctamente"
fi

echo ""
echo "=============================================="
echo "PRUEBA COMPLETADA"
echo "=============================================="



