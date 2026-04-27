<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Envíos de Pruebas - Proyecto Punto a Punto | SDA</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: linear-gradient(135deg, #2d5016 0%, #4a7c2a 50%, #6ba84a 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #1e5016 0%, #2d7c2a 50%, #4ba84a 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
        }
        .logo-container {
            margin-bottom: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .logo-container img {
            max-height: 100px;
            max-width: 300px;
            height: auto;
            object-fit: contain;
            transition: transform 0.3s ease;
        }
        .logo-container img:hover {
            transform: scale(1.05);
        }
        .logo-header {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .logo-header img {
            max-height: 80px;
            max-width: 280px;
            height: auto;
            object-fit: contain;
        }
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .header p {
            font-size: 1.2em;
            opacity: 0.9;
        }
        .content {
            padding: 40px;
        }
        .section {
            margin-bottom: 40px;
            padding: 30px;
            background: #ffffff;
            border-radius: 8px;
            border-left: 4px solid #2d7c2a;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .section h2 {
            color: #1e5016;
            font-size: 1.8em;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section h3 {
            color: #2d7c2a;
            font-size: 1.4em;
            margin-top: 25px;
            margin-bottom: 15px;
        }
        .section p, .section li {
            font-size: 1.1em;
            margin-bottom: 12px;
            color: #555;
        }
        .section ul {
            margin-left: 30px;
            margin-top: 15px;
        }
        .section li {
            margin-bottom: 10px;
        }
        .code-block {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 6px;
            overflow-x: auto;
            margin: 15px 0;
            font-family: 'Courier New', monospace;
            font-size: 0.95em;
            line-height: 1.5;
        }
        .code-block code {
            color: #f8f8f2;
        }
        .url-box {
            background: #e8f5e9;
            border: 2px solid #2d7c2a;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
            font-family: 'Courier New', monospace;
            font-size: 1.1em;
            word-break: break-all;
            color: #1e5016;
            font-weight: 600;
        }
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .warning-box strong {
            color: #856404;
        }
        .info-box {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .success-box {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .icon {
            font-size: 1.2em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table th, table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        table th {
            background: #2d7c2a;
            color: white;
            font-weight: 600;
        }
        table tr:hover {
            background: #f5f5f5;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: 600;
            margin-left: 8px;
        }
        .badge-success {
            background: #28a745;
            color: white;
        }
        .badge-warning {
            background: #ffc107;
            color: #856404;
        }
        .badge-error {
            background: #dc3545;
            color: white;
        }
        a {
            color: #2d7c2a;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
            color: #1e5016;
        }
        .content {
            background: #fafafa;
        }
        .download-section {
            background: linear-gradient(135deg, #f5f5f5 0%, #ffffff 100%);
            border-radius: 8px;
            padding: 30px;
            margin: 20px 0;
            border: 1px solid #e0e0e0;
        }
        .download-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .download-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .download-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 16px rgba(45, 124, 42, 0.2);
            border-color: #2d7c2a;
        }
        .download-card h4 {
            color: #1e5016;
            font-size: 1.2em;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .download-card p {
            color: #666;
            font-size: 0.95em;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        .download-btn {
            display: inline-block;
            background: linear-gradient(135deg, #2d7c2a 0%, #4ba84a 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.95em;
            box-shadow: 0 2px 6px rgba(45, 124, 42, 0.3);
        }
        .download-btn:hover {
            background: linear-gradient(135deg, #1e5016 0%, #2d7c2a 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(45, 124, 42, 0.4);
            text-decoration: none;
            color: white;
        }
        .download-btn:active {
            transform: translateY(0);
        }
        .file-icon {
            font-size: 1.5em;
            margin-right: 8px;
        }
        .info-badge {
            display: inline-block;
            background: #e3f2fd;
            color: #1976d2;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin-bottom: 15px;
        }
        .excel-card {
            background: linear-gradient(135deg, #fff9e6 0%, #ffffff 100%);
            border: 2px solid #ffc107;
        }
        .excel-card h4 {
            color: #856404;
        }
        .description-card {
            background: linear-gradient(135deg, #e8f5e9 0%, #ffffff 100%);
            border: 2px solid #4caf50;
        }
        .description-card h4 {
            color: #2e7d32;
        }
        /* Botones para cambiar de sección (arriba) */
        .section-switcher {
            margin-top: 24px;
            padding: 20px;
            background: rgba(0,0,0,0.15);
            border-radius: 10px;
            text-align: center;
        }
        .section-switcher-label {
            display: block;
            font-size: 0.95em;
            margin-bottom: 12px;
            opacity: 0.95;
        }
        .tabs-wrap {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .tab-btn {
            padding: 14px 28px;
            background: rgba(255,255,255,0.25);
            border: 2px solid rgba(255,255,255,0.8);
            color: white;
            font-size: 1.05em;
            font-weight: 600;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .tab-btn:hover {
            background: rgba(255,255,255,0.35);
            border-color: white;
        }
        .tab-btn.active {
            background: white;
            color: #1e5016;
            border-color: white;
        }
        .content-panel {
            display: none;
        }
        .content-panel.active {
            display: block;
        }
        .email-contact {
            display: inline-block;
            background: #e8f5e9;
            padding: 10px 16px;
            border-radius: 8px;
            margin: 6px 8px 6px 0;
            color: #1e5016;
            font-weight: 600;
            text-decoration: none;
        }
        .email-contact:hover {
            background: #c8e6c9;
            color: #1e5016;
        }
    </style>
</head>
<body>
    <!-- Versión página: proveedores + sedes CDA (pestañas) - actualizado 2026-02 -->
    <div class="container">
            <div class="header">
                <h1>🚗 Sistema de Envíos de Pruebas</h1>
                <p><strong>Proyecto Punto a Punto</strong> - Envío desde CDAs hacia la SDA</p>
                <div class="logo-header">
                    <img src="{{ asset('img/Logo SDA Verde.png') }}" 
                         alt="Logo SDA" 
                         onerror="this.style.display='none'">
                </div>
                <div class="section-switcher">
                    <span class="section-switcher-label">Seleccione la sección a consultar:</span>
                    <div class="tabs-wrap">
                        <button type="button" class="tab-btn active" data-panel="proveedores" aria-pressed="true">
                            Proveedores de software
                        </button>
                        <button type="button" class="tab-btn" data-panel="sedes-cda" aria-pressed="false">
                            Sedes de Centros de Diagnóstico Automotor (CDA)
                        </button>
                    </div>
                </div>
            </div>

        <div class="content">
            <!-- Panel: Proveedores de software -->
            <div id="panel-proveedores" class="content-panel active">
            <!-- Sección 1: Qué es el sistema -->
            <div class="section">
                <h2><span class="icon">📋</span> ¿Qué es este sistema?</h2>
                <p>
                    El <strong>Sistema de Envíos de Pruebas del Proyecto Punto a Punto</strong> es una plataforma 
                    desarrollada por la <strong>Secretaría Distrital de Ambiente (SDA)</strong> que permite a los 
                    <strong>Centros de Diagnóstico Automotor (CDAs)</strong> del <strong>Distrito Capital de Bogotá</strong> 
                    enviar de forma segura y estandarizada los resultados de las pruebas de emisiones contaminantes 
                    realizadas a los vehículos desde cada una de sus sedes.
                </p>
                <p>
                    Este sistema implementa el <strong>envío punto a punto desde los CDAs hacia la SDA</strong>, 
                    garantizando la integridad, trazabilidad y validación de los datos de las pruebas de emisiones, 
                    facilitando el cumplimiento de las normativas ambientales y el control de la calidad del aire en Bogotá.
                </p>
                <div class="info-box">
                    <strong>📍 Alcance:</strong><br>
                    Este sistema está diseñado específicamente para que los CDAs del Distrito Capital de Bogotá 
                    realicen el envío de las pruebas desde cada una de sus sedes operativas.
                </div>
            </div>

            <!-- Sección 2: Autenticación -->
            <div class="section">
                <h2><span class="icon">🔐</span> Autenticación</h2>
                
                <h3>URL de Autenticación</h3>
                <div class="url-box">
                    POST https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token
                </div>

                <div class="warning-box">
                    <strong>⚠️ IMPORTANTE - Credenciales:</strong><br>
                    Las credenciales de acceso (client_id y client_secret) son otorgadas exclusivamente por la 
                    Secretaría Distrital de Ambiente a los proveedores de software autorizados. 
                    <strong>No hay credenciales de prueba habilitadas.</strong> Para obtener sus credenciales, 
                    debe contactar directamente con la entidad.
                </div>

                <h3>¿Cómo funciona la autenticación?</h3>
                <p>El sistema utiliza <strong>OAuth 2.0</strong> con el flujo <strong>client_credentials</strong>:</p>
                
                <div style="margin: 20px 0;">
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #2d7c2a;">
                        <strong style="color: #1e5016; display: block; margin-bottom: 10px;">1. Solicitud de Token</strong>
                        <p style="margin: 0; color: #555;">Envíe una petición POST a la URL de autenticación con sus credenciales.</p>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #2d7c2a;">
                        <strong style="color: #1e5016; display: block; margin-bottom: 10px;">2. Parámetros requeridos</strong>
                        <ul style="margin: 10px 0 0 20px; color: #555;">
                            <li><code>grant_type</code>: "client_credentials"</li>
                            <li><code>client_id</code>: Su identificador de cliente (otorgado por la SDA)</li>
                            <li><code>client_secret</code>: Su secreto de cliente (otorgado por la SDA)</li>
                        </ul>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #2d7c2a;">
                        <strong style="color: #1e5016; display: block; margin-bottom: 10px;">3. Respuesta</strong>
                        <p style="margin: 0; color: #555;">El sistema devuelve un token de acceso (Bearer Token) válido por 3 meses.</p>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #2d7c2a;">
                        <strong style="color: #1e5016; display: block; margin-bottom: 10px;">4. Uso del Token</strong>
                        <p style="margin: 0; color: #555;">Incluya el token en el header <code>Authorization</code> de todas las peticiones posteriores.</p>
                    </div>
                </div>

                <h3>Ejemplo de Solicitud de Autenticación</h3>
                <div class="code-block">
<code>POST /api/oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials
&client_id=TU_CLIENT_ID
&client_secret=TU_CLIENT_SECRET</code>
                </div>

                <h3>Ejemplo de Respuesta Exitosa</h3>
                <div class="code-block">
<code>{
    "token_type": "Bearer",
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "expires_in": 7948800
}</code>
                </div>
            </div>

            <!-- Sección 3: Envío de Pruebas -->
            <div class="section">
                <h2><span class="icon">📤</span> Envío de Pruebas</h2>
                
                <h3>URL para Enviar Pruebas</h3>
                <div class="url-box">
                    POST https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/gestionarVehiculo
                </div>

                <h3>Headers Requeridos</h3>
                <div class="code-block">
<code>Authorization: Bearer {access_token}
Content-Type: application/json</code>
                </div>

                <h3>Formato de la Petición</h3>
                <p>Puede enviar un solo vehículo o un array de vehículos:</p>
                
                <div class="info-box">
                    <strong>Formato 1:</strong> Un solo vehículo como objeto JSON<br>
                    <strong>Formato 2:</strong> Múltiples vehículos como array JSON
                </div>

                <h3>Ejemplo de Petición (Un Vehículo)</h3>
                <div class="code-block">
<code>POST /api/gestionarVehiculo
Authorization: Bearer {tu_token}
Content-Type: application/json

{
    "tipo_ciclo": 1,
    "placa": "ABC123",
    "fecha_hora_inicio_prueba": "2025-05-29 08:10:10",
    "numero_serie_fisico": "123456",
    "numero_consecutivo_prueba": 717,
    ...
}</code>
                </div>

                <h3>Ejemplo de Petición (Múltiples Vehículos)</h3>
                <div class="code-block">
<code>POST /api/gestionarVehiculo
Authorization: Bearer {tu_token}
Content-Type: application/json

[
    {
        "tipo_ciclo": 1,
        "placa": "ABC123",
        ...
    },
    {
        "tipo_ciclo": 2,
        "placa": "XYZ789",
        ...
    }
]</code>
                </div>
            </div>

            <!-- Sección 4: Validaciones -->
            <div class="section">
                <h2><span class="icon">✅</span> Validaciones Principales</h2>
                
                <p>El sistema realiza validaciones exhaustivas antes de guardar los datos:</p>

                <h3>1. Validación de Datos Básicos</h3>
                <ul>
                    <li>Campos obligatorios presentes y con formato correcto</li>
                    <li>Tipos de datos correctos (números, fechas, strings)</li>
                    <li>Rangos válidos para valores numéricos</li>
                    <li>Formatos de fecha y hora válidos</li>
                </ul>

                <h3>2. Validación de Duplicados</h3>
                <div class="warning-box">
                    <strong>⚠️ Prevención de Duplicados:</strong><br>
                    Un vehículo se considera duplicado si coinciden <strong>exactamente</strong> los siguientes campos:
                    <ul style="margin-top: 10px;">
                        <li><code>fecha_hora_inicio_prueba</code></li>
                        <li><code>placa</code></li>
                        <li><code>numero_serie_fisico</code></li>
                        <li><code>numero_consecutivo_prueba</code></li>
                    </ul>
                    Si se detecta un duplicado, el vehículo <strong>NO se guardará</strong> y se reportará en la respuesta.
                </div>

                <h3>3. Validación de Referencias</h3>
                <ul>
                    <li><strong>Clase de vehículo:</strong> Debe existir y estar activa</li>
                    <li><strong>Marca y Línea:</strong> Deben existir, estar activas y ser compatibles</li>
                    <li><strong>Tipo de Combustible:</strong> Debe existir y estar activo</li>
                    <li><strong>Modo de Transporte:</strong> Debe existir y estar activo (si se proporciona)</li>
                    <li><strong>Tipo de Servicio:</strong> Debe existir y estar activo (si se proporciona)</li>
                    <li><strong>CDA:</strong> Debe existir (si se proporciona)</li>
                    <li><strong>Usuario Externo (NIT):</strong> El NIT debe estar creado y registrado en la plataforma 
                        <strong>SIIFMO</strong>, que es donde se almacena toda la información de usuarios externos. 
                        Debe existir, estar activo y pertenecer al programa indicado.</li>
                    <li><strong>ID de Sede (id_sede):</strong> <strong>OBLIGATORIO</strong> - Debe corresponder a una 
                        de las sedes registradas en la plataforma. Cada CDA debe integrar el <code>id_sede</code> 
                        correspondiente a cada una de sus sedes operativas registradas en el sistema.</li>
                </ul>
                
                <div class="warning-box">
                    <strong>⚠️ IMPORTANTE - ID de Sede:</strong><br>
                    En todos los envíos se debe integrar el campo <code>id_sede</code> correspondiente a cada una 
                    de las sedes registradas en la plataforma. Este campo es obligatorio para la correcta 
                    identificación y trazabilidad de la sede desde donde se realiza la prueba.
                </div>

                <h3>4. Validación de Placas</h3>
                <p>Las placas se validan según el tipo de ciclo:</p>
                <table>
                    <thead>
                        <tr>
                            <th>Tipo de Ciclo</th>
                            <th>Formatos Válidos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1 (Diesel)</td>
                            <td>ABC123, 123ABC</td>
                        </tr>
                        <tr>
                            <td>2 (Otto)</td>
                            <td>ABC123</td>
                        </tr>
                        <tr>
                            <td>3 (Moto)</td>
                            <td>ABC12, ABC12D, 123ABC</td>
                        </tr>
                    </tbody>
                </table>

                <h3>5. Validaciones Específicas por Ciclo y Programa</h3>
                <ul>
                    <li>Validaciones de campos requeridos según el tipo de ciclo</li>
                    <li>Validaciones de rangos y valores permitidos según el programa</li>
                    <li>Validaciones de coherencia entre campos relacionados</li>
                </ul>
            </div>

            <!-- Sección 5: Respuesta JSON -->
            <div class="section">
                <h2><span class="icon">📥</span> Formato de Respuesta JSON</h2>
                
                <p>El sistema siempre responde con un formato JSON estructurado:</p>

                <h3>Estructura General</h3>
                <div class="code-block">
<code>{
    "data": {
        "headers": {},
        "original": {
            "name": "Correcto" | "Alerta",
            "state": "success" | "warning",
            "message": "Mensaje descriptivo",
            "aErrores": [],
            "aRepetidos": [],
            "proveedor": "Nombre del proveedor"
        },
        "exception": null
    }
}</code>
                </div>

                <h3>Respuesta Exitosa (HTTP 200)</h3>
                <div class="success-box">
                    <strong>✅ Estado: success</strong><br>
                    Cuando todos los vehículos se procesan y guardan correctamente.
                </div>
                <div class="code-block">
<code>{
    "data": {
        "headers": {},
        "original": {
            "name": "Correcto",
            "state": "success",
            "message": "Cargue realizado correctamente. 1 vehículo(s) guardado(s).",
            "aErrores": [],
            "aRepetidos": [],
            "proveedor": "desarollador_pepito"
        },
        "exception": null
    }
}</code>
                </div>

                <h3>Respuesta con Advertencias (HTTP 422)</h3>
                <div class="warning-box">
                    <strong>⚠️ Estado: warning</strong><br>
                    Cuando hay vehículos con errores de validación, duplicados, o problemas al guardar.
                </div>
                <div class="code-block">
<code>{
    "data": {
        "headers": {},
        "original": {
            "name": "Alerta",
            "state": "warning",
            "message": "Datos no cargados",
            "aErrores": [
                "Vehiculo 1: El campo 'placa' es obligatorio"
            ],
            "aRepetidos": [
                "Placa: DIE012, Fecha Inicio Prueba: 2025/05/29 08:10:10, Serial del Equipo: 123456, Consecutivo de la Prueba: 717"
            ],
            "proveedor": "desarollador_pepito"
        },
        "exception": null
    }
}</code>
                </div>

                <h3>Campos de la Respuesta</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Campo</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>name</code></td>
                            <td>"Correcto" para éxito, "Alerta" para advertencias</td>
                        </tr>
                        <tr>
                            <td><code>state</code></td>
                            <td>"success" (HTTP 200) o "warning" (HTTP 422)</td>
                        </tr>
                        <tr>
                            <td><code>message</code></td>
                            <td>Mensaje descriptivo del resultado</td>
                        </tr>
                        <tr>
                            <td><code>aErrores</code></td>
                            <td>Array de errores de validación o guardado (vacío si no hay errores)</td>
                        </tr>
                        <tr>
                            <td><code>aRepetidos</code></td>
                            <td>Array de vehículos duplicados detectados (vacío si no hay duplicados)</td>
                        </tr>
                        <tr>
                            <td><code>proveedor</code></td>
                            <td>Nombre del proveedor de software identificado por el token</td>
                        </tr>
                    </tbody>
                </table>

                <h3>Interpretación de Resultados</h3>
                <ul>
                    <li><strong>Si <code>aErrores</code> está vacío y <code>aRepetidos</code> está vacío:</strong> Todos los vehículos se procesaron correctamente.</li>
                    <li><strong>Si <code>aErrores</code> tiene elementos:</strong> Algunos vehículos tienen errores de validación. Revise cada error para corregir los datos.</li>
                    <li><strong>Si <code>aRepetidos</code> tiene elementos:</strong> Algunos vehículos ya existen en el sistema y no se guardaron nuevamente.</li>
                    <li><strong>Si ambos tienen elementos:</strong> Hay vehículos con errores y vehículos duplicados.</li>
                </ul>
            </div>

            <!-- Sección 6: Recursos y Ejemplos -->
            <div class="section">
                <h2><span class="icon">📦</span> Recursos y Ejemplos de Prueba</h2>
                
                <div class="info-box">
                    <strong>📋 Información Importante:</strong><br>
                    A continuación encontrará archivos de ejemplo y documentación que puede utilizar como referencia 
                    para la integración con la API. Estos archivos son <strong>ejemplos de prueba</strong> que muestran 
                    la estructura y formato esperado de los datos para cada tipo de ciclo.
                </div>

                <div class="download-section">
                    <h3>📄 Archivos JSON de Ejemplo por Tipo de Ciclo</h3>
                    <p style="color: #666; margin-bottom: 20px;">
                        Descargue los siguientes archivos JSON que contienen ejemplos de prueba para cada tipo de ciclo. 
                        Estos archivos pueden ser utilizados como referencia para entender la estructura de datos 
                        requerida por la API.
                    </p>
                    
                    <div class="download-grid">
                        <div class="download-card">
                            <h4><span class="file-icon">🚛</span> Ciclo Diesel</h4>
                            <p>Ejemplo de formato JSON para pruebas de vehículos con ciclo Diesel (tipo_ciclo: 1)</p>
                            <a href="/api-cdas/public/descargar/diesel" 
                               class="download-btn">
                                📥 Descargar JSON Diesel
                            </a>
                        </div>

                        <div class="download-card">
                            <h4><span class="file-icon">🚗</span> Ciclo Otto</h4>
                            <p>Ejemplo de formato JSON para pruebas de vehículos con ciclo Otto (tipo_ciclo: 2)</p>
                            <a href="/api-cdas/public/descargar/otto" 
                               class="download-btn">
                                📥 Descargar JSON Otto
                            </a>
                        </div>

                        <div class="download-card">
                            <h4><span class="file-icon">🏍️</span> Ciclo Motos</h4>
                            <p>Ejemplo de formato JSON para pruebas de motocicletas (tipo_ciclo: 3)</p>
                            <a href="/api-cdas/public/descargar/motos" 
                               class="download-btn">
                                📥 Descargar JSON Motos
                            </a>
                        </div>

                        <div class="download-card description-card">
                            <h4><span class="file-icon">📖</span> Descripción de Campos</h4>
                            <p>Archivo JSON con descripciones detalladas de cada campo y sus valores permitidos</p>
                            <a href="/api-cdas/public/descargar/descripcion" 
                               class="download-btn">
                                📥 Descargar Descripción
                            </a>
                        </div>
                    </div>
                </div>

                <div class="download-section">
                    <h3>📊 Base de Datos y Documentación</h3>
                    <p style="color: #666; margin-bottom: 20px;">
                        Documentación completa que explica cada uno de los campos requeridos y la base de datos 
                        que deben reportar los CDAs para la integración con el sistema.
                    </p>
                    
                    <div class="download-grid">
                        <div class="download-card excel-card">
                            <h4><span class="file-icon">📋</span> Base Consolidada para Reportes CDA</h4>
                            <p>Archivo Excel que contiene la explicación detallada de cada campo, tipos de datos, 
                            validaciones y la estructura base que deben reportar los Centros de Diagnóstico Automotor.</p>
                            <a href="/api-cdas/public/descargar/excel" 
                               class="download-btn">
                                📥 Descargar Excel
                            </a>
                        </div>
                    </div>
                </div>

                <div class="warning-box" style="margin-top: 30px;">
                    <strong>⚠️ Nota Importante:</strong><br>
                    Estos archivos son <strong>ejemplos de prueba y referencia</strong>. Los valores contenidos en los 
                    archivos JSON de ejemplo son datos ficticios que deben ser reemplazados con información real al 
                    momento de realizar la integración. Utilice estos archivos como guía para entender la estructura 
                    y formato esperado por la API.
                </div>
            </div>

            <!-- Sección 7: Información Adicional -->
            <div class="section">
                <h2><span class="icon">ℹ️</span> Información Adicional</h2>
                
                <div class="info-box">
                    <strong>📞 Contacto:</strong><br>
                    Para obtener credenciales de acceso o resolver dudas técnicas, contacte a:<br>
                    <strong>Email:</strong> <a href="mailto:CDAS_FM@ambientebogota.gov.co" style="color: #1e5016; font-weight: 600;">CDAS_FM@ambientebogota.gov.co</a>
                </div>

                <div class="info-box">
                    <strong>🔒 Seguridad:</strong><br>
                    Todos los tokens tienen una validez de 3 meses. Cuando expire, debe solicitar un nuevo token 
                    usando el mismo proceso de autenticación.
                </div>

                <div class="success-box">
                    <strong>📊 Seguimiento de Envíos:</strong><br>
                    El seguimiento de los envíos por cada una de las sedes de CDAs puede realizarse en la plataforma 
                    <strong>SIIFMO</strong>. El acceso es enviado por la SDA a cada CDA autorizado.<br><br>
                    <strong>Plataforma SIIFMO:</strong> 
                    <a href="https://dev-siifmo.ambientebogota.gov.co/fuentesMoviles/" 
                       target="_blank" 
                       style="color: #1e5016; font-weight: 600; text-decoration: underline;">
                        https://dev-siifmo.ambientebogota.gov.co/fuentesMoviles/
                    </a>
                </div>
            </div>
            </div>
            <!-- Fin panel Proveedores de software -->

            <!-- Panel: Sedes de Centros de Diagnóstico Automotor (CDA) -->
            <div id="panel-sedes-cda" class="content-panel">
                <div class="section">
                    <h2><span class="icon">📋</span> Guía para Sedes de Centros de Diagnóstico Automotor (CDA)</h2>
                    <p>
                        Esta sección está dirigida a las <strong>sedes de los Centros de Diagnóstico Automotor (CDA)</strong> 
                        que participan en el Proyecto de Comunicación Punto a Punto de la Secretaría Distrital de Ambiente. 
                        Aquí se explica cómo ver la información en la plataforma SIIFMO y cómo registrar o actualizar los datos de acceso.
                    </p>
                    <div class="info-box">
                        Si usted es un <strong>proveedor de software</strong> que integra con la API CDAS, use la pestaña 
                        <strong>«Proveedores de software»</strong> arriba para ver la documentación técnica.
                    </div>
                </div>

                <div class="section">
                    <h2><span class="icon">🔍</span> Cómo ver la información en la plataforma SIIFMO</h2>
                    <p>
                        La plataforma <strong>SIIFMO</strong> (Sistema Integrado de Información de Fuentes Móviles) es el sistema 
                        donde los CDA pueden consultar y gestionar la información relacionada con el Proyecto de Comunicación Punto a Punto.
                    </p>
                    <ul>
                        <li>Una vez que su CDA y sede cuenten con <strong>acceso creado</strong> (ver sección de registro más abajo), 
                            podrán ingresar a SIIFMO con las credenciales proporcionadas.</li>
                        <li>En la plataforma podrán <strong>visualizar y consultar</strong> la información que se envía desde su centro 
                            de diagnóstico en el marco del proyecto.</li>
                        <li>Es importante que el usuario esté correctamente vinculado al <strong>CDA y a la sede</strong> correspondiente 
                            para que la información se asocie adecuadamente.</li>
                    </ul>
                    <div class="success-box">
                        <strong>Plataforma SIIFMO:</strong><br>
                        <a href="https://dev-siifmo.ambientebogota.gov.co/fuentesMoviles/" target="_blank" style="color: #1e5016; font-weight: 600;">
                            https://dev-siifmo.ambientebogota.gov.co/fuentesMoviles/
                        </a>
                    </div>
                </div>

                <div class="section">
                    <h2><span class="icon">📝</span> Registro y actualización de acceso en SIIFMO</h2>
                    <p>
                        En el marco del proceso de seguimiento del envío de información del Proyecto de Comunicación Punto a Punto 
                        de la Secretaría Distrital de Ambiente, es necesario que los Centros de Diagnóstico Automotor (CDA) realicen 
                        el <strong>registro correspondiente en la plataforma SIIFMO</strong>.
                    </p>

                    <h3>Registro de nuevo acceso</h3>
                    <p>Para dicho registro, se debe remitir la siguiente información de la persona que tendrá acceso:</p>
                    <table>
                        <thead>
                            <tr>
                                <th>Dato requerido</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>Nombre completo</strong></td><td>Nombres de la persona que tendrá acceso</td></tr>
                            <tr><td><strong>Apellidos</strong></td><td>Apellidos completos</td></tr>
                            <tr><td><strong>Correo electrónico</strong></td><td>A este correo llegará la información de acceso</td></tr>
                            <tr><td><strong>Número de cédula</strong></td><td>Documento de identidad</td></tr>
                            <tr><td><strong>NIT del CDA y sede</strong></td><td>NIT del Centro de Diagnóstico Automotor y sede (si aplica)</td></tr>
                        </tbody>
                    </table>
                    <p>Con estos datos se procederá a la creación del acceso con los permisos necesarios para la plataforma.</p>

                    <h3>Actualización de roles (CDA con usuario existente)</h3>
                    <p>
                        En caso de que el CDA <strong>ya cuente con un usuario creado previamente</strong> (por ejemplo, cuando se 
                        otorgaron accesos para la Resolución 2703 – placas autorreguladas), se debe enviar un correo 
                        <strong>solicitando la actualización de roles</strong>, indicando claramente:
                    </p>
                    <ul>
                        <li>El <strong>CDA</strong> correspondiente</li>
                        <li>La <strong>sede</strong> correspondiente</li>
                    </ul>
                    <p>Esto garantiza la correcta vinculación con la información que será enviada en el Proyecto de Comunicación Punto a Punto.</p>
                </div>

                <div class="section">
                    <h2><span class="icon">📩</span> Contacto para envío de información</h2>
                    <p>
                        La información solicitada (para <strong>registro nuevo</strong> o para <strong>actualización de roles</strong>) 
                        debe ser enviada a los siguientes correos electrónicos:
                    </p>
                    <p>
                        <a href="mailto:cdas_fm@ambientebogota.gov.co" class="email-contact">📩 cdas_fm@ambientebogota.gov.co</a>
                        <a href="mailto:james.sabala@ambientebogota.gov.co" class="email-contact">📩 james.sabala@ambientebogota.gov.co</a>
                    </p>
                </div>

                <div class="section">
                    <h2><span class="icon">ℹ️</span> Información adicional</h2>
                    <div class="info-box">
                        <strong>📞 Contacto general:</strong><br>
                        Para dudas sobre credenciales o integración: 
                        <a href="mailto:CDAS_FM@ambientebogota.gov.co" style="color: #1e5016; font-weight: 600;">CDAS_FM@ambientebogota.gov.co</a>
                    </div>
                    <div class="success-box">
                        <strong>📊 Plataforma SIIFMO:</strong><br>
                        Consulta y seguimiento de la información de su CDA y sede:<br>
                        <a href="https://dev-siifmo.ambientebogota.gov.co/fuentesMoviles/" target="_blank" style="color: #1e5016; font-weight: 600;">
                            https://dev-siifmo.ambientebogota.gov.co/fuentesMoviles/
                        </a>
                    </div>
                </div>
            </div>
            <!-- Fin panel Sedes CDA -->
        </div>
    </div>
    <script>
        (function() {
            var tabs = document.querySelectorAll('.tab-btn');
            var panels = document.querySelectorAll('.content-panel');
            tabs.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var panelId = 'panel-' + this.getAttribute('data-panel');
                    tabs.forEach(function(b) { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
                    panels.forEach(function(p) { p.classList.remove('active'); });
                    this.classList.add('active');
                    this.setAttribute('aria-pressed', 'true');
                    var target = document.getElementById(panelId);
                    if (target) target.classList.add('active');
                });
            });
        })();
    </script>
</body>
</html>
