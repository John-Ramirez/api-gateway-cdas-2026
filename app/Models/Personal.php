<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Personal extends Model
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
    protected $table = 'conf_personal';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_usuario_personal',
        'password_hc',
        'id_estado',
    ];

    /**
     * Relación con el modelo UserDataStorage
     */
    public function user()
    {
        return $this->belongsTo(UserDataStorage::class, 'id_usuario_personal', 'id');
    }
}


