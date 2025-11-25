<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Direccion extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_direcciones';
    
    protected $fillable = [
        // Campos comunes de direcciones
    ];
}


