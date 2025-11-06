<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModoTransporte extends Model
{
    protected $connection = 'fuentes_moviles';
    protected $table = 'conf_modos_transporte';
    
    protected $fillable = [
        'nombre',
        'codigo_modo_transporte',
        'id_estado',
        'id_usuario',
    ];
}
