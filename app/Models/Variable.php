<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Variable extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_variables';
    
    protected $fillable = [
        'nombre',
        'sigla',
        'id_unidad',
        'id_estado',
        'id_usuario',
        'label_vehiculos',
    ];
}


