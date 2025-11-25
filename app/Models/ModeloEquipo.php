<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModeloEquipo extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_modelos_equipos';
    
    protected $fillable = [
        'nombre',
        'id_marca',
        'id_estado',
        'id_usuario',
    ];
}


