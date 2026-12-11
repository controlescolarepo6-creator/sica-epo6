<?php

namespace App\Console\Commands;

use App\Support\Respaldo;
use Illuminate\Console\Command;

class RespaldarSica extends Command
{
    protected $signature = 'sica:respaldo';

    protected $description = 'Crea un respaldo completo de la base de datos en storage/app/respaldos (archivo .json.gz).';

    public function handle(): int
    {
        try {
            $r = Respaldo::crear();
            Respaldo::limpiarLocales();
        } catch (\Throwable $e) {
            $this->error('El respaldo falló: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Respaldo listo: ' . $r['ruta'] . ' (' . round($r['bytes'] / 1024) . ' KB)');

        return self::SUCCESS;
    }
}
