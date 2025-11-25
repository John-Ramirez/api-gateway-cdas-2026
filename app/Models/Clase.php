<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Clase extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_clases';
    
    protected $fillable = [
        'nombre',
        'codigo_clase',
        'id_estado',
        'id_usuario',
    ];
}
