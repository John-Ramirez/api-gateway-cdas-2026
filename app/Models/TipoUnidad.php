<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoUnidad extends Model
{
    protected $connection = 'config_storage';
    protected $table = 'param_unidad_tipo';
    
    protected $fillable = [
        'descripcion',
    ];
}


