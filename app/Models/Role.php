<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    /**
     * La conexión de base de datos utilizada por el modelo.
     *
     * @var string
     */
    protected $connection = 'data_storage';

    /**
     * El nombre de la tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'roles';

    /**
     * Los atributos que son asignables en masa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'guard_name',
    ];

    /**
     * Relación muchos a muchos con usuarios a través de model_has_roles
     */
    public function users()
    {
        return $this->belongsToMany(UserDataStorage::class, 'model_has_roles', 'role_id', 'model_id')
            ->where('model_type', UserDataStorage::class);
    }
}


