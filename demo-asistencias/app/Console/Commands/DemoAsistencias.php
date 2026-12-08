<?php

namespace App\Console\Commands;

use App\Models\Alumno;
use App\Support\MovimientoAutomatico;
use App\Support\Pulso;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Genera registros de ASISTENCIA DE PRUEBA (demostración) para los alumnos que ya están cargados en el sistema,
 * desde finales de octubre hasta hoy, con las mismas reglas del sistema:
 *  - Solo días de lunes a viernes (se pueden omitir más días con --omitir).
 *  - Entrada con estatus "Asistencia" (a tiempo) o "Retardo" (después de la hora límite + tolerancia del grupo).
 *  - Salida con estatus "Salida" (casi todos; unos pocos olvidan escanear la salida).
 *  - Faltas: el sistema no guarda las faltas, son los días en que el alumno no tiene ningún registro.
 *
 * Uso:
 *   php artisan sica:demo-asistencias                     (del 26 de octubre hasta hoy, todos los alumnos)
 *   php artisan sica:demo-asistencias --grupo=1           (solo el grupo con id 1)
 *   php artisan sica:demo-asistencias --limpiar           (borra antes los registros de ese periodo y los vuelve a generar)
 *   php artisan sica:demo-asistencias --borrar            (solo borra los registros de ese periodo)
 *
 * Al borrar un alumno o un grupo desde el sistema, sus asistencias también se borran por completo.
 *   php artisan sica:demo-asistencias --omitir=2026-11-16,2026-11-27
 *
 * Es seguro repetirlo: si un alumno ya tiene registros ese día, ese día no se toca (salvo con --limpiar).
 */
class DemoAsistencias extends Command
{
    protected $signature = 'sica:demo-asistencias
        {--desde=2026-10-26 : Primer día (AAAA-MM-DD)}
        {--hasta= : Último día (AAAA-MM-DD). Si se deja vacío, es hoy}
        {--grupo= : Solo los alumnos de este grupo (id). Vacío = todos los alumnos}
        {--omitir=2026-11-16,2026-11-27 : Días sin clases separados por coma}
        {--semilla=6 : Mismo número = mismos resultados cada vez}
        {--limpiar : Borra antes los registros de esos alumnos en ese periodo}
        {--borrar : Solo borra los registros de ese periodo y no genera nada nuevo}
        {--si : No preguntar confirmación}';

    protected $description = 'Genera asistencias de prueba (finales de octubre hasta hoy) para los alumnos ya cargados, para la demostración';

    public function handle(): int
    {
        try {
            $desde = Carbon::createFromFormat('Y-m-d', (string) $this->option('desde'))->startOfDay();
            $hasta = $this->option('hasta')
                ? Carbon::createFromFormat('Y-m-d', (string) $this->option('hasta'))->endOfDay()
                : now()->endOfDay();
        } catch (\Throwable $e) {
            $this->error('Las fechas deben tener el formato AAAA-MM-DD (ejemplo: 2026-10-26).');

            return self::FAILURE;
        }

        if ($hasta->lessThan($desde)) {
            $this->error('La fecha final es anterior a la inicial.');

            return self::FAILURE;
        }

        $omitir = array_filter(array_map('trim', explode(',', (string) $this->option('omitir'))));

        $alumnos = Alumno::with('grupo')
            ->when($this->option('grupo'), fn ($q) => $q->where('grupo_id', (int) $this->option('grupo')))
            ->orderBy('id')
            ->get();

        if ($alumnos->isEmpty()) {
            $this->error('No hay alumnos cargados' . ($this->option('grupo') ? ' en ese grupo.' : '.'));

            return self::FAILURE;
        }

        // Solo borrar: quita los registros del periodo y termina
        if ($this->option('borrar')) {
            if (!$this->option('si') && !$this->confirm('¿Borrar los registros de asistencia de ' . $alumnos->count() . ' alumnos entre ' . $desde->toDateString() . ' y ' . $hasta->toDateString() . '?', false)) {
                $this->warn('Cancelado. No se cambió nada.');

                return self::SUCCESS;
            }
            $borrados = 0;
            foreach (array_chunk($alumnos->pluck('id')->all(), 500) as $bloque) {
                $borrados += DB::table('asistencias')->whereIn('alumno_id', $bloque)
                    ->whereBetween('fecha_hora', [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')])->delete();
            }
            Pulso::tocar('e');
            $this->info("Registros borrados: {$borrados}");

            return self::SUCCESS;
        }

        // Días de clases del periodo: lunes a viernes, sin los días omitidos
        $dias = [];
        for ($d = $desde->copy(); $d->lessThanOrEqualTo($hasta); $d->addDay()) {
            if ($d->isWeekend() || in_array($d->toDateString(), $omitir, true)) {
                continue;
            }
            $dias[] = $d->copy();
        }

        $this->info('Alumnos: ' . $alumnos->count() . ' | Días de clases: ' . count($dias)
            . ' (' . $desde->toDateString() . ' a ' . $hasta->toDateString() . ')');

        if (!$this->option('si') && !$this->confirm('¿Generar los registros de prueba?', true)) {
            $this->warn('Cancelado. No se cambió nada.');

            return self::SUCCESS;
        }

        mt_srand((int) $this->option('semilla'));

        $ids = $alumnos->pluck('id')->all();
        $inicioTxt = $desde->format('Y-m-d H:i:s');
        $finTxt = $hasta->format('Y-m-d H:i:s');

        if ($this->option('limpiar')) {
            $borrados = 0;
            foreach (array_chunk($ids, 500) as $bloque) {
                $borrados += DB::table('asistencias')->whereIn('alumno_id', $bloque)
                    ->whereBetween('fecha_hora', [$inicioTxt, $finTxt])->delete();
            }
            $this->warn("Registros borrados del periodo: {$borrados}");
        }

        // Días que cada alumno ya tiene registrados (para no duplicar)
        $yaTiene = [];
        foreach (array_chunk($ids, 500) as $bloque) {
            $filas = DB::table('asistencias')->whereIn('alumno_id', $bloque)
                ->whereBetween('fecha_hora', [$inicioTxt, $finTxt])->get(['alumno_id', 'fecha_hora']);
            foreach ($filas as $f) {
                $yaTiene[$f->alumno_id . '|' . substr((string) $f->fecha_hora, 0, 10)] = true;
            }
        }

        $ahora = now();
        $filas = [];
        $total = ['Asistencia' => 0, 'Retardo' => 0, 'Salida' => 0, 'Faltas' => 0];

        foreach ($alumnos as $alumno) {
            $grupo = $alumno->grupo;

            // Horario del grupo (si no tiene, el horario normal de su turno) y límite de entrada con tolerancia
            [$minEntrada, $minSalida] = MovimientoAutomatico::horario(
                $grupo->hora_entrada ?? null,
                $grupo->hora_salida ?? null,
                $grupo->turno ?? null
            );
            $limite = $minEntrada + (int) ($grupo->tolerancia_entrada ?? 0);

            // Cada alumno tiene su propio "carácter": unos faltan más, otros llegan tarde más seguido
            $probAsiste = mt_rand(880, 985) / 1000;   // entre 88 % y 98.5 % de días que asiste
            $probRetardo = mt_rand(20, 200) / 1000;   // entre 2 % y 20 % de sus entradas con retardo

            foreach ($dias as $dia) {
                $fecha = $dia->toDateString();

                if (isset($yaTiene[$alumno->id . '|' . $fecha])) {
                    continue;
                }

                if (mt_rand(0, 999) / 1000 >= $probAsiste) {
                    $total['Faltas']++;
                    continue;
                }

                // Entrada: a tiempo (hasta 25 min antes de la hora de entrada) o con retardo (1 a 25 min después del límite)
                $conRetardo = (mt_rand(0, 999) / 1000) < $probRetardo;
                $minE = $conRetardo ? $limite + mt_rand(1, 25) : $minEntrada - mt_rand(0, 25);
                $entrada = $dia->copy()->setTime(intdiv($minE, 60), $minE % 60, 0);

                // Hoy no se inventan registros de una hora que todavía no llega
                if ($entrada->greaterThan($ahora)) {
                    continue;
                }

                $estatus = $minE > $limite ? 'Retardo' : 'Asistencia';
                $filas[] = $this->fila($alumno->id, $estatus, $entrada);
                $total[$estatus]++;

                // Salida: de la hora de salida a 20 min después (dentro de la tolerancia). ~4 % olvida escanear la salida.
                if (mt_rand(0, 999) >= 40) {
                    $minS = $minSalida + mt_rand(0, 20);
                    $salida = $dia->copy()->setTime(intdiv($minS, 60), $minS % 60, 0);
                    if ($salida->lessThanOrEqualTo($ahora)) {
                        $filas[] = $this->fila($alumno->id, 'Salida', $salida);
                        $total['Salida']++;
                    }
                }
            }
        }

        DB::transaction(function () use ($filas) {
            foreach (array_chunk($filas, 500) as $bloque) {
                DB::table('asistencias')->insert($bloque);
            }
        });

        // Avisa a computadoras y celulares abiertos que hay datos nuevos
        Pulso::tocar('e');

        $this->newLine();
        $this->info('Registros creados: ' . count($filas));
        $this->line("  Asistencias (entrada a tiempo): {$total['Asistencia']}");
        $this->line("  Retardos:                       {$total['Retardo']}");
        $this->line("  Salidas:                        {$total['Salida']}");
        $this->line("  Faltas (días sin registro):     {$total['Faltas']}");
        $this->newLine();
        $this->line('Recarga el sistema en el navegador para ver los registros.');

        return self::SUCCESS;
    }

    private function fila(int $alumnoId, string $estatus, Carbon $fechaHora): array
    {
        $texto = $fechaHora->format('Y-m-d H:i:00');

        return [
            'alumno_id'  => $alumnoId,
            'estatus'    => $estatus,
            'fecha_hora' => $texto,
            'created_at' => $texto,
            'updated_at' => $texto,
        ];
    }
}
