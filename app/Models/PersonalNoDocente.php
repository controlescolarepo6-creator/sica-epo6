<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonalNoDocente extends Model
{
    protected $table = 'personal_no_docente';

    protected $fillable = ['nombre', 'curp', 'turno'];

    public function asistencias()
    {
        return $this->hasMany(AsistenciaPersonal::class, 'personal_id');
    }
}
