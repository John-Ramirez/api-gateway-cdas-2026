<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportWhen(function (Throwable $e) {
            if ($e instanceof OAuthServerException) {
                return str_contains($e->getMessage(), 'denied the request');
            }
            
            if ($e instanceof RouteNotFoundException && str_contains($e->getMessage(), 'login')) {
                return true;
            }
            
            if ($e instanceof AuthenticationException) {
                return true;
            }
            
            return false;
        });
        // Para rutas API, siempre devolver JSON en lugar de HTML
        $exceptions->shouldRenderJsonWhen(function ($request, Throwable $e) {
            if ($request->is('api/*')) {
                return true;
            }
            return $request->expectsJson();
        });
        
        // Manejar errores de autenticación para rutas API
        // Mantener la misma estructura que espera el código Python
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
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
        });
        
        // Manejar errores de ruta no encontrada (404) para rutas API
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ruta no encontrada',
                    'error' => 'not_found',
                    'path' => $request->path()
                ], 404, [], JSON_UNESCAPED_UNICODE);
            }
        });
        
        // Manejar errores de ruta no encontrada (cuando Passport intenta redirigir a login)
        $exceptions->render(function (RouteNotFoundException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                // Si es un error de ruta relacionado con autenticación, devolver error de autenticación
                if (str_contains($e->getMessage(), 'login') || str_contains($e->getMessage(), 'Route')) {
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
                // Si no es de autenticación, devolver 404
                return response()->json([
                    'success' => false,
                    'message' => 'Ruta no encontrada',
                    'error' => 'not_found',
                    'path' => $request->path()
                ], 404, [], JSON_UNESCAPED_UNICODE);
            }
        });
    })->create();
