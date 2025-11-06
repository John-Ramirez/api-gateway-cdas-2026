<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VehiculoController;

// Ruta de autenticación OAuth (sin autenticación requerida)
Route::post('/public/oauth/token', [AuthController::class, 'token']);

// Ruta para gestionar vehículos (requiere autenticación)
Route::post('/public/gestionarVehiculo', [VehiculoController::class, 'gestionar'])
    ->middleware('auth:api');

Route::prefix('v1')->group(function () {
    Route::post('/data', [DataController::class, 'store']);
    Route::get('/data', [DataController::class, 'index']);
});
