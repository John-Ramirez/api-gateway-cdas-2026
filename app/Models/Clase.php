<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Clase extends Model
{
    protected $connection = 'fuentes_moviles';
    protected $table = 'conf_clases';
    
    protected $fillable = [
        'nombre',
        'codigo_clase',
        'id_estado',
        'id_usuario',
    ];
}
