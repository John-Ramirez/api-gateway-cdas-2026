<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configurar la duración de los tokens de Passport a 3 meses
        Passport::tokensExpireIn(Carbon::now()->addMonths(3));
        
        // Extender el modelo Client de Passport para manejar la estructura de la tabla existente
        \Laravel\Passport\Client::retrieved(function ($client) {
            // Si la tabla no tiene la columna provider, establecerla como null
            if (!isset($client->attributes['provider'])) {
                $client->setAttribute('provider', null);
            }
            // Si redirect_uris es null o vacío, establecer un valor por defecto
            if (empty($client->attributes['redirect_uris'])) {
                if (isset($client->attributes['redirect']) && !empty($client->attributes['redirect'])) {
                    $client->setAttribute('redirect_uris', $client->attributes['redirect']);
                } else {
                    $client->setAttribute('redirect_uris', 'http://localhost');
                }
            }
            // Si no tiene grant_types, establecerlo basado en los flags
            if (empty($client->attributes['grant_types'])) {
                $grantTypes = [];
                if ($client->attributes['password_client'] ?? false) {
                    $grantTypes[] = 'password';
                }
                if ($client->attributes['personal_access_client'] ?? false) {
                    $grantTypes[] = 'personal_access';
                }
                // Para client_credentials, no hay flag específico, así que lo agregamos si no es password ni personal
                if (empty($grantTypes)) {
                    $grantTypes[] = 'client_credentials';
                }
                $client->setAttribute('grant_types', $grantTypes);
            }
        });
        
        // La conexión de Passport se configura a través de la variable de entorno
        // PASSPORT_CONNECTION=api_users en el archivo .env
    }
}
