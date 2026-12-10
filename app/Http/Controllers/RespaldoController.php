<?php

namespace App\Http\Controllers;

use App\Support\GoogleDrive;
use App\Support\Respaldo;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Respaldos de la base de datos: ver cómo salió el último, descargar uno nuevo al momento,
 * subirlo a Drive ahora y el aviso externo para el respaldo de cada noche.
 * Descargar y consultar: Secretario Escolar y Encargados (todos los usuarios de Control Escolar).
 */
class RespaldoController extends Controller
{
    public function estado(): JsonResponse
    {
        return response()->json([
            'ok'      => true,
            'ultimo'  => Respaldo::estado(),
            'drive'   => GoogleDrive::configurado(),
            'carpeta' => GoogleDrive::urlCarpeta(),
            'aviso'   => !empty(config('respaldo.token')),   // true = ya hay una clave para el respaldo nocturno externo
        ]);
    }

    /** Crea un respaldo nuevo en este momento y lo entrega como descarga (.json.gz) */
    public function descargar(): BinaryFileResponse|JsonResponse
    {
        try {
            $r = Respaldo::crear();
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'mensaje' => 'No se pudo crear el respaldo: ' . $e->getMessage()], 500);
        }

        return response()->download($r['ruta'], $r['nombre'], ['Content-Type' => 'application/gzip', 'Cache-Control' => 'no-store'])
            ->deleteFileAfterSend(true);
    }

    /** Hace ahora mismo el respaldo de la noche (se crea y se sube a Drive) */
    public function ahora(): JsonResponse
    {
        $e = Respaldo::nocturno(true);

        return response()->json(['ok' => !empty($e['ok']), 'ultimo' => $e, 'mensaje' => $e['error'] ?? null], !empty($e['ok']) ? 200 : 500);
    }

    /** Dirección secreta que visita un reloj externo cada noche (cron-job.org, UptimeRobot...). Sin la clave correcta no existe. */
    public function nocturno(string $token): JsonResponse
    {
        $clave = (string) config('respaldo.token');
        abort_unless($clave !== '' && hash_equals($clave, $token), 404);

        $e = Respaldo::nocturno(false);

        return response()->json([
            'ok'       => !empty($e['ok']),
            'omitido'  => !empty($e['omitido']),
            'drive'    => !empty($e['drive']),
            'mensaje'  => $e['error'] ?? null,
        ], !empty($e['ok']) ? 200 : 500);
    }
}
