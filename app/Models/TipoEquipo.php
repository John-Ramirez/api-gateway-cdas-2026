<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoEquipo extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'conf_tipo_equipo';
    
    protected $fillable = [
        'nombre',
        'b_serial',
        'b_serial_electronico',
        'b_serial_banco',
        'b_etiqueta',
        'b_pef',
        'b_ltoe',
        'b_observaciones',
        'b_marca',
        'b_modelo',
        'b_editable',
        'b_tipo_ciclo',
        'id_estado',
        'id_usuario',
    ];
}


