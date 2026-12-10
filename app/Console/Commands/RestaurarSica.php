<?php

namespace App\Console\Commands;

use App\Support\Pulso;
use App\Support\Respaldo;
use Illuminate\Console\Command;

class RestaurarSica extends Command
{
    protected $signature = 'sica:restaurar {archivo : Ruta del archivo .json.gz, o solo su nombre si está en storage/app/respaldos}
        {--si : No preguntar confirmación}';

    protected $description = 'Reemplaza TODOS los datos por los de un respaldo (alumnos, asistencias, grupos, cuentas...). No se puede deshacer.';

    public function handle(): int
    {
        $archivo = (string) $this->argument('archivo');
        $ruta    = is_file($archivo) ? $archivo : Respaldo::carpeta() . DIRECTORY_SEPARATOR . $archivo;

        if (!is_file($ruta)) {
            $this->error('No encuentro el archivo: ' . $archivo);

            return self::FAILURE;
        }

        try {
            $filas = Respaldo::contar($ruta);   // comprueba que el archivo esté completo antes de tocar nada
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Tabla', 'Filas'], collect($filas)->map(fn ($n, $t) => [$t, $n])->values()->all());

        if (!$this->option('si') && !$this->confirm('Se BORRARÁN todos los datos actuales y se pondrán los del respaldo. ¿Continuar?', false)) {
            $this->warn('Cancelado. No se cambió nada.');

            return self::SUCCESS;
        }

        try {
            Respaldo::restaurar($ruta);
        } catch (\Throwable $e) {
            report($e);
            $this->error('No se pudo restaurar (no se cambió nada): ' . $e->getMessage());

            return self::FAILURE;
        }

        Pulso::tocar('e', 'c', 'p');
        $this->info('Listo: los datos se restauraron desde el respaldo.');

        return self::SUCCESS;
    }
}
