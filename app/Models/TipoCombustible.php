<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoCombustible extends Model
{
    protected $connection = 'fuentes_moviles';
    protected $table = 'conf_tipos_combustible';
    
    protected $fillable = [
        'nombre',
        'codigo_tipo_combustible',
        'id_estado',
        'id_usuario',
    ];
}
