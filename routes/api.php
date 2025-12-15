<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VehiculoController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\SincronizacionController;

// Ruta de autenticación OAuth (sin autenticación requerida)
Route::post('/oauth/token', [AuthController::class, 'token']);

// Ruta para gestionar vehículos
// Nota importante:
// - NO usa middleware auth:api para evitar que Passport valide el token automáticamente
// - La validación del token se hace manualmente dentro del controlador
// - Se usa withoutMiddleware para excluir explícitamente el middleware Authenticate
// - Se aplica skip.passport.auth para evitar que Passport valide automáticamente
Route::post('/gestionarVehiculo', [VehiculoController::class, 'gestionar'])
    ->withoutMiddleware([\Illuminate\Auth\Middleware\Authenticate::class])
    ->middleware('skip.passport.auth');

// ============================================================================
// RUTAS EXCLUSIVAS PARA BLUESKY - Solo accesibles para client_id 5
// ============================================================================
// Ruta para sincronizar usuarios desde la tabla users
Route::post('/sincronizarUsuarios', [UsuarioController::class, 'sincronizarUsuarios'])
    ->middleware('auth:api');

// Ruta para sincronizar usuarios desde la tabla conf_personal
Route::post('/sincronizarUsuariosPersonal', [UsuarioController::class, 'sincronizarUsuariosPersonal'])
    ->middleware('auth:api');

// Rutas de sincronización para BLUESKY (client_id 5)
Route::post('/sincronizarMarcas', [SincronizacionController::class, 'sincronizarMarcas'])
    ->middleware('auth:api');
Route::post('/sincronizarLineas', [SincronizacionController::class, 'sincronizarLineas'])
    ->middleware('auth:api');
Route::post('/sincronizarClases', [SincronizacionController::class, 'sincronizarClases'])
    ->middleware('auth:api');
Route::post('/sincronizarTiposServicio', [SincronizacionController::class, 'sincronizarTiposServicio'])
    ->middleware('auth:api');
Route::post('/sincronizarTiposCombustible', [SincronizacionController::class, 'sincronizarTiposCombustible'])
    ->middleware('auth:api');
Route::post('/sincronizarAvenidas', [SincronizacionController::class, 'sincronizarAvenidas'])
    ->middleware('auth:api');
Route::post('/sincronizarDirecciones', [SincronizacionController::class, 'sincronizarDirecciones'])
    ->middleware('auth:api');
Route::post('/sincronizarMarcasEquipos', [SincronizacionController::class, 'sincronizarMarcasEquipos'])
    ->middleware('auth:api');
Route::post('/sincronizarModelosEquipos', [SincronizacionController::class, 'sincronizarModelosEquipos'])
    ->middleware('auth:api');
Route::post('/sincronizarModosTransporte', [SincronizacionController::class, 'sincronizarModosTransporte'])
    ->middleware('auth:api');
Route::post('/sincronizarListaDiccionario', [SincronizacionController::class, 'sincronizarListaDiccionario'])
    ->middleware('auth:api');
Route::post('/sincronizarDiccionario', [SincronizacionController::class, 'sincronizarDiccionario'])
    ->middleware('auth:api');
Route::post('/sincronizarPuntosOperativos', [SincronizacionController::class, 'sincronizarPuntosOperativos'])
    ->middleware('auth:api');
Route::post('/sincronizarTiposUnidades', [SincronizacionController::class, 'sincronizarTiposUnidades'])
    ->middleware('auth:api');
Route::post('/sincronizarUnidades', [SincronizacionController::class, 'sincronizarUnidades'])
    ->middleware('auth:api');
Route::post('/sincronizarTiposDocumento', [SincronizacionController::class, 'sincronizarTiposDocumento'])
    ->middleware('auth:api');
Route::post('/sincronizarCda', [SincronizacionController::class, 'sincronizarCda'])
    ->middleware('auth:api');
Route::post('/sincronizarVariables', [SincronizacionController::class, 'sincronizarVariables'])
    ->middleware('auth:api');
Route::post('/sincronizarLimitesLegales', [SincronizacionController::class, 'sincronizarLimitesLegales'])
    ->middleware('auth:api');
Route::post('/sincronizarLimitesLegalesVariables', [SincronizacionController::class, 'sincronizarLimitesLegalesVariables'])
    ->middleware('auth:api');
Route::post('/sincronizarTiposEquipos', [SincronizacionController::class, 'sincronizarTiposEquipos'])
    ->middleware('auth:api');
Route::post('/sincronizarEquipos', [SincronizacionController::class, 'sincronizarEquipos'])
    ->middleware('auth:api');
Route::post('/sincronizarUsuariosExternos', [SincronizacionController::class, 'sincronizarUsuariosExternos'])
    ->middleware('auth:api');
Route::post('/sincronizarVisitas', [SincronizacionController::class, 'sincronizarVisitas'])
    ->middleware('auth:api');
Route::post('/sincronizarVisitasDetalle', [SincronizacionController::class, 'sincronizarVisitasDetalle'])
    ->middleware('auth:api');
Route::post('/sincronizarVisitasPersonal', [SincronizacionController::class, 'sincronizarVisitasPersonal'])
    ->middleware('auth:api');
Route::post('/sincronizarVehiculos', [SincronizacionController::class, 'sincronizarVehiculos'])
    ->middleware('auth:api');
Route::post('/sincronizarVisitasLote', [SincronizacionController::class, 'sincronizarVisitasLote'])
    ->middleware('auth:api');
Route::post('/sincronizarVisitasLoteVin', [SincronizacionController::class, 'sincronizarVisitasLoteVin'])
    ->middleware('auth:api');
Route::post('/sincronizarUbicaciones', [SincronizacionController::class, 'sincronizarUbicaciones'])
    ->middleware('auth:api');
Route::post('/sincronizarSedes', [SincronizacionController::class, 'sincronizarSedes'])
    ->middleware('auth:api');

// Ruta para obtener tabla de vehículos
Route::post('/tablaVehiculos', [VehiculoController::class, 'tablaVehiculos'])
    ->middleware('auth:api');

Route::prefix('v1')->group(function () {
    Route::post('/data', [DataController::class, 'store']);
    Route::get('/data', [DataController::class, 'index']);
});
