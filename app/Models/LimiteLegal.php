<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LimiteLegal extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_limites_legales';
    
    protected $fillable = [
        'nombre',
        'articulo',
        'descripcion',
        'tipo_ciclo',
        'tipo_motor',
        'id_estado',
        'id_usuario',
    ];
}


