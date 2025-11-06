<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transmision extends Model
{
    protected $connection = 'fuentes_moviles';
    protected $table = 'transmisiones_vehiculos';
    
    protected $fillable = [
        'id_usuario_externo',
        'errores',
        'b_correcto',
        'ruta_json',
    ];
    
    protected $casts = [
        'b_correcto' => 'boolean',
    ];
}
