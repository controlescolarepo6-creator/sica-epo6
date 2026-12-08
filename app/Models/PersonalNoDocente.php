<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonalNoDocente extends Model
{
    protected $table = 'personal_no_docente';

    protected $fillable = ['nombre', 'turno'];
}
