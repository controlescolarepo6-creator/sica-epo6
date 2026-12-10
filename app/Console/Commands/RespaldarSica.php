<?php

namespace App\Console\Commands;

use App\Support\Respaldo;
use Illuminate\Console\Command;

class RespaldarSica extends Command
{
    protected $signature = 'sica:respaldo {--forzar : Hacerlo aunque ya haya un respaldo de las últimas 20 horas}';

    protected $description = 'Crea el respaldo de toda la base de datos y lo sube a Google Drive (si está configurado).';

    public function handle(): int
    {
        $e = Respaldo::nocturno((bool) $this->option('forzar'));

        if (!empty($e['omitido'])) {
            $this->info('Ya hay un respaldo reciente (' . ($e['fecha'] ?? '') . '). Usa --forzar para hacer otro.');

            return self::SUCCESS;
        }

        if (empty($e['ok'])) {
            $this->error('El respaldo falló: ' . ($e['error'] ?? 'motivo desconocido'));

            return self::FAILURE;
        }

        $this->info('Respaldo listo: ' . ($e['nombre'] ?? '') . ' (' . round(($e['bytes'] ?? 0) / 1024) . ' KB)');
        $this->line($e['drive'] ? 'Subido a Google Drive: ' . ($e['enlace'] ?? '') : ($e['aviso'] ?? ''));

        return self::SUCCESS;
    }
}
