<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ubicacion extends Model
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
    protected $table = 'ubicaciones';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        // Campos comunes de ubicaciones
        // Se deja flexible para diferentes estructuras
    ];

    /**
     * Indica si el modelo debe tener timestamps.
     *
     * @var bool
     */
    public $timestamps = true;
}




