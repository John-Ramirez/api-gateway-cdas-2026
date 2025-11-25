<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diccionario extends Model
{
    protected $connection = 'config_storage';
    protected $table = 'param_diccionario';
    
    protected $fillable = [
        'id_diccionario',
        'es',
        'en',
        'id_diccionario_lista',
    ];
    
    protected $primaryKey = 'id_diccionario';
    public $incrementing = false;
}
