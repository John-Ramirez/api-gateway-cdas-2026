<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Linea extends Model
{
    protected $connection = 'fuentes_moviles';
    protected $table = 'conf_lineas';
    
    protected $fillable = [
        'nombre',
        'codigo_linea',
        'codigo_web_service',
        'id_marca',
        'id_estado',
        'id_usuario',
    ];
}
