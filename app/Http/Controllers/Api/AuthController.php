<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Laravel\Passport\Client;
use Laravel\Passport\Bridge\Client as BridgeClient;
use Laravel\Passport\Bridge\AccessTokenRepository;
use Laravel\Passport\Bridge\AccessToken;
use League\OAuth2\Server\CryptKey;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{

    /**
     * Autentica un cliente y devuelve un token de acceso
     * Soporta grant_type: client_credentials y password
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function token(Request $request): JsonResponse
    {
        try {
            $grantType = $request->input('grant_type', 'client_credentials');
            
            // Validación base
            $request->validate([
                'grant_type' => 'required|string|in:client_credentials,password',
                'client_id' => 'required|string',
                'client_secret' => 'required|string',
            ]);

            // Validación condicional según el grant type
            if ($grantType === 'password') {
                $request->validate([
                    'username' => 'required|string',
                    'password' => 'required|string',
                ]);
            }

            // Buscar el cliente de Passport usando la conexión api_users
            $client = Client::on('api_users')
                ->where('id', $request->client_id)
                ->where('secret', $request->client_secret)
                ->where('revoked', false)
                ->first();

            if (!$client) {
                return response()->json([
                    'error' => 'invalid_client',
                    'error_description' => 'Client authentication failed',
                ], 401);
            }

            // Procesar según el grant type
            if ($grantType === 'client_credentials') {
                return $this->handleClientCredentials($client);
            } else {
                return $this->handlePasswordGrant($request, $client);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'invalid_request',
                'error_description' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'server_error',
                'error_description' => config('app.debug') ? $e->getMessage() : 'An error occurred while processing the request.',
            ], 500);
        }
    }

    /**
     * Maneja la autenticación con client_credentials grant
     */
    private function handleClientCredentials(Client $client): JsonResponse
    {
        // Crear un token para el cliente (sin usuario asociado)
        // Usamos un usuario "sistema" o creamos el token directamente
        $tokenResult = $this->createClientToken($client);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $tokenResult['access_token'],
            'expires_in' => $tokenResult['expires_in'],
        ], 200);
    }

    /**
     * Maneja la autenticación con password grant
     */
    private function handlePasswordGrant(Request $request, Client $client): JsonResponse
    {
        // Verificar que el cliente permita password grant
        if (!$client->password_client) {
            return response()->json([
                'error' => 'invalid_grant',
                'error_description' => 'The client does not support password grant type.',
            ], 400);
        }

        // Buscar el usuario por email o username
        $user = User::where('email', $request->username)
            ->orWhere('name', $request->username)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'error' => 'invalid_credentials',
                'error_description' => 'The user credentials were incorrect.',
            ], 401);
        }

        // Crear el token usando el método createToken de Passport
        $tokenResult = $user->createToken('Personal Access Token');
        
        // Obtener el token y su información
        $token = $tokenResult->accessToken;
        $tokenModel = $tokenResult->token;

        // Establecer expiración de 3 meses para el token
        $tokenModel->expires_at = now()->addMonths(3);
        $tokenModel->save();
        
        // Revocar tokens anteriores del mismo cliente (mantener solo el más reciente)
        $this->revocarTokensAnteriores($client->id, $tokenModel->id);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'expires_in' => $tokenModel->expires_at->diffInSeconds(now()),
        ], 200);
    }

    /**
     * Crea un token para autenticación client_credentials
     * Usa el repositorio de Passport para crear el token correctamente
     */
    private function createClientToken(Client $client): array
    {
        // Buscar o crear un usuario del sistema para asociar el token
        // En client_credentials, el token no está asociado a un usuario específico
        // pero Passport requiere un user_id, así que usamos un usuario sistema
        
        $systemUser = User::on('api_users')->where('email', 'system@api.local')->first();
        
        if (!$systemUser) {
            // Crear usuario del sistema si no existe
            $systemUser = User::on('api_users')->create([
                'name' => 'System User',
                'email' => 'system@api.local',
                'password' => Hash::make(Str::random(32)),
            ]);
        }

        // Convertir el Client de Passport a Bridge Client
        // Acceder directamente a los atributos para evitar el accessor
        $attributes = $client->getAttributes();
        
        // redirect_uris debe ser un array
        $redirectUris = [];
        $redirectUrisRaw = $attributes['redirect_uris'] ?? null;
        if (!empty($redirectUrisRaw)) {
            if (is_string($redirectUrisRaw)) {
                // Intentar decodificar JSON (puede estar doblemente codificado)
                $decoded = json_decode($redirectUrisRaw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $redirectUris = $decoded;
                } else {
                    // Si falla, intentar decodificar de nuevo (doble codificación)
                    $decoded2 = json_decode($decoded ?? $redirectUrisRaw, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded2)) {
                        $redirectUris = $decoded2;
                    } else {
                        // Si todo falla, usar el string como único elemento
                        $redirectUris = [trim($redirectUrisRaw, '"')];
                    }
                }
            } elseif (is_array($redirectUrisRaw)) {
                $redirectUris = $redirectUrisRaw;
            }
        }
        if (empty($redirectUris) && !empty($attributes['redirect'])) {
            $redirectUris = [$attributes['redirect']];
        }
        if (empty($redirectUris)) {
            $redirectUris = ['http://localhost'];
        }
        
        // Obtener grant_types
        $grantTypes = [];
        $grantTypesRaw = $attributes['grant_types'] ?? null;
        if (!empty($grantTypesRaw)) {
            if (is_string($grantTypesRaw)) {
                $decoded = json_decode($grantTypesRaw, true);
                $grantTypes = is_array($decoded) ? $decoded : [$grantTypesRaw];
            } elseif (is_array($grantTypesRaw)) {
                $grantTypes = $grantTypesRaw;
            }
        }
        if (empty($grantTypes)) {
            $grantTypes = ['client_credentials'];
        }
        
        $bridgeClient = new BridgeClient(
            (string) $attributes['id'],
            $attributes['name'] ?? '',
            $redirectUris,
            !empty($attributes['secret']), // isConfidential
            $attributes['provider'] ?? null,
            $grantTypes
        );
        
        // Usar el repositorio de Passport para crear el token
        $tokenRepository = app(AccessTokenRepository::class);
        $expiresAt = now()->addMonths(3);
        
        // Crear la entidad de token
        $accessToken = $tokenRepository->getNewToken(
            $bridgeClient,
            [], // scopes vacíos
            (string) $systemUser->id
        );
        
        // Establecer expiración (convertir Carbon a DateTimeImmutable)
        $accessToken->setExpiryDateTime(\DateTimeImmutable::createFromMutable($expiresAt->toDateTime()));
        
        // Generar el identificador del token
        $tokenId = Str::random(80);
        $accessToken->setIdentifier($tokenId);
        
        // Establecer la clave privada para firmar el JWT
        $privateKey = new CryptKey(
            'file://' . storage_path('oauth-private.key'),
            null,
            false
        );
        $accessToken->setPrivateKey($privateKey);
        
        // Persistir el token en la base de datos
        $tokenRepository->persistNewAccessToken($accessToken);
        
        // IMPORTANTE: Verificar inmediatamente que el token se haya guardado correctamente
        // Usar una consulta directa sin esperas para verificar rápidamente
        $tokenGuardado = DB::connection(config('passport.connection', 'api_users'))
            ->table('oauth_access_tokens')
            ->where('id', $tokenId)
            ->where('revoked', false)
            ->exists();
        
        if (!$tokenGuardado) {
            Log::error('El token no se guardó correctamente en la base de datos', [
                'token_id' => substr($tokenId, 0, 20) . '...',
                'client_id' => $client->id,
            ]);
            // Intentar guardar de nuevo inmediatamente
            $tokenRepository->persistNewAccessToken($accessToken);
            
            // Verificar de nuevo
            $tokenGuardado = DB::connection(config('passport.connection', 'api_users'))
                ->table('oauth_access_tokens')
                ->where('id', $tokenId)
                ->where('revoked', false)
                ->exists();
            
            if (!$tokenGuardado) {
                Log::error('El token NO se pudo guardar después de dos intentos', [
                    'token_id' => substr($tokenId, 0, 20) . '...',
                    'client_id' => $client->id,
                ]);
                throw new \Exception('No se pudo guardar el token en la base de datos');
            }
        }
 
        if (config('app.debug')) {
            Log::debug('Token guardado correctamente', [
                'token_id' => substr($tokenId, 0, 20) . '...',
                'client_id' => $client->id,
            ]);
        }
        
        // IMPORTANTE: Deshabilitar completamente la revocación automática de tokens
        // Esto previene que tokens recién creados se revoquen inmediatamente
        // Los tokens solo expirarán por tiempo, no por cantidad
        // Si necesitas revocar tokens, hazlo manualmente o mediante un job programado
        // NO revocar tokens aquí para evitar problemas de concurrencia
        
        // Generar el JWT usando el método público toString() del AccessToken
        $accessTokenString = $accessToken->toString();

        // Calcular expires_in en segundos desde ahora hasta la expiración
        // $expiresAt es Carbon, convertir a timestamp y calcular diferencia
        $expiresIn = max(0, $expiresAt->timestamp - now()->timestamp);
        
        return [
            'access_token' => $accessTokenString,
            'expires_in' => $expiresIn,
        ];
    }
    
    /**
     * Gestiona los tokens activos del cliente, manteniendo un máximo de 100 tokens activos
     * Si hay más de 100 tokens activos, revoca los más antiguos
     * OPTIMIZADO: Usa consultas eficientes con índices para mantener hasta 100 tokens activos
     * 
     * @param string|int $clientId
     * @param string $currentTokenId
     * @return void
     */
    private function revocarTokensAnteriores($clientId, string $currentTokenId): void
    {
        // DESHABILITADO: No revocar tokens automáticamente
        // Esto previene que tokens recién creados se revoquen inmediatamente
        // Los tokens solo expirarán por tiempo, no por cantidad
        return;
        
        // Código comentado - no se ejecuta
        /*
        try {
            $connection = config('passport.connection', 'api_users');
            $schema = config("database.connections.{$connection}.search_path", 'public');
            
            // Establecer el search_path para PostgreSQL
            DB::connection($connection)->statement("SET search_path TO {$schema}, public");
            
            $maxTokensActivos = (int) env('OAUTH_MAX_ACTIVE_TOKENS', 1000);
            
            // Si el límite es 0 o menor, no aplicar lógica de recorte automático
            if ($maxTokensActivos <= 0) {
                return;
            }
            $now = now();
            
            // Primero, contar cuántos tokens activos hay (incluyendo el nuevo token)
            $totalTokensActivos = DB::connection($connection)
                ->table('oauth_access_tokens')
                ->where('client_id', $clientId)
                ->where('revoked', false)
                ->where(function($query) use ($now) {
                    $query->whereNull('expires_at')
                          ->orWhere('expires_at', '>', $now);
                })
                ->count();
            
            // Solo proceder si hay más de 100 tokens activos
            if ($totalTokensActivos > $maxTokensActivos) {
                // Calcular cuántos tokens debemos revocar
                $tokensARevocar = $totalTokensActivos - $maxTokensActivos;
                
                // Obtener los IDs de los tokens más antiguos a revocar (excluyendo el nuevo token)
                // IMPORTANTE: Asegurar que el token actual NO se revoque usando una comparación estricta
                // Ordenamos por created_at ASC para obtener los más antiguos primero
                $tokensIdsARevocar = DB::connection($connection)
                    ->table('oauth_access_tokens')
                    ->where('client_id', $clientId)
                    ->where('id', '!=', $currentTokenId) // Excluir explícitamente el token actual
                    ->where('revoked', false)
                    ->where(function($query) use ($now) {
                        $query->whereNull('expires_at')
                              ->orWhere('expires_at', '>', $now);
                    })
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->limit($tokensARevocar)
                    ->pluck('id')
                    ->toArray();
                
                // Verificación adicional: asegurar que el token actual NO esté en la lista
                $tokensIdsARevocar = array_filter($tokensIdsARevocar, function($id) use ($currentTokenId) {
                    return $id !== $currentTokenId;
                });
                
                // Log para debugging
                Log::debug('Tokens a revocar', [
                    'client_id' => $clientId,
                    'current_token_id' => substr($currentTokenId, 0, 20) . '...',
                    'tokens_a_revocar' => count($tokensIdsARevocar),
                    'tokens_ids' => array_map(function($id) { return substr($id, 0, 20) . '...'; }, $tokensIdsARevocar),
                ]);
                
                if (!empty($tokensIdsARevocar)) {
                    // Revocar los tokens más antiguos en una sola operación
                    $tokensRevocados = DB::connection($connection)
                        ->table('oauth_access_tokens')
                        ->whereIn('id', $tokensIdsARevocar)
                        ->update([
                            'revoked' => true,
                            'updated_at' => $now
                        ]);
                    
                    // También revocar los refresh tokens asociados (solo si hay tokens revocados)
                    if ($tokensRevocados > 0) {
                        // Usar update con whereIn para evitar múltiples consultas
                        DB::connection($connection)
                            ->table('oauth_refresh_tokens')
                            ->whereIn('access_token_id', $tokensIdsARevocar)
                            ->where('revoked', false)
                            ->update([
                                'revoked' => true,
                                'updated_at' => $now
                            ]);
                    }
                    
                    // Solo loguear si se revocaron tokens (reducir logs en producción)
                    if ($tokensRevocados > 0 && config('app.debug')) {
                        Log::debug("Tokens antiguos revocados para mantener límite de {$maxTokensActivos} tokens activos", [
                            'client_id' => $clientId,
                            'tokens_revocados' => $tokensRevocados,
                            'total_tokens_antes' => $totalTokensActivos,
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            // No fallar la creación del token si hay error al revocar anteriores
            Log::warning('Error al gestionar tokens anteriores: ' . $e->getMessage(), [
                'client_id' => $clientId,
                'token_id' => substr($currentTokenId, 0, 20) . '...',
            ]);
        }
        */
    }
}
