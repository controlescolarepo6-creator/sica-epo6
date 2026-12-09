<?php

namespace App\Http\Middleware;

use App\Models\Permiso;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarPermisoSica
{
    /** Acciones que solo puede hacer Control Escolar (lo decide el servidor, no el navegador). */
    private const SOLO_CONTROL = ['guardar_permisos', 'guardar_orientadores', 'eliminar_orientador', 'eliminar_alumno', 'eliminar_lista_grupo', 'eliminar_listas_grupos'];

    /** Acciones que además de ser de Control Escolar son del plantel completo: solo el Secretario Escolar (no un Encargado de turno). */
    private const SOLO_SECRETARIO = ['guardar_permisos', 'eliminar_orientador'];   // guardar_orientadores NO va aquí: el Encargado cambia grupos y horarios de su turno (el controlador filtra por turno)

    /** Acciones que puede hacer cualquier rol que tenga permiso de "editar". */
    private const ACCIONES_EDITAR = ['registrar_asistencia', 'registrar_asistencias'];

    /** Permiso que tiene cada rol mientras Control Escolar no lo cambie. */
    private const PERMISO_DEFAULT = [
        'orientador'  => 'editar',
        'lector'      => 'editar',
        'director'    => 'ver',
        'subdirector' => 'ver',
    ];

    /**
     * Cómo se usa en las rutas:
     *   ->middleware('sica:control')  Control Escolar (Secretario Escolar y Encargados de turno)
     *   ->middleware('sica:secretario')  solo el Secretario Escolar (ve los dos turnos)
     *   ->middleware('sica:sync')     según la acción y el permiso del rol
     */
    public function handle(Request $request, Closure $next, string $modo = 'control'): Response
    {
        $usuario = $request->user();

        if (!$usuario) {
            return $this->denegar('Inicia sesión para continuar.', 401);
        }

        // Control Escolar puede hacer todo; el Encargado de un turno, solo lo de su turno (el controlador filtra los datos)
        if ($usuario->rol === 'control') {
            if ($usuario->turnoLimitado() !== null
                && ($modo === 'secretario' || in_array((string) $request->input('accion'), self::SOLO_SECRETARIO, true))) {
                return $this->denegar('Solo el Secretario Escolar puede hacer esto.');
            }

            return $next($request);
        }

        if ($modo === 'secretario') {
            return $this->denegar('Solo el Secretario Escolar puede hacer esto.');
        }

        if ($modo === 'control') {
            return $this->denegar('Solo Control Escolar puede hacer esto.');
        }

        $accion = (string) $request->input('accion');

        if ($accion === 'guardar_todo') {
            return $this->denegar('No tienes permiso para guardar cambios. Solo Control Escolar puede hacerlo.');
        }

        if (in_array($accion, self::SOLO_CONTROL, true)) {
            return $this->denegar('Solo Control Escolar puede hacer esto.');
        }

        // Solo se permiten las acciones conocidas; cualquier otra se rechaza
        if (!in_array($accion, self::ACCIONES_EDITAR, true)) {
            return $this->denegar('Acción no permitida.');
        }

        // El orientador y el Lector Fijo siempre pueden escanear y descargar listas (ya no se configura en Permisos y Roles):
        // así un permiso 'ver' antiguo guardado en la base de datos no le impide registrar.
        $tipo = in_array($usuario->rol, ['orientador', 'lector'], true)
            ? 'editar'
            : (Permiso::where('rol', $usuario->rol)->value('tipo') ?? (self::PERMISO_DEFAULT[$usuario->rol] ?? 'ver'));

        if ($tipo !== 'editar') {
            return $this->denegar('Tu rol solo tiene permiso de visualización.');
        }

        return $next($request);
    }

    private function denegar(string $mensaje, int $codigo = 403): Response
    {
        return response()->json(['ok' => false, 'mensaje' => $mensaje], $codigo);
    }
}
