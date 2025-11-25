<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitaLotesVin extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'visita_lotes_vin';
    
    protected $fillable = [
        'vin',
        'numero_lote',
        'b_medicion',
        'id_lote',
        'id_estado',
        'id_usuario',
    ];
}


