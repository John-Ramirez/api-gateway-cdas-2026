<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ciudad extends Model
{
    /**
     * La conexión de base de datos utilizada por el modelo.
     * Nota: La tabla param_ciudad_municipio está en sda_conf (config_storage)
     *
     * @var string
     */
    protected $connection = 'config_storage';

    /**
     * El nombre de la tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'param_ciudad_municipio';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_runt',
        'nombre',
        'codigo_dane',
        'departamento',
    ];
}
