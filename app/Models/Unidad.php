<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unidad extends Model
{
    protected $connection = 'config_storage';
    protected $table = 'param_unidad';
    
    protected $fillable = [
        'nombre',
        'id_unidad_tipo',
    ];
}


