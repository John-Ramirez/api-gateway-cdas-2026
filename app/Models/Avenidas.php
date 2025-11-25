<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avenidas extends Model
{
    protected $connection = 'config_storage';
    protected $table = 'param_avenidas';
    
    protected $fillable = [
        'nombre',
    ];
}


