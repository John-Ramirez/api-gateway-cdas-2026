<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiccionarioLista extends Model
{
    protected $connection = 'config_storage';
    protected $table = 'param_diccionario_lista';
    
    protected $fillable = [
        'descripcion',
    ];
    
    protected $primaryKey = 'id_diccionario_lista';
}


