<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramacionPersonal extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'visita_personal';
    
    protected $fillable = [
        'id_visita',
        'id_visita_detalle',
        'usuario_asignado',
        'id_estado',
        'id_usuario',
    ];
}


