<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListaCda extends Model
{
    protected $connection = 'data_storage';
    protected $table = 'cda_lista';
    
    protected $fillable = [
        'nombre',
        'nit',
        'direccion',
        'telefono',
        'departamento',
        'municipio',
        'codigo',
    ];
}
