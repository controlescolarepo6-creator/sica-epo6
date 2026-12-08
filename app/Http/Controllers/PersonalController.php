<?php

namespace App\Http\Controllers;

use App\Models\PersonalNoDocente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Personal no docente (intendencia, etc.). Lo administra Control Escolar:
 * el Encargado solo ve y cambia su turno; el Secretario Escolar, los dos.
 */
class PersonalController extends Controller
{
    private function turnoPermitido(Request $request, ?string $pedido): string
    {
        $limite = $request->user()->turnoLimitado();

        return $limite ?? ($pedido === 'Vespertino' ? 'Vespertino' : 'Matutino');
    }

    public function index(Request $request): JsonResponse
    {
        $limite = $request->user()->turnoLimitado();

        $lista = PersonalNoDocente::when($limite, fn ($q) => $q->where('turno', $limite))
            ->orderBy('nombre')->get(['id', 'nombre', 'turno'])
            ->map(fn ($p) => ['id' => (string) $p->id, 'nombre' => $p->nombre, 'turno' => $p->turno])->values();

        return response()->json(['ok' => true, 'personal' => $lista]);
    }

    /** Da de alta los nombres que falten (los que ya existen en ese turno no se repiten). */
    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'nombres'   => 'required|array|min:1|max:500',
            'nombres.*' => 'nullable|string|max:150',
            'turno'     => 'nullable|in:Matutino,Vespertino',
        ]);

        $turno = $this->turnoPermitido($request, $d['turno'] ?? null);
        $nuevos = 0;
        $existentes = 0;

        foreach ($d['nombres'] as $nombre) {
            $nombre = trim(preg_replace('/\s+/u', ' ', (string) $nombre));
            if ($nombre === '') {
                continue;
            }

            $p = PersonalNoDocente::firstOrCreate(['nombre' => $nombre, 'turno' => $turno]);
            $p->wasRecentlyCreated ? $nuevos++ : $existentes++;
        }

        return response()->json(['ok' => true, 'nuevos' => $nuevos, 'existentes' => $existentes]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $p = PersonalNoDocente::find($id);

        if ($p) {
            $limite = $request->user()->turnoLimitado();
            if ($limite !== null && $p->turno !== $limite) {
                return response()->json(['ok' => false, 'mensaje' => 'Tu cuenta solo puede cambiar el personal de su turno.'], 403);
            }
            $p->delete();
        }

        return response()->json(['ok' => true]);
    }
}
