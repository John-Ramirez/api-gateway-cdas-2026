<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoServicio extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_tipos_servicio';
    
    protected $fillable = [
        'nombre',
        'codigo_tipo_servicio',
        'id_estado',
        'id_usuario',
    ];
}
