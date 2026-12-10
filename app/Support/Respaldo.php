<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Respaldo completo de los datos de la escuela en un solo archivo (.json.gz, una fila por línea).
 * Funciona igual con MySQL (PC de la escuela) y con PostgreSQL (Render), sin programas externos.
 *
 * Incluye cuentas, orientadores, grupos, alumnos, asistencias, permisos, ajustes (plantillas) y personal no docente.
 * No incluye sesiones, caché ni tareas en cola (se regeneran solas).
 */
class Respaldo
{
    /** En este orden se restauran (primero lo que no depende de nada); al borrar se va al revés */
    public const TABLAS = [
        'users', 'orientadores', 'grupos', 'alumnos', 'asistencias',
        'permisos', 'ajustes', 'personal_no_docente', 'asistencias_personal',
    ];

    private const CLAVE_ESTADO = 'respaldo_estado';

    public static function carpeta(): string
    {
        $d = storage_path('app/respaldos');
        if (!is_dir($d)) {
            @mkdir($d, 0775, true);
        }

        return $d;
    }

    /** Crea el archivo de respaldo. Devuelve ['ruta', 'nombre', 'bytes', 'filas' => [tabla => cuántas]] */
    public static function crear(): array
    {
        @set_time_limit(280);
        @ignore_user_abort(true);

        $nombre = 'sica-respaldo-' . now()->format('Ymd-His') . '.json.gz';
        $ruta   = self::carpeta() . DIRECTORY_SEPARATOR . $nombre;
        $tmp    = $ruta . '.tmp';

        $gz = @gzopen($tmp, 'wb6');
        if (!$gz) {
            throw new RuntimeException('No se pudo crear el archivo de respaldo en el servidor (sin permiso de escritura en storage/app/respaldos).');
        }

        $filas = [];
        try {
            gzwrite($gz, json_encode(['sica' => 1, 'fecha' => now()->toIso8601String(), 'tablas' => self::TABLAS]) . "\n");

            foreach (self::TABLAS as $tabla) {
                $n = 0;
                if (!Schema::hasTable($tabla)) {
                    $filas[$tabla] = 0;
                    continue;
                }

                $escribir = function ($fila) use ($gz, $tabla, &$n) {
                    gzwrite($gz, json_encode(['t' => $tabla, 'r' => (array) $fila], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                    $n++;
                };

                if (Schema::hasColumn($tabla, 'id')) {
                    DB::table($tabla)->orderBy('id')->chunkById(1000, function ($lote) use ($escribir) {
                        foreach ($lote as $fila) {
                            $escribir($fila);
                        }
                    });
                } else {
                    $llave = $tabla === 'ajustes' ? 'clave' : Schema::getColumnListing($tabla)[0];
                    foreach (DB::table($tabla)->orderBy($llave)->cursor() as $fila) {
                        $escribir($fila);
                    }
                }

                $filas[$tabla] = $n;
            }

            gzwrite($gz, json_encode(['fin' => true, 'filas' => $filas]) . "\n");
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($tmp);
            throw $e;
        }

        gzclose($gz);
        rename($tmp, $ruta);

        // Se comprueba que el archivo se pueda leer completo y que traiga todas las filas
        try {
            $leidas = self::contar($ruta);
            if ($leidas !== $filas) {
                throw new RuntimeException('El archivo de respaldo quedó incompleto.');
            }
        } catch (\Throwable $e) {
            @unlink($ruta);
            throw $e;
        }

        return ['ruta' => $ruta, 'nombre' => $nombre, 'bytes' => (int) filesize($ruta), 'filas' => $filas];
    }

    /** Lee el archivo línea por línea (sin cargarlo completo en memoria) */
    public static function leer(string $ruta): \Generator
    {
        $gz = @gzopen($ruta, 'rb');
        if (!$gz) {
            throw new RuntimeException('No se pudo abrir el archivo de respaldo.');
        }

        try {
            while (($linea = gzgets($gz)) !== false) {
                $linea = trim($linea);
                if ($linea === '') {
                    continue;
                }
                $x = json_decode($linea, true);
                if (!is_array($x)) {
                    throw new RuntimeException('El archivo de respaldo está dañado (línea no válida).');
                }
                yield $x;
            }
        } finally {
            gzclose($gz);
        }
    }

    /** Cuenta las filas por tabla y exige que el archivo termine bien. Si algo está mal, lanza un error. */
    public static function contar(string $ruta): array
    {
        $cuenta = [];
        $fin    = null;
        $cab    = false;

        foreach (self::leer($ruta) as $x) {
            if (isset($x['sica'])) {
                $cab = true;
            } elseif (isset($x['fin'])) {
                $fin = (array) ($x['filas'] ?? []);
            } elseif (isset($x['t'])) {
                $cuenta[$x['t']] = ($cuenta[$x['t']] ?? 0) + 1;
            }
        }

        if (!$cab || $fin === null) {
            throw new RuntimeException('El archivo no es un respaldo de SICA completo (le falta el inicio o el final).');
        }

        $resultado = [];
        foreach (self::TABLAS as $t) {
            $resultado[$t] = $cuenta[$t] ?? 0;
        }
        foreach ($fin as $t => $n) {
            if (($resultado[$t] ?? 0) !== (int) $n) {
                throw new RuntimeException('El respaldo no coincide con lo que dice su final (tabla ' . $t . ').');
            }
        }

        return $resultado;
    }

    /** Reemplaza TODOS los datos por los del respaldo. Todo o nada: si algo falla, no se cambia nada. */
    public static function restaurar(string $ruta): array
    {
        @set_time_limit(0);
        $filas = self::contar($ruta);   // primero se comprueba que el archivo sirva

        DB::transaction(function () use ($ruta) {
            foreach (array_reverse(self::TABLAS) as $t) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->delete();
                }
            }

            $tabla = null;
            $lote  = [];
            $volcar = function () use (&$tabla, &$lote) {
                if ($tabla && $lote) {
                    DB::table($tabla)->insert($lote);
                }
                $lote = [];
            };

            foreach (self::leer($ruta) as $x) {
                if (!isset($x['t']) || !in_array($x['t'], self::TABLAS, true) || !Schema::hasTable($x['t'])) {
                    continue;
                }
                if ($x['t'] !== $tabla || count($lote) >= 300) {
                    $volcar();
                    $tabla = $x['t'];
                }
                $lote[] = $x['r'];
            }
            $volcar();
        });

        self::arreglarSecuencias();

        return $filas;
    }

    /** En PostgreSQL, los números automáticos (id) deben seguir después del más alto restaurado */
    private static function arreglarSecuencias(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::TABLAS as $t) {
            if (!Schema::hasTable($t) || !Schema::hasColumn($t, 'id')) {
                continue;
            }
            try {
                DB::statement("SELECT setval(pg_get_serial_sequence('\"{$t}\"', 'id'), COALESCE((SELECT MAX(id) FROM \"{$t}\"), 0) + 1, false)");
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** Respaldo de la noche: crea el archivo, lo sube a Drive (si está configurado) y guarda cómo salió */
    public static function nocturno(bool $forzar = false): array
    {
        $previo = self::estado();
        if (!$forzar && !empty($previo['ok']) && !empty($previo['fecha']) && Carbon::parse($previo['fecha'])->gt(now()->subHours(20))) {
            return $previo + ['omitido' => true];   // ya hay una de hoy (por si el aviso llega por dos caminos)
        }

        $estado = ['fecha' => now()->toIso8601String(), 'ok' => false, 'drive' => false];

        try {
            $c = self::crear();
            $estado += ['nombre' => $c['nombre'], 'bytes' => $c['bytes'], 'filas' => $c['filas']];

            if (GoogleDrive::configurado()) {
                $d = GoogleDrive::subir($c['ruta'], $c['nombre']);
                $estado['drive']  = true;
                $estado['enlace'] = $d['enlace'];
            } else {
                $estado['aviso'] = 'Google Drive no está configurado: la copia solo quedó en el servidor (en Render se borra al reiniciar).';
            }

            $estado['ok'] = true;
            self::limpiarLocales();
        } catch (\Throwable $e) {
            report($e);
            $estado['error'] = $e->getMessage();
        }

        self::guardarEstado($estado);

        return $estado;
    }

    public static function estado(): array
    {
        try {
            $v = json_decode((string) DB::table('ajustes')->where('clave', self::CLAVE_ESTADO)->value('valor'), true);
        } catch (\Throwable $e) {
            $v = null;
        }

        return is_array($v) ? $v : [];
    }

    public static function guardarEstado(array $estado): void
    {
        $ahora = now();
        DB::table('ajustes')->upsert(
            [['clave' => self::CLAVE_ESTADO, 'valor' => json_encode($estado, JSON_UNESCAPED_UNICODE), 'created_at' => $ahora, 'updated_at' => $ahora]],
            ['clave'],
            ['valor', 'updated_at']
        );
    }

    /** Deja en el servidor solo las últimas copias */
    public static function limpiarLocales(): void
    {
        $archivos = glob(self::carpeta() . DIRECTORY_SEPARATOR . 'sica-respaldo-*.json.gz') ?: [];
        usort($archivos, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        foreach (array_slice($archivos, max(1, (int) config('respaldo.conservar_local', 3))) as $viejo) {
            @unlink($viejo);
        }
    }
}
