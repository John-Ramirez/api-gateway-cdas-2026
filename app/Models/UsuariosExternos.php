<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuariosExternos extends Model
{
    protected $connection = 'fuentes_moviles';
    protected $table = 'usuarios_externos';
    
    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre',
        'nombre_comercial',
        'id_programa',
        'id_estado',
        'id_usuario',
        'sede_principal',
    ];

    /**
     * Scope para filtrar usuarios activos
     */
    public function scopeActivo($query)
    {
        return $query->where('id_estado', 1);
    }
}
