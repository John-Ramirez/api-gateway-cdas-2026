<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LimiteLegalVariable extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_limites_legales_variables';
    
    protected $fillable = [
        // Todos los campos de la tabla
    ];
}


