<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grupo extends Model
{
    use HasFactory;

    protected $table = 'grupos';

    protected $fillable = [
        'nombre',
        'turno',
        'grado',
        'orientador_id',
        'hora_entrada',
        'hora_salida',
        'tolerancia_entrada',
        'tolerancia_salida',
        'plantilla_frente',
        'plantilla_reverso',
    ];

    /**
     * Hora límite de entrada más la tolerancia ("HH:MM"): después de esa hora la entrada cuenta como Retardo.
     * Si el grupo no tiene horario propio (o está incompleto) se usa el horario normal de su turno
     * (Matutino 07:10 / Vespertino 13:10), igual que el JavaScript de index.blade.php.
     */
    public function limiteEntrada(): ?string
    {
        [$entrada] = \App\Support\MovimientoAutomatico::horario($this->hora_entrada, $this->hora_salida, $this->turno);
        $m = min($entrada + (int) ($this->tolerancia_entrada ?? 0), 1439);

        return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }

    /**
     * Minutos de retardo de un escaneo, ya descontada la tolerancia del grupo (0 = a tiempo, dentro de la tolerancia).
     *  - Entrada: minutos después de (hora de entrada + tolerancia de entrada).
     *  - Salida:  minutos después de (hora de cierre + tolerancia de salida).
     * Si el grupo no tiene horario propio se usa el horario normal de su turno (igual que el JavaScript de index.blade.php).
     */
    public function minutosRetardo(string $modo, int $minutoDelDia): int
    {
        [$entrada, $salida] = \App\Support\MovimientoAutomatico::horario($this->hora_entrada, $this->hora_salida, $this->turno);

        $limite = $modo === 'Salida'
            ? $salida + (int) ($this->tolerancia_salida ?? 30)
            : $entrada + (int) ($this->tolerancia_entrada ?? 0);

        return max(0, $minutoDelDia - $limite);
    }

    // Relación: Un grupo tiene muchos alumnos
    public function alumnos()
    {
        return $this->hasMany(Alumno::class);
    }

    // Relación: Un grupo tiene un orientador(a) asignado
    public function orientador()
    {
        return $this->belongsTo(Orientador::class);
    }
}