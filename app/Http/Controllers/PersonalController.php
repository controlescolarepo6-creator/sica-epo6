<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\PersonalNoDocente;
use App\Support\MovimientoAutomatico;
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

    /** Horario normal de cada turno (el mismo que usa el Lector Fijo para decidir entrada, salida y retardo) */
    private const HORARIO = [
        'Matutino'   => ['entrada' => '07:10', 'salida' => '14:00'],
        'Vespertino' => ['entrada' => '13:10', 'salida' => '20:00'],
    ];

    /** Minutos de tolerancia: entrada = igual que en ControlEscolarController (0); salida = 30, como en los grupos de alumnos */
    private const TOLERANCIA_ENTRADA = 0;
    private const TOLERANCIA_SALIDA = 30;

    /**
     * Horario y tolerancias del personal no docente de un turno: lo que configuró Control Escolar en "Horario del personal" o,
     * si no ha configurado nada, el horario normal del turno. Lo usan el Lector (para decidir Entrada/Salida y el retardo) y el reporte.
     * Devuelve ['entrada' => 'HH:MM', 'salida' => 'HH:MM', 'tolEntrada' => min, 'tolSalida' => min].
     */
    public static function horarioDe(?string $turno): array
    {
        $turno = $turno === 'Vespertino' ? 'Vespertino' : 'Matutino';
        $h = self::HORARIO[$turno] + ['tolEntrada' => self::TOLERANCIA_ENTRADA, 'tolSalida' => self::TOLERANCIA_SALIDA];

        try {
            $j = json_decode((string) optional(Ajuste::find('personal_horario_' . $turno))->valor, true);
        } catch (\Throwable) {
            $j = null;
        }
        if (!is_array($j)) {
            return $h;
        }

        $e = MovimientoAutomatico::aMinutos($j['entrada'] ?? null);
        $s = MovimientoAutomatico::aMinutos($j['salida'] ?? null);
        if ($e !== null && $s !== null && $s > $e) {
            $h['entrada'] = sprintf('%02d:%02d', intdiv($e, 60), $e % 60);
            $h['salida']  = sprintf('%02d:%02d', intdiv($s, 60), $s % 60);
        }
        foreach (['tolEntrada', 'tolSalida'] as $k) {
            if (isset($j[$k]) && is_numeric($j[$k])) {
                $h[$k] = max(0, min(180, (int) $j[$k]));
            }
        }

        return $h;
    }

    /** Horario del personal del turno (para llenar el formulario). */
    public function horario(Request $request): JsonResponse
    {
        $d = $request->validate(['turno' => 'nullable|in:Matutino,Vespertino']);
        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);

        return response()->json(['ok' => true, 'turno' => $turno] + self::horarioDe($turno));
    }

    /** Guarda el horario y las tolerancias del personal de un turno (cada turno tiene el suyo). */
    public function guardarHorario(Request $request): JsonResponse
    {
        $d = $request->validate([
            'turno'      => 'nullable|in:Matutino,Vespertino',
            'entrada'    => ['required', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'salida'     => ['required', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'tolEntrada' => 'required|integer|min:0|max:180',
            'tolSalida'  => 'required|integer|min:0|max:180',
        ]);
        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);

        if (MovimientoAutomatico::aMinutos($d['salida']) <= MovimientoAutomatico::aMinutos($d['entrada'])) {
            return response()->json(['ok' => false, 'mensaje' => 'La hora de salida debe ser después de la hora de entrada.'], 422);
        }

        Ajuste::updateOrCreate(['clave' => 'personal_horario_' . $turno], ['valor' => json_encode([
            'entrada' => $d['entrada'], 'salida' => $d['salida'], 'tolEntrada' => (int) $d['tolEntrada'], 'tolSalida' => (int) $d['tolSalida'],
        ])]);

        return response()->json(['ok' => true, 'turno' => $turno] + self::horarioDe($turno));
    }

    /** "07:10" -> 430 */
    private static function minutos(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $h * 60 + $m;
    }

    /**
     * "Nombre(s) Apellido1 Apellido2" -> "Apellido1 Apellido2 Nombre(s)" (como las credenciales de los alumnos).
     * Reconoce apellidos compuestos con de, del, de la, los, y, van, von, san... ("Juan de la Cruz Pérez" -> "de la Cruz Pérez Juan").
     * Con dos palabras solo hay un apellido ("Ana López" -> "López Ana"). Si trae menos de dos palabras no cambia.
     */
    public static function apellidosPrimero(string $nombre): string
    {
        $t = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($t) < 2) {
            return $nombre;
        }
        $particulas = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'van', 'von', 'san', 'santa', 'mc', 'mac'];
        $i = count($t);
        for ($k = count($t) >= 3 ? 2 : 1; $k > 0; $k--) {
            $i--;
            while ($i > 1 && in_array(mb_strtolower($t[$i - 1]), $particulas, true)) {
                $i--;
            }
        }
        $i = max(1, $i);

        return implode(' ', array_merge(array_slice($t, $i), array_slice($t, 0, $i)));
    }

    /**
     * Lo contrario: "Apellido1 Apellido2 Nombre(s)" -> "Nombre(s) Apellido1 Apellido2".
     * ("de la Cruz Pérez Juan" -> "Juan de la Cruz Pérez"; con tres palabras o menos, el nombre es la última).
     */
    public static function nombrePrimero(string $nombre): string
    {
        $t = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($t) < 2) {
            return $nombre;
        }
        $particulas = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'van', 'von', 'san', 'santa', 'mc', 'mac'];
        $i = 0;
        for ($k = count($t) >= 3 ? 2 : 1; $k > 0; $k--) {
            while ($i < count($t) - 2 && in_array(mb_strtolower($t[$i]), $particulas, true)) {
                $i++;
            }
            $i++;
        }
        $i = min($i, count($t) - 1);

        return implode(' ', array_merge(array_slice($t, $i), array_slice($t, 0, $i)));
    }

    /**
     * Acomoda a todo el personal del turno: modo "apellidos" (Apellidos + Nombre) o "nombre" (Nombre + Apellidos). Se puede ir y volver las veces
     * que haga falta. Si dos nombres quedarían iguales, se deja el original.
     */
    public function acomodar(Request $request): JsonResponse
    {
        $d = $request->validate(['turno' => 'nullable|in:Matutino,Vespertino', 'modo' => 'nullable|in:apellidos,nombre']);
        $alReves = ($d['modo'] ?? 'apellidos') === 'nombre';
        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);
        $cambiados = $omitidos = 0;

        foreach (PersonalNoDocente::where('turno', $turno)->orderBy('nombre')->get() as $p) {
            $nuevo = $alReves ? self::nombrePrimero($p->nombre) : self::apellidosPrimero($p->nombre);
            if ($nuevo === $p->nombre) {
                continue;
            }
            if (PersonalNoDocente::where('nombre', $nuevo)->where('turno', $turno)->where('id', '!=', $p->id)->exists()) {
                $omitidos++;
                continue;
            }
            $p->update(['nombre' => $nuevo]);
            $cambiados++;
        }

        return response()->json(['ok' => true, 'cambiados' => $cambiados, 'omitidos' => $omitidos]);
    }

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
            'acomodar'         => 'nullable|boolean',   // true = los nombres vienen como "Nombre Apellidos": se guardan por apellidos
        ]);
        $acomodar = (bool) ($d['acomodar'] ?? false);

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
            if ($acomodar) {
                $nombre = self::apellidosPrimero($nombre);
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

    /**
     * Corrige el nombre y la CURP de una persona (por ejemplo, una CURP mal escrita en la lista). Su credencial y su QR se hacen con estos datos.
     * El Encargado solo edita a su personal de turno. La CURP no se puede repetir.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $d = $request->validate([
            'nombre' => 'required|string|max:150',
            'curp'   => 'nullable|string|max:40',
        ], ['nombre.required' => 'Escribe el nombre completo.']);

        $p = PersonalNoDocente::find($id);

        if (!$p) {
            return response()->json(['ok' => false, 'mensaje' => 'Esa persona ya no existe.'], 404);
        }

        $limite = $request->user()->turnoLimitado();
        if ($limite !== null && $p->turno !== $limite) {
            return response()->json(['ok' => false, 'mensaje' => 'Tu cuenta solo puede cambiar el personal de su turno.'], 403);
        }

        $nombre = trim(preg_replace('/\s+/u', ' ', $d['nombre']));
        $curp = strtoupper(preg_replace('/\s+/', '', (string) ($d['curp'] ?? '')));

        if ($nombre === '') {
            return response()->json(['ok' => false, 'mensaje' => 'Escribe el nombre completo.'], 422);
        }
        if ($curp !== '' && (strlen($curp) !== self::CURP_LARGO || !preg_match('/^[A-Z0-9Ñ&]+$/u', $curp))) {
            return response()->json(['ok' => false, 'mensaje' => 'La CURP debe tener exactamente ' . self::CURP_LARGO . ' caracteres (letras y números).'], 422);
        }
        if ($curp !== '' && PersonalNoDocente::where('curp', $curp)->where('id', '!=', $p->id)->exists()) {
            return response()->json(['ok' => false, 'mensaje' => 'Esa CURP ya pertenece a otra persona del personal no docente.'], 422);
        }
        if (PersonalNoDocente::where('nombre', $nombre)->where('turno', $p->turno)->where('id', '!=', $p->id)->exists()) {
            return response()->json(['ok' => false, 'mensaje' => 'Ya hay otra persona con ese nombre en el turno.'], 422);
        }

        // Una persona que ya tenía CURP no puede quedarse sin ella desde aquí (perdería su QR sin querer)
        if ($curp === '' && (string) $p->curp !== '') {
            return response()->json(['ok' => false, 'mensaje' => 'Esta persona ya tiene CURP: corrígela, no la borres.'], 422);
        }

        $p->update(['nombre' => $nombre, 'curp' => $curp === '' ? null : $curp]);

        return response()->json(['ok' => true, 'persona' => ['id' => (string) $p->id, 'nombre' => $p->nombre, 'curp' => (string) $p->curp, 'turno' => $p->turno]]);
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
     * Borra a TODO el personal no docente de un turno (y sus asistencias, que se borran con cada persona).
     * El Encargado solo puede borrar su turno; el Secretario Escolar, el turno que le pida (el que está viendo).
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $d = $request->validate(['turno' => 'nullable|in:Matutino,Vespertino']);
        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);

        $n = 0;
        DB::transaction(function () use ($turno, &$n) {
            foreach (PersonalNoDocente::where('turno', $turno)->get() as $p) {
                $p->delete();   // una por una, para que sus asistencias se borren igual que en destroy()
                $n++;
            }
        });

        return response()->json(['ok' => true, 'borrados' => $n, 'turno' => $turno]);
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
        // asistencias / retardos / faltas se conservan como antes; los demás alimentan las gráficas en porcentaje:
        //   ok = asistencia sin ningún retardo, ret_entrada y ret_salida = personas con ese retardo, base = renglones del periodo
        $tot = ['asistencias' => 0, 'retardos' => 0, 'faltas' => 0, 'ok' => 0, 'ret_entrada' => 0, 'ret_salida' => 0, 'base' => 0];
        $hor = self::horarioDe($turno);
        $limEntrada = self::minutos($hor['entrada']) + $hor['tolEntrada'];
        $limSalida = self::minutos($hor['salida']) + $hor['tolSalida'];

        for ($dia = $desde->copy(); $dia->lte($hasta); $dia->addDay()) {
            $f = $dia->toDateString();
            $conClase = $f <= $hoy && !$dia->isWeekend()
                && $personal->contains(fn ($p) => !empty($reg[$p->id][$f]));
            $resumen = ['fecha' => $f, 'asistencias' => 0, 'retardos' => 0, 'faltas' => 0, 'ok' => 0, 'ret_entrada' => 0, 'ret_salida' => 0, 'base' => 0];

            foreach ($personal as $p) {
                $r = $reg[$p->id][$f] ?? null;
                $retEnt = 0;
                $retSal = 0;

                if ($r) {
                    // Minutos de retraso: en la entrada (después de la hora del turno) y en la salida (después del cierre + tolerancia)
                    if (isset($r['entrada'])) {
                        $retEnt = max(0, self::minutos($r['entrada']) - $limEntrada);
                        if (($r['estatus'] ?? '') === 'Retardo') {
                            $retEnt = max(1, $retEnt);   // el Lector ya lo marcó como retardo
                        }
                    }
                    if (isset($r['salida'])) {
                        $retSal = max(0, self::minutos($r['salida']) - $limSalida);
                    }

                    if (isset($r['entrada'])) {
                        $estatus = ($retEnt && $retSal) ? 'Retardo entrada y salida'
                            : ($retSal ? 'Retardo salida' : ($retEnt ? 'Retardo' : 'Asistencia'));
                    } else {
                        $estatus = 'Solo salida';
                    }
                    $retEnt > 0 ? $resumen['retardos']++ : $resumen['asistencias']++;
                    if (isset($r['entrada']) && !$retEnt && !$retSal) {
                        $resumen['ok']++;
                    }
                    if ($retEnt > 0) {
                        $resumen['ret_entrada']++;
                    }
                    if ($retSal > 0) {
                        $resumen['ret_salida']++;
                    }
                    $resumen['base']++;
                } elseif ($conClase) {
                    $estatus = 'Sin registro';
                    $resumen['faltas']++;
                    $resumen['base']++;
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
                    'ret_entrada' => $retEnt,   // minutos de retraso al llegar (0 = a tiempo)
                    'ret_salida'  => $retSal,   // minutos de retraso al salir (0 = a tiempo o aún sin salida)
                ];
            }

            $porDia[] = $resumen;
            foreach (['asistencias', 'retardos', 'faltas', 'ok', 'ret_entrada', 'ret_salida', 'base'] as $k) {
                $tot[$k] += $resumen[$k];
            }
        }

        return response()->json([
            'ok' => true, 'periodo' => $periodo, 'turno' => $turno,
            'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(),
            'personas' => $personal->count(), 'totales' => $tot, 'por_dia' => $porDia, 'filas' => $filas,
        ]);
    }
}
