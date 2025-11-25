<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitaLotes extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'visita_lotes';
    
    protected $fillable = [
        'personal_visita',
        'numero_lote',
        'id_marca',
        'id_linea',
        'cantidad_vehiculos',
        'cantidad_revisados',
        'porcentaje_revisados',
        'id_visita',
        'id_estado',
        'id_usuario',
    ];
}


