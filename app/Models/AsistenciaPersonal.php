<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsistenciaPersonal extends Model
{
    protected $table = 'asistencias_personal';

    protected $fillable = ['personal_id', 'estatus', 'fecha_hora'];

    public function personal()
    {
        return $this->belongsTo(PersonalNoDocente::class, 'personal_id');
    }
}
