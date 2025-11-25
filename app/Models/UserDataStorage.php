<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo User para el esquema data_storage
 * 
 * NOTA: Este modelo es para la conexión data_storage, diferente del modelo User
 * que se usa para autenticación en api_users
 */
class UserDataStorage extends Model
{
    /**
     * La conexión de base de datos utilizada por el modelo.
     *
     * @var string
     */
    protected $connection = 'data_storage';

    /**
     * El nombre de la tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'last_name',
        'cedula',
        'tipo_usuario',
        'id_estado',
        'email_verified_at',
        'remember_token',
        'usuario_directorio',
        'cambiarContrasenia',
        'fecha_contrasenia',
    ];

    /**
     * Los atributos que deben ser ocultos para serialización.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Relación con conf_personal
     */
    public function personal()
    {
        return $this->hasOne(Personal::class, 'id_usuario_personal', 'id');
    }
}


