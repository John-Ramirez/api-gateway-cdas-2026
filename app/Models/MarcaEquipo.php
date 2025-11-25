<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarcaEquipo extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_marcas_equipos';
    
    protected $fillable = [
        'nombre',
        'id_estado',
        'id_usuario',
    ];
}


