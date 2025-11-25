<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Marca extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_marcas';
    
    protected $fillable = [
        'nombre',
        'codigo_marca',
        'id_estado',
        'id_usuario',
    ];
}
