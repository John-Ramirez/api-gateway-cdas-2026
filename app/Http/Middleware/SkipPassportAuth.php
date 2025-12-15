<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware que omite la validación de Passport para rutas específicas
 * Permite que el controlador maneje la autenticación manualmente
 */
class SkipPassportAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Log para verificar que el middleware se está ejecutando
        \Illuminate\Support\Facades\Log::info('SkipPassportAuth middleware ejecutado', [
            'path' => $request->path(),
            'method' => $request->method(),
            'has_auth_header' => $request->hasHeader('Authorization'),
        ]);
        
        // IMPORTANTE: Establecer el usuario como null ANTES de cualquier otra operación
        // Esto previene que Passport intente autenticar automáticamente
        $request->setUserResolver(function () {
            return null;
        });
        
        // Simplemente pasar la petición sin validar autenticación
        // El controlador se encargará de validar el token manualmente
        return $next($request);
    }
}

