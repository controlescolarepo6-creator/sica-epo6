<?php

namespace App\Http\Controllers;

use App\Models\Orientador;
use App\Models\User;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Contraseñas administradas por Control Escolar (todas las rutas pasan por la revisión sica:control).
 * - contraseña de cada rol (director, subdirector, orientador general, Lector Fijo, los dos Encargados de turno y la propia del Secretario Escolar)
 * - contraseña personal de cada orientador (si no tiene, entra con la general del rol Orientador)
 * Control Escolar es quien genera y entrega las contraseñas; una cuenta bloqueada por "olvidé mi contraseña"
 * se desbloquea al generarle una nueva (o al desbloquearla sin cambiarla).
 * Las contraseñas siempre se guardan protegidas (cifradas); nunca se devuelven ni se guardan tal como se escriben.
 */
class ClavesController extends Controller
{
    private const ROLES = ['control', 'director', 'subdirector', 'orientador', 'lector'];

    public const MENSAJES = [
        'rol.required'       => 'Elige el rol al que le vas a cambiar la contraseña.',
        'rol.in'             => 'Ese rol no es válido. Elige Control Escolar, Lector Fijo, Director, Subdirector u Orientador.',
        'orientador_id.required' => 'Elige un orientador.',
        'orientador_id.exists'   => 'Ese orientador no existe.',
        'password.required'  => 'Escribe la contraseña nueva.',
        'password.min'       => 'La contraseña debe tener al menos 8 caracteres.',
        'password.max'       => 'La contraseña no puede tener más de 72 caracteres.',
        'password.confirmed' => 'Las dos contraseñas no coinciden.',
    ];

    /**
     * Reglas de una contraseña nueva (las mismas que muestra la pantalla):
     * de 8 a 72 caracteres, con mayúscula, minúscula y número, solo letras y números (sin caracteres especiales), sin espacios y sin usar el nombre de la escuela ni la contraseña inicial.
     */
    public static function reglasClave(): array
    {
        return [
            'required', 'string', 'min:8', 'max:72', 'confirmed',
            function (string $atributo, mixed $valor, \Closure $fallar) {
                $valor = (string) $valor;
                if (preg_match('/\s/u', $valor)) {
                    $fallar('La contraseña no puede llevar espacios.');
                } elseif (!preg_match('/^[A-Za-z0-9]+$/', $valor)) {
                    $fallar('La contraseña solo puede llevar letras (A-Z) y números; no uses caracteres especiales ni acentos.');
                } elseif (!preg_match('/\p{Lu}/u', $valor) || !preg_match('/\p{Ll}/u', $valor)) {
                    $fallar('La contraseña debe llevar al menos una letra mayúscula y una minúscula.');
                } elseif (!preg_match('/\d/', $valor)) {
                    $fallar('La contraseña debe llevar al menos un número.');
                } elseif (preg_match('/prepa0?6|epo0?6/i', $valor)) {
                    $fallar('No uses el nombre de la escuela ni la contraseña inicial (prepa06, epo6).');
                }
            },
        ];
    }

    /**
     * Estado de las contraseñas (nunca la contraseña en sí).
     * Roles: borrada = sin contraseña; bloqueada = la persona pulsó "olvidé mi contraseña".
     * Orientadores: propia (personal) | general (usa la del rol) | borrada; bloqueada igual que en los roles.
     */
    public function index(Request $request): JsonResponse|Response
    {
        $datos = self::datos($request->user()->turnoLimitado());

        // Marca de versión: Control Escolar consulta esto cada pocos segundos para ver quién pulsó "¿Olvidaste tu contraseña?".
        // Si nada cambió se responde "sin cambios" (304) y la pantalla no se vuelve a dibujar.
        $etag = self::etag($datos);

        if (in_array($request->header('If-None-Match'), [$etag, 'W/' . $etag], true)) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()->json($datos)->header('ETag', $etag);
    }

    /** Marca de versión de las contraseñas (la pantalla la guarda para que la primera consulta responda "sin cambios"). */
    public static function etag(array $datos): string
    {
        return '"' . md5(json_encode($datos)) . '"';
    }

    /**
     * Estado de las contraseñas: lo usan /api/sica/claves y el inicio de sesión de Control Escolar (así ya viene cargado).
     * Con $turno (Encargado de turno) solo salen el Director, el Subdirector y los orientadores que tienen algún grupo en ese turno;
     * sin $turno (Secretario Escolar) sale todo.
     */
    public static function datos(?string $turno = null): array
    {
        return [
            'ok' => true,
            'roles' => User::select('rol', 'password', 'olvido_at')
                ->whereIn('rol', $turno ? ['director', 'subdirector'] : ['director', 'subdirector', 'orientador', 'lector'])->get()
                ->map(fn ($u) => [
                    'rol'       => $u->rol,
                    'borrada'   => (string) $u->getAuthPassword() === '',
                    'bloqueada' => $u->olvido_at !== null,
                    'olvido_at' => $u->olvido_at ? (string) $u->olvido_at : null,
                ])
                ->values(),
            'orientadores' => Orientador::select('id', 'nombre', 'password', 'olvido_at')
                ->when($turno, fn ($q) => $q->whereIn('id', DB::table('grupos')->where('turno', $turno)->whereNotNull('orientador_id')->select('orientador_id')))
                ->orderBy('nombre')->get()
                ->map(fn ($o) => [
                    'id'        => (string) $o->id,
                    'nombre'    => $o->nombre,
                    'estado'    => $o->password === null ? 'general' : ($o->password === '' ? 'borrada' : 'propia'),
                    'bloqueada' => $o->olvido_at !== null,
                    'olvido_at' => $o->olvido_at ? (string) $o->olvido_at : null,
                ])
                ->values(),
        ];
    }

    /**
     * Quién puede cambiar qué contraseña:
     *  - Secretario Escolar: todas (incluidas las de los dos Encargados de turno).
     *  - Encargado de turno: solo Director, Subdirector y los orientadores que tienen grupo en SU turno.
     *    No cambia la del otro Encargado, ni la del Secretario, ni la suya, ni la general del rol Orientador.
     */
    private function rolPermitido(Request $request, string $rol): bool
    {
        return $request->user()->turnoLimitado() === null || in_array($rol, ['director', 'subdirector'], true);
    }

    private function orientadorPermitido(Request $request, int $orientadorId): bool
    {
        $turno = $request->user()->turnoLimitado();

        return $turno === null || DB::table('grupos')->where('orientador_id', $orientadorId)->where('turno', $turno)->exists();
    }

    private function sinPermiso(): JsonResponse
    {
        return response()->json(['ok' => false, 'mensaje' => 'Tu cuenta solo puede cambiar las contraseñas del Director, del Subdirector y de los orientadores de tu turno.'], 403);
    }

    /** Cambia la contraseña de la cuenta de un rol (o, el Secretario, la de un Encargado de turno con 'turno'). */
    public function rol(Request $request): JsonResponse
    {
        $d = $request->validate([
            'rol'             => ['required', Rule::in(self::ROLES)],
            'turno'           => ['nullable', Rule::in(['Matutino', 'Vespertino'])],
            'password'        => self::reglasClave(),
            'password_actual' => ['nullable', 'string', 'max:200'],
        ], self::MENSAJES);

        if (!$this->rolPermitido($request, $d['rol'])) {
            return $this->sinPermiso();
        }

        // 'control' sin turno = mi propia cuenta (el Secretario); 'control' con turno = la cuenta del Encargado de ese turno (solo el Secretario llega aquí)
        $esEncargado = $d['rol'] === 'control' && !empty($d['turno']);
        $propia = $d['rol'] === 'control' && !$esEncargado;
        $usuario = $esEncargado
            ? User::where('rol', 'control')->where('turno', $d['turno'])->first()
            : ($propia ? $request->user() : User::where('rol', $d['rol'])->first());

        // Si la cuenta oficial todavía no se había creado (por ejemplo, en un equipo donde no se corrió sica:crear-usuarios), se crea aquí
        // con la contraseña nueva que se está asignando, así el Secretario Escolar nunca se topa con "No existe la cuenta".
        $usuario ??= $this->crearCuentaOficial($d['rol'], $esEncargado ? $d['turno'] : null);

        if (!$usuario) {
            return response()->json(['ok' => false, 'mensaje' => 'No existe la cuenta de ese rol.'], 404);
        }

        // Para cambiar su propia contraseña, Control Escolar confirma primero la actual
        if ($propia && !Hash::check($d['password_actual'] ?? '', $usuario->getAuthPassword())) {
            return response()->json(['ok' => false, 'mensaje' => 'La contraseña actual no es correcta.'], 422);
        }

        if ($this->laUsaOtraCuenta($d['password'], $usuario->id)) {
            return response()->json(['ok' => false, 'mensaje' => 'Esa contraseña ya la usa otro rol. Elige una distinta.'], 422);
        }

        $usuario->password = $d['password'];   // el modelo la guarda cifrada
        $usuario->olvido_at = null;            // con una contraseña nueva, la cuenta vuelve a tener acceso
        $usuario->save();
        Cache::forget('sica.olvidos');

        // Cierra las sesiones abiertas de esa cuenta (en Control Escolar, menos la actual)
        DB::table('sessions')
            ->where('user_id', $usuario->id)
            ->when($propia, fn ($q) => $q->where('id', '!=', $request->session()->getId()))
            ->delete();

        return response()->json(['ok' => true]);
    }

    /** Crea (sin contraseña usable todavía) la cuenta oficial de un rol que falta; la contraseña se le asigna enseguida. */
    private function crearCuentaOficial(string $rol, ?string $turno): ?User
    {
        $cuenta = collect(UsuarioSeeder::CUENTAS)->first(fn ($c) => $c['rol'] === $rol && ($c['turno'] ?? null) === $turno);

        return $cuenta ? User::create($cuenta + ['password' => UsuarioSeeder::CLAVE_INICIAL]) : null;
    }

    /** Pone o cambia la contraseña propia de un orientador. */
    public function orientador(Request $request): JsonResponse
    {
        $d = $request->validate([
            'orientador_id' => ['required', 'integer', 'exists:orientadores,id'],
            'password'      => self::reglasClave(),
        ], self::MENSAJES);

        if (!$this->orientadorPermitido($request, (int) $d['orientador_id'])) {
            return $this->sinPermiso();
        }

        if ($this->laUsaOtraCuenta($d['password'], null)) {
            return response()->json(['ok' => false, 'mensaje' => 'Esa contraseña ya la usa un rol. Elige una distinta.'], 422);
        }

        $o = Orientador::findOrFail($d['orientador_id']);
        $o->password = $d['password'];
        $o->olvido_at = null;   // con una contraseña nueva, vuelve a tener acceso
        $o->save();
        Cache::forget('sica.olvidos');

        return response()->json(['ok' => true]);
    }

    /** Quita la contraseña personal: el orientador vuelve a entrar con la contraseña general del rol Orientador (y se desbloquea). */
    public function quitarOrientador(Request $request, Orientador $orientador): JsonResponse
    {
        if (!$this->orientadorPermitido($request, $orientador->id)) {
            return $this->sinPermiso();
        }

        $orientador->password = null;
        $orientador->olvido_at = null;
        $orientador->save();
        Cache::forget('sica.olvidos');

        return response()->json(['ok' => true]);
    }

    /**
     * Control Escolar borra la contraseña guardada de una cuenta (cuando alguien la olvidó).
     * Queda sin contraseña: nadie entra con esa cuenta hasta que Control Escolar genere una nueva.
     * Solo se borra la contraseña (y las sesiones de esa cuenta); no se toca ningún otro dato.
     * La de Control Escolar no se puede borrar desde aquí (se quedaría sin acceso): usa  php artisan sica:restablecer-claves
     */
    public function borrarRol(Request $request, string $rol): JsonResponse
    {
        if (!in_array($rol, ['director', 'subdirector', 'orientador'], true)) {
            return response()->json(['ok' => false, 'mensaje' => 'Esa cuenta no se puede borrar desde aquí.'], 422);
        }
        if (!$this->rolPermitido($request, $rol)) {
            return $this->sinPermiso();
        }

        // Se actualiza o borra directo (antes se buscaba la cuenta primero, lo que era una consulta más)
        DB::table('users')->where('rol', $rol)->update(['password' => '', 'remember_token' => null]);
        DB::table('sessions')->whereIn('user_id', DB::table('users')->where('rol', $rol)->select('id'))->delete();

        return response()->json(['ok' => true]);
    }

    /** Borra la contraseña de un orientador: no podrá entrar (ni con la general) hasta que le generen una nueva. */
    public function borrarOrientador(Request $request, Orientador $orientador): JsonResponse
    {
        if (!$this->orientadorPermitido($request, $orientador->id)) {
            return $this->sinPermiso();
        }

        DB::table('orientadores')->where('id', $orientador->id)->update(['password' => '']);

        return response()->json(['ok' => true]);
    }

    /**
     * Quita el bloqueo de "olvidé mi contraseña" SIN cambiar la contraseña
     * (por ejemplo, si alguien lo marcó por error o por broma). Si la contraseña está borrada, sigue sin entrar
     * hasta que se genere una nueva.
     */
    public function desbloquearRol(Request $request, string $rol): JsonResponse
    {
        if (!in_array($rol, ['director', 'subdirector', 'orientador'], true)) {
            return response()->json(['ok' => false, 'mensaje' => 'Esa cuenta no se bloquea.'], 422);
        }
        if (!$this->rolPermitido($request, $rol)) {
            return $this->sinPermiso();
        }

        DB::table('users')->where('rol', $rol)->update(['olvido_at' => null]);
        Cache::forget('sica.olvidos');

        return response()->json(['ok' => true]);
    }

    public function desbloquearOrientador(Request $request, Orientador $orientador): JsonResponse
    {
        if (!$this->orientadorPermitido($request, $orientador->id)) {
            return $this->sinPermiso();
        }

        DB::table('orientadores')->where('id', $orientador->id)->update(['olvido_at' => null]);
        Cache::forget('sica.olvidos');

        return response()->json(['ok' => true]);
    }

    /** ¿La contraseña nueva ya es la de otra cuenta de rol? (se compara con las contraseñas guardadas) */
    private function laUsaOtraCuenta(string $password, ?int $exceptoUserId): bool
    {
        // Solo se toman las cuentas que sí tienen contraseña: cada comparación tarda ~0.2 s, así que no se gasta en vano
        return User::when($exceptoUserId, fn ($q) => $q->where('id', '!=', $exceptoUserId))
            ->where('password', '!=', '')
            ->get(['id', 'password'])
            ->contains(fn ($u) => Hash::check($password, $u->getAuthPassword()));
    }
}
