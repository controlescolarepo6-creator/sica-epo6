<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Una sesión por rol: permite tener abiertos Control Escolar, Orientador, Director y Subdirector AL MISMO TIEMPO
 * en el mismo navegador (una pestaña por rol; el Lector Fijo también tiene la suya).
 *
 * Antes, Laravel guardaba UNA sola cookie de sesión por navegador: al entrar con otro rol se cerraba el anterior.
 * Ahora cada rol usa su propia cookie ("sica_sesion_control", "sica_sesion_orientador"...). La pestaña dice a qué rol
 * pertenece con el encabezado X-Sica-Rol (en cada petición) o con ?rol=... (al abrir la página).
 *
 * OJO de seguridad: esto SOLO elige qué cookie leer. El rol real y los permisos salen siempre del usuario guardado
 * en esa sesión del servidor (VerificarPermisoSica usa $request->user()->rol), nunca del encabezado.
 *
 * Debe ir ANTES de StartSession (se agrega al inicio del grupo "web" en bootstrap/app.php).
 */
class SesionPorRol
{
    public const ROLES = ['control', 'orientador', 'director', 'subdirector', 'lector'];

    public function handle(Request $request, Closure $next): Response
    {
        $rol = self::rolDe($request);

        if ($rol !== null) {
            config(['session.cookie' => 'sica_sesion_' . $rol]);
        }

        return $next($request);
    }

    /** Rol que pide la pestaña (solo uno de los 5 válidos) o null si no dice ninguno. */
    public static function rolDe(Request $request): ?string
    {
        $rol = $request->header('X-Sica-Rol') ?: $request->query('rol');

        return is_string($rol) && in_array($rol, self::ROLES, true) ? $rol : null;
    }
}
