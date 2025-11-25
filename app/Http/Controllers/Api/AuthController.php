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
        
        // Revocar tokens anteriores del mismo cliente (mantener solo el más reciente)
        $this->revocarTokensAnteriores($client->id, $tokenId);
        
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
     * OPTIMIZADO: Usa una sola consulta para contar y obtener IDs, y ejecuta la revocación de forma asíncrona
     * 
     * @param string|int $clientId
     * @param string $currentTokenId
     * @return void
     */
    private function revocarTokensAnteriores($clientId, string $currentTokenId): void
    {
        try {
            $connection = config('passport.connection', 'api_users');
            $schema = config("database.connections.{$connection}.search_path", 'public');
            
            // Establecer el search_path para PostgreSQL
            DB::connection($connection)->statement("SET search_path TO {$schema}, public");
            
            $maxTokensActivos = 100;
            $now = now();
            
            // OPTIMIZACIÓN: Usar una sola consulta con subconsulta para obtener tokens a revocar
            // Solo ejecutar si hay más de 99 tokens activos
            $tokensARevocar = DB::connection($connection)
                ->table('oauth_access_tokens')
                ->where('client_id', $clientId)
                ->where('id', '!=', $currentTokenId)
                ->where('revoked', false)
                ->where(function($query) use ($now) {
                    $query->whereNull('expires_at')
                          ->orWhere('expires_at', '>', $now);
                })
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->offset($maxTokensActivos - 1) // Mantener los primeros 99, revocar el resto
                ->limit(100) // Limitar a 100 tokens por operación para evitar bloqueos largos
                ->pluck('id')
                ->toArray();
            
            if (!empty($tokensARevocar)) {
                // Revocar los tokens más antiguos en una sola operación
                $tokensRevocados = DB::connection($connection)
                    ->table('oauth_access_tokens')
                    ->whereIn('id', $tokensARevocar)
                    ->update([
                        'revoked' => true,
                        'updated_at' => $now
                    ]);
                
                // También revocar los refresh tokens asociados (solo si hay tokens revocados)
                if ($tokensRevocados > 0) {
                    // Usar update con subconsulta para evitar múltiples consultas
                    DB::connection($connection)
                        ->table('oauth_refresh_tokens')
                        ->whereIn('access_token_id', $tokensARevocar)
                        ->where('revoked', false)
                        ->update([
                            'revoked' => true,
                            'updated_at' => $now
                        ]);
                }
                
                // Solo loguear si se revocaron tokens (reducir logs)
                if ($tokensRevocados > 0) {
                    Log::debug("Tokens antiguos revocados para mantener límite de {$maxTokensActivos} tokens activos", [
                        'client_id' => $clientId,
                        'tokens_revocados' => $tokensRevocados,
                    ]);
                }
            }
            // Eliminar el log debug para reducir overhead
        } catch (\Exception $e) {
            // No fallar la creación del token si hay error al revocar anteriores
            Log::warning('Error al gestionar tokens anteriores: ' . $e->getMessage(), [
                'client_id' => $clientId,
                'token_id' => substr($currentTokenId, 0, 20) . '...',
            ]);
        }
    }
}
