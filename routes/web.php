<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;

// Página principal: redirigir a documentación (HTML estático con pestañas Proveedores / Sedes CDA)
Route::get('/', function () {
    return redirect('documentacion.html')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
});
Route::get('/api-cdas/public', function () {
    return redirect('documentacion.html')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
});
Route::get('/api-cdas/public/', function () {
    return redirect('documentacion.html')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
});

// Ruta para descargar archivos de ejemplo
Route::get('/descargar/{archivo}', function ($archivo) {
    $archivosPermitidos = [
        'diesel' => 'Formato Json actualizado prueba DIESEL.json',
        'otto' => 'Formato Json actualizado prueba OTTO.json',
        'motos' => 'Formato Json actualizado prueba MOTOS.json',
        'descripcion' => 'Formato Json actualizado DESCRIPCIÓN GENERAL.json',
        'excel' => 'BASE CONSOLIDADA PARA REPORTES CDA.xlsx'
    ];
    
    if (!isset($archivosPermitidos[$archivo])) {
        abort(404);
    }
    
    $nombreArchivo = $archivosPermitidos[$archivo];
    $rutaArchivo = public_path('info/' . $nombreArchivo);
    
    if (!file_exists($rutaArchivo)) {
        abort(404);
    }
    
    // Obtener el tiempo de modificación para evitar caché
    $ultimaModificacion = filemtime($rutaArchivo);
    
    // Determinar el tipo MIME
    $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
    $mimeTypes = [
        'json' => 'application/json',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'xls' => 'application/vnd.ms-excel',
    ];
    $contentType = $mimeTypes[$extension] ?? 'application/octet-stream';
    
    // Forzar descarga con headers correctos
    return response()->download($rutaArchivo, $nombreArchivo, [
        'Content-Type' => $contentType,
        'Content-Disposition' => 'attachment; filename="' . addslashes($nombreArchivo) . '"',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Pragma' => 'no-cache',
        'Expires' => '0',
        'Last-Modified' => gmdate('D, d M Y H:i:s', $ultimaModificacion) . ' GMT',
    ]);
})->name('descargar.archivo');
