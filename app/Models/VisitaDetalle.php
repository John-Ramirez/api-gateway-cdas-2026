<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitaDetalle extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'visita_detalle';
    
    protected $fillable = [
        // Todos los campos de la tabla
    ];
}


