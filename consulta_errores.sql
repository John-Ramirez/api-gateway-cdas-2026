-- Consulta SQL para verificar los registros en vehiculos_errores
-- Ejecutar en PostgreSQL

-- Verificar en el esquema correcto
SELECT 
    id,
    client_id,
    client_name,
    estado,
    total_vehiculos,
    vehiculos_procesados,
    created_at,
    LENGTH(json_data) as tamanio_json_bytes
FROM fuentes_moviles_pruebas.vehiculos_errores
ORDER BY created_at DESC
LIMIT 10;

-- Contar total de registros
SELECT COUNT(*) as total_registros 
FROM fuentes_moviles_pruebas.vehiculos_errores;

-- Ver los últimos 5 registros con más detalle
SELECT 
    id,
    client_id,
    client_name,
    estado,
    total_vehiculos,
    vehiculos_procesados,
    errores,
    repetidos,
    ip_address,
    created_at
FROM fuentes_moviles_pruebas.vehiculos_errores
ORDER BY created_at DESC
LIMIT 5;



