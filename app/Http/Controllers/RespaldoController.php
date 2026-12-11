<?php

namespace App\Http\Controllers;

use App\Support\Respaldo;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Respaldos de la base de datos: ver cuándo se descargó el último y bajar uno nuevo al momento.
 * Pueden hacerlo el Secretario Escolar y los Encargados (todos los usuarios de Control Escolar).
 */
class RespaldoController extends Controller
{
    public function estado(): JsonResponse
    {
        return response()->json(['ok' => true, 'ultimo' => Respaldo::estado()]);
    }

    /** Crea un respaldo nuevo en este momento y lo entrega como descarga (.json.gz) */
    public function descargar(): BinaryFileResponse|JsonResponse
    {
        try {
            $r = Respaldo::crear();
            Respaldo::registrarDescarga($r);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'mensaje' => 'No se pudo crear el respaldo: ' . $e->getMessage()], 500);
        }

        return response()->download($r['ruta'], $r['nombre'], ['Content-Type' => 'application/gzip', 'Cache-Control' => 'no-store'])
            ->deleteFileAfterSend(true);
    }
}
