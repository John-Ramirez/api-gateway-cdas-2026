<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoDocumento extends Model
{
    protected $connection = 'config_storage';
    protected $table = 'tipo_documento';
    
    protected $fillable = [
        'codigo',
        'nombre',
    ];
}
