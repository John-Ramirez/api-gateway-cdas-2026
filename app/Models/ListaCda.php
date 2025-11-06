<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListaCda extends Model
{
    protected $connection = 'fuentes_moviles';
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
