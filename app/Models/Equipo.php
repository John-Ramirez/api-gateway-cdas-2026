<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_equipos';
    
    protected $fillable = [
        // Todos los campos de la tabla
    ];
}


