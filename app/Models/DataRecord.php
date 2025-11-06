<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataRecord extends Model
{
    /**
     * La conexión de base de datos utilizada por el modelo.
     *
     * @var string
     */
    protected $connection = 'data_storage';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'data',
        'raw_data',
        'ip_address',
        'user_agent',
    ];

    /**
     * Los atributos que deben ser convertidos a tipos nativos.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data' => 'array',
        'raw_data' => 'array',
    ];
}
