<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /** Contraseña inicial de todas las cuentas. Siempre se guarda protegida (cifrada), nunca tal como se escribe. */
    public const CLAVE_INICIAL = 'prepa06';

    /** Cuentas del sistema (también las usa el comando sica:crear-usuarios en cada despliegue). */
    public const CUENTAS = [
        // Secretario Escolar: la cuenta de siempre; entra a los dos turnos y administra todo (contraseñas, orientadores, permisos).
        ['rol' => 'control',     'name' => 'Secretario Escolar',                 'email' => 'control.escolar@epo6.edu.mx',       'turno' => null],
        // Encargados de Control Escolar: una cuenta por turno, limitada a su turno. Los dos entran con la misma contraseña inicial (prepa06).
        ['rol' => 'control',     'name' => 'Encargado de Control Escolar (Matutino)',   'email' => 'encargado.matutino@epo6.edu.mx',   'turno' => 'Matutino'],
        ['rol' => 'control',     'name' => 'Encargado de Control Escolar (Vespertino)', 'email' => 'encargado.vespertino@epo6.edu.mx', 'turno' => 'Vespertino'],
        // Lector Fijo: cuenta de la computadora de la entrada. Solo abre la cámara en modo automático (entrada y salida). Entra con la contraseña inicial (prepa06) hasta que el Secretario Escolar la cambie.
        ['rol' => 'lector',      'name' => 'Lector Fijo',                  'email' => 'lector.fijo@epo6.edu.mx',           'turno' => null],
        ['rol' => 'director',    'name' => 'Director',                     'email' => 'director@epo6.edu.mx'],
        ['rol' => 'subdirector', 'name' => 'Subdirector',                  'email' => 'subdirector@epo6.edu.mx'],
        ['rol' => 'orientador',  'name' => 'Orientadores',                 'email' => 'orientador1@epo6.edu.mx'],
    ];

    public function run(): void
    {
        $usuarios = self::CUENTAS;

        foreach ($usuarios as $u) {
            // El modelo User protege (cifra) la contraseña automáticamente al guardar
            User::updateOrCreate(['email' => $u['email']], $u + ['password' => self::CLAVE_INICIAL]);

            $this->command->info("{$u['rol']}  |  {$u['email']}  |  contraseña guardada con hash");
        }

        $this->command->warn('Comprueba que quedaron bien con:  php artisan sica:verificar-claves');
    }
}
