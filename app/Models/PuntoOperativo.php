<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PuntoOperativo extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_puntos_operativos';
    
    protected $fillable = [
        // Campos comunes de puntos operativos
    ];
}


