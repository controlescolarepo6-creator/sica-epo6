<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Roles válidos del sistema SICA.
     */
    public const ROLES = ['control', 'director', 'subdirector', 'orientador', 'lector'];

    protected $fillable = [
        'name',
        'email',
        'rol',
        'turno',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Turno al que está limitada la cuenta ('Matutino' o 'Vespertino'), o null si ve los dos turnos.
     * Solo aplica a Control Escolar: el Secretario Escolar (turno vacío) lo ve todo; cada Encargado, solo su turno.
     */
    public function turnoLimitado(): ?string
    {
        return ($this->rol === 'control' && in_array($this->turno, ['Matutino', 'Vespertino'], true)) ? $this->turno : null;
    }

    /** Secretario Escolar: cuenta de Control Escolar sin límite de turno. */
    public function esSecretario(): bool
    {
        return $this->rol === 'control' && $this->turnoLimitado() === null;
    }
}
