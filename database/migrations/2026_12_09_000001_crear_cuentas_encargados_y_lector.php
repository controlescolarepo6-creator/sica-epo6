<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /** Contraseña inicial de las cuentas nuevas (la misma de todo el sistema). */
    private const CLAVE_INICIAL = 'prepa06';

    /**
     * Deja listas las cuentas de los dos Encargados de Control Escolar (Matutino y Vespertino) y la del Lector Fijo,
     * ENTRANDO TODAS CON LA CONTRASEÑA INICIAL (prepa06).
     *
     * Por qué hace falta: antes esas cuentas solo se creaban con el comando  php artisan sica:crear-usuarios,
     * que algunos arranques (por ejemplo iniciar-codespaces.sh) no ejecutan; entonces la cuenta no existía y no dejaba entrar
     * ni cambiar su contraseña. Una migración corre en TODOS los arranques, así que ya no depende de ese comando.
     *
     * - Si la cuenta no existe, se crea.
     * - Si existe (Encargados), se vuelve a dejar con prepa06, con su rol y turno correctos, y se le quita cualquier bloqueo.
     *   El Secretario Escolar puede cambiarla después desde "Contraseñas".
     * - La cuenta del Secretario Escolar, el Director, el Subdirector y los orientadores no se tocan.
     */
    public function up(): void
    {
        $cuentas = [
            ['rol' => 'control', 'name' => 'Encargado de Control Escolar (Matutino)',   'email' => 'encargado.matutino@epo6.edu.mx',   'turno' => 'Matutino',   'reiniciar' => true],
            ['rol' => 'control', 'name' => 'Encargado de Control Escolar (Vespertino)', 'email' => 'encargado.vespertino@epo6.edu.mx', 'turno' => 'Vespertino', 'reiniciar' => true],
            ['rol' => 'lector',  'name' => 'Lector Fijo',                               'email' => 'lector.fijo@epo6.edu.mx',          'turno' => null,         'reiniciar' => false],
        ];

        foreach ($cuentas as $c) {
            $existe = DB::table('users')->where('email', $c['email'])->first();

            if (!$existe) {
                DB::table('users')->insert([
                    'name' => $c['name'], 'email' => $c['email'], 'rol' => $c['rol'], 'turno' => $c['turno'],
                    'password' => Hash::make(self::CLAVE_INICIAL),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                continue;
            }

            $cambios = ['rol' => $c['rol'], 'turno' => $c['turno'], 'name' => $c['name'], 'updated_at' => now()];
            if ($c['reiniciar']) {
                $cambios += ['password' => Hash::make(self::CLAVE_INICIAL), 'olvido_at' => null];
            }
            DB::table('users')->where('id', $existe->id)->update($cambios);
        }
    }

    public function down(): void
    {
        // Sin reversa: no se borran cuentas.
    }
};
