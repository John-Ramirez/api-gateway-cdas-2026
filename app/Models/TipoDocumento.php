<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoDocumento extends Model
{
    protected $connection = 'api_users';
    protected $table = 'sda_conf.tipo_documento';
    
    protected $fillable = [
        'codigo',
        'nombre',
    ];
}
