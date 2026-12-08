<?php

namespace App\Console\Commands;

use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\Grupo;
use App\Support\Pulso;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VaciarLista extends Command
{
    protected $signature = 'sica:vaciar-lista
        {--grupos : Borra también los grupos (horarios, tolerancias, orientador asignado y plantillas propias de cada grupo)}
        {--si : No preguntar confirmación}';

    protected $description = 'Borra TODOS los alumnos y sus asistencias. No toca las cuentas, las contraseñas ni la lista de orientadores.';

    public function handle(): int
    {
        $alumnos = Alumno::count();
        $asistencias = Asistencia::count();
        $grupos = Grupo::count();

        $this->line("Alumnos: {$alumnos} | Asistencias: {$asistencias} | Grupos: {$grupos}");

        if ($alumnos === 0 && $asistencias === 0 && (!$this->option('grupos') || $grupos === 0)) {
            $this->info('La lista ya está vacía. No se cambió nada.');

            return self::SUCCESS;
        }

        $aviso = "Se borrarán {$alumnos} alumno(s) y {$asistencias} registro(s) de asistencia de forma permanente"
            . ($this->option('grupos') ? ", y también {$grupos} grupo(s) con sus horarios" : '')
            . '. Esta acción no se puede deshacer. ¿Continuar?';

        if (!$this->option('si') && !$this->confirm($aviso, false)) {
            $this->warn('Cancelado. No se cambió nada.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            Asistencia::query()->delete();
            Alumno::query()->delete();

            if ($this->option('grupos')) {
                Grupo::query()->delete();
            }
        });

        // Avisa a las computadoras y celulares abiertos para que vacíen su lista al instante
        Pulso::tocar('e');

        $this->info('Listo: la lista quedó vacía.');

        return self::SUCCESS;
    }
}
