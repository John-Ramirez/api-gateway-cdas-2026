<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diccionario extends Model
{
    protected $connection = 'api_users';
    protected $table = 'sda_conf.param_diccionario';
    
    protected $fillable = [
        'id_diccionario',
        'es',
        'en',
        'id_diccionario_lista',
    ];
    
    protected $primaryKey = 'id_diccionario';
    public $incrementing = false;
}
