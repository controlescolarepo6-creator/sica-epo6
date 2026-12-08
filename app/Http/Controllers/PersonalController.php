<?php

namespace App\Http\Controllers;

use App\Models\PersonalNoDocente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Personal no docente (intendencia, etc.). Lo administra Control Escolar:
 * el Encargado solo ve y cambia su turno; el Secretario Escolar, los dos.
 * Guarda nombre y CURP (para la credencial con QR) y entrega los reportes de asistencia del personal.
 */
class PersonalController extends Controller
{
    private const CURP_LARGO = 18;

    private function turnoPermitido(Request $request, ?string $pedido): string
    {
        $limite = $request->user()->turnoLimitado();

        return $limite ?? ($pedido === 'Vespertino' ? 'Vespertino' : 'Matutino');
    }

    public function index(Request $request): JsonResponse
    {
        $limite = $request->user()->turnoLimitado();

        $lista = PersonalNoDocente::when($limite, fn ($q) => $q->where('turno', $limite))
            ->orderBy('nombre')->get(['id', 'nombre', 'curp', 'turno'])
            ->map(fn ($p) => ['id' => (string) $p->id, 'nombre' => $p->nombre, 'curp' => (string) $p->curp, 'turno' => $p->turno])->values();

        return response()->json(['ok' => true, 'personal' => $lista]);
    }

    /**
     * Da de alta (o actualiza) al personal. Cada renglón trae nombre y CURP.
     * - Con CURP: la CURP identifica a la persona (si ya existe, se actualiza su nombre y turno).
     * - Sin CURP: se identifica por nombre y turno (así no se repite); no tendrá QR hasta que se le ponga su CURP.
     * Las CURP con un largo distinto de 18 caracteres no se guardan y se devuelven en "rechazados".
     */
    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'personal'         => 'nullable|array|max:500',
            'personal.*.nombre' => 'nullable|string|max:150',
            'personal.*.curp'   => 'nullable|string|max:40',
            'nombres'          => 'nullable|array|max:500',   // formato anterior: solo nombres
            'nombres.*'        => 'nullable|string|max:150',
            'turno'            => 'nullable|in:Matutino,Vespertino',
        ]);

        $filas = [];
        foreach ($d['personal'] ?? [] as $p) {
            $filas[] = ['nombre' => $p['nombre'] ?? '', 'curp' => $p['curp'] ?? ''];
        }
        foreach ($d['nombres'] ?? [] as $n) {
            $filas[] = ['nombre' => $n, 'curp' => ''];
        }

        if (!$filas) {
            return response()->json(['ok' => false, 'mensaje' => 'La lista no trae personal.'], 422);
        }

        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);
        $limite = $request->user()->turnoLimitado();
        $nuevos = $actualizados = $existentes = 0;
        $rechazados = [];

        foreach ($filas as $f) {
            $nombre = trim(preg_replace('/\s+/u', ' ', (string) $f['nombre']));
            $curp = strtoupper(preg_replace('/\s+/', '', (string) $f['curp']));
            $curp = in_array($curp, ['', '-'], true) ? '' : $curp;

            if ($nombre === '') {
                continue;
            }

            if ($curp !== '' && (strlen($curp) !== self::CURP_LARGO || !preg_match('/^[A-Z0-9Ñ&]+$/u', $curp))) {
                $rechazados[] = ['nombre' => $nombre, 'curp' => $curp, 'motivo' => 'La CURP debe tener exactamente ' . self::CURP_LARGO . ' caracteres (letras y números).'];
                continue;
            }

            if ($curp !== '') {
                $p = PersonalNoDocente::where('curp', $curp)->first();

                if ($p) {
                    if ($limite !== null && $p->turno !== $limite) {
                        $rechazados[] = ['nombre' => $nombre, 'curp' => $curp, 'motivo' => 'Esa CURP ya está dada de alta en el otro turno.'];
                        continue;
                    }
                    if ($p->nombre === $nombre && $p->turno === $turno) {
                        $existentes++;
                        continue;
                    }
                    // Mismo nombre y turno que otra persona sin CURP: no se puede repetir (índice único)
                    if (PersonalNoDocente::where('nombre', $nombre)->where('turno', $turno)->where('id', '!=', $p->id)->exists()) {
                        $rechazados[] = ['nombre' => $nombre, 'curp' => $curp, 'motivo' => 'Ya hay otra persona con ese nombre en el turno.'];
                        continue;
                    }
                    $p->update(['nombre' => $nombre, 'turno' => $turno]);
                    $actualizados++;
                    continue;
                }

                // Si ya estaba por nombre (sin CURP), se le pone la CURP en vez de duplicarla
                $p = PersonalNoDocente::where('nombre', $nombre)->where('turno', $turno)->first();
                if ($p) {
                    $p->update(['curp' => $curp]);
                    $actualizados++;
                    continue;
                }

                PersonalNoDocente::create(['nombre' => $nombre, 'curp' => $curp, 'turno' => $turno]);
                $nuevos++;
                continue;
            }

            $p = PersonalNoDocente::firstOrCreate(['nombre' => $nombre, 'turno' => $turno]);
            $p->wasRecentlyCreated ? $nuevos++ : $existentes++;
        }

        return response()->json([
            'ok' => true, 'nuevos' => $nuevos, 'actualizados' => $actualizados, 'existentes' => $existentes, 'rechazados' => $rechazados,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $p = PersonalNoDocente::find($id);

        if ($p) {
            $limite = $request->user()->turnoLimitado();
            if ($limite !== null && $p->turno !== $limite) {
                return response()->json(['ok' => false, 'mensaje' => 'Tu cuenta solo puede cambiar el personal de su turno.'], 403);
            }
            $p->delete();   // sus asistencias se borran con él
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Reporte de asistencia del personal no docente de un turno, por día, semana (lunes a domingo) o mes.
     * Devuelve un renglón por persona y por día (entrada, salida y estatus) y el resumen por día para la gráfica.
     * Un día sin ningún registro del turno (fin de semana, día sin clases, día que aún no llega) no cuenta como falta.
     */
    public function reporte(Request $request): JsonResponse
    {
        $d = $request->validate([
            'periodo' => 'nullable|in:dia,semana,mes',
            'fecha'   => 'nullable|date_format:Y-m-d',
            'turno'   => 'nullable|in:Matutino,Vespertino',
        ]);

        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);
        $periodo = $d['periodo'] ?? 'dia';
        $hoy = now()->toDateString();
        $ref = Carbon::createFromFormat('Y-m-d', $d['fecha'] ?? $hoy)->startOfDay();

        [$desde, $hasta] = match ($periodo) {
            'mes'    => [$ref->copy()->startOfMonth(), $ref->copy()->endOfMonth()->startOfDay()],
            'semana' => [$ref->copy()->startOfWeek(Carbon::MONDAY), $ref->copy()->startOfWeek(Carbon::MONDAY)->addDays(6)],
            default  => [$ref->copy(), $ref->copy()],
        };

        $personal = PersonalNoDocente::where('turno', $turno)->orderBy('nombre')->get(['id', 'nombre', 'curp']);

        // Registros del periodo, agrupados por persona y día
        $reg = [];
        if ($personal->isNotEmpty()) {
            $registros = DB::table('asistencias_personal')
                ->whereIn('personal_id', $personal->pluck('id'))
                ->where('fecha_hora', '>=', $desde->toDateString() . ' 00:00:00')
                ->where('fecha_hora', '<', $hasta->copy()->addDay()->toDateString() . ' 00:00:00')
                ->orderBy('fecha_hora')
                ->get(['personal_id', 'fecha_hora', 'estatus']);

            foreach ($registros as $x) {
                $dia = substr((string) $x->fecha_hora, 0, 10);
                $hora = substr((string) $x->fecha_hora, 11, 5);
                $r = &$reg[$x->personal_id][$dia];
                if ($x->estatus === 'Salida') {
                    $r['salida'] ??= $hora;
                } else {
                    $r['entrada'] ??= $hora;
                    $r['estatus'] ??= $x->estatus;
                }
                unset($r);
            }
        }

        $filas = [];
        $porDia = [];
        $tot = ['asistencias' => 0, 'retardos' => 0, 'faltas' => 0];

        for ($dia = $desde->copy(); $dia->lte($hasta); $dia->addDay()) {
            $f = $dia->toDateString();
            $conClase = $f <= $hoy && !$dia->isWeekend()
                && $personal->contains(fn ($p) => !empty($reg[$p->id][$f]));
            $resumen = ['fecha' => $f, 'asistencias' => 0, 'retardos' => 0, 'faltas' => 0];

            foreach ($personal as $p) {
                $r = $reg[$p->id][$f] ?? null;

                if ($r) {
                    $estatus = isset($r['entrada']) ? ($r['estatus'] === 'Retardo' ? 'Retardo' : 'Asistencia') : 'Solo salida';
                    $estatus === 'Retardo' ? $resumen['retardos']++ : $resumen['asistencias']++;
                } elseif ($conClase) {
                    $estatus = 'Sin registro';
                    $resumen['faltas']++;
                } else {
                    continue;
                }

                $filas[] = [
                    'fecha'   => $f,
                    'id'      => (string) $p->id,
                    'nombre'  => $p->nombre,
                    'curp'    => (string) $p->curp,
                    'entrada' => $r['entrada'] ?? null,
                    'salida'  => $r['salida'] ?? null,
                    'estatus' => $estatus,
                ];
            }

            $porDia[] = $resumen;
            $tot['asistencias'] += $resumen['asistencias'];
            $tot['retardos'] += $resumen['retardos'];
            $tot['faltas'] += $resumen['faltas'];
        }

        return response()->json([
            'ok' => true, 'periodo' => $periodo, 'turno' => $turno,
            'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(),
            'personas' => $personal->count(), 'totales' => $tot, 'por_dia' => $porDia, 'filas' => $filas,
        ]);
    }
}
