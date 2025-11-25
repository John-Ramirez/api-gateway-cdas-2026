<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoCombustible extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_tipos_combustible';
    
    protected $fillable = [
        'nombre',
        'codigo_tipo_combustible',
        'id_estado',
        'id_usuario',
    ];
}
