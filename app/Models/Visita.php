<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visita extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'visita';
    
    protected $fillable = [
        // Todos los campos de la tabla
    ];
}


