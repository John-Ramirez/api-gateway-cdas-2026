<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sede extends Model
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
    protected $table = 'sedes';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_tercero',
        'nombre',
        'nombre_repr',
        'ident_repr',
        'id_ubicacion',
        'tipo_cda',
        'observaciones',
        'id_estado',
        'id_usuario',
        'telefono',
        'email',
        'chip_catastral',
    ];

    /**
     * Scope para filtrar sedes activas
     */
    public function scopeActivo($query)
    {
        return $query->where('id_estado', 1);
    }
}
