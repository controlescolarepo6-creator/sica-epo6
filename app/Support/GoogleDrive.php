<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sube los respaldos a una carpeta de Google Drive (sin instalar nada extra: usa la API de Drive directamente).
 * Se autoriza una sola vez con una cuenta de Google (token de actualización); los archivos quedan en el Drive de esa cuenta.
 */
class GoogleDrive
{
    public static function configurado(): bool
    {
        $c = config('respaldo.drive');

        return !empty($c['client_id']) && !empty($c['client_secret']) && !empty($c['refresh_token']) && !empty($c['folder_id']);
    }

    public static function urlCarpeta(): ?string
    {
        $id = config('respaldo.drive.folder_id');

        return $id ? 'https://drive.google.com/drive/folders/' . $id : null;
    }

    private static function tokenDeAcceso(): string
    {
        $c = config('respaldo.drive');
        $r = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
            'client_id'     => $c['client_id'],
            'client_secret' => $c['client_secret'],
            'refresh_token' => $c['refresh_token'],
            'grant_type'    => 'refresh_token',
        ]);

        if (!$r->successful() || !$r->json('access_token')) {
            $motivo = (string) ($r->json('error') ?? $r->status());
            $extra  = $motivo === 'invalid_grant'
                ? ' La autorización de Google venció o se revocó: genera un token nuevo (RESPALDOS.md, paso 3).'
                : '';

            throw new RuntimeException('Google no aceptó la autorización de Drive (' . $motivo . ').' . $extra);
        }

        return (string) $r->json('access_token');
    }

    /** Sube el archivo a la carpeta y deja solo las últimas copias. Devuelve ['id', 'enlace']. */
    public static function subir(string $ruta, string $nombre): array
    {
        $token = self::tokenDeAcceso();

        // 1) Se abre una subida y Google responde con la dirección donde mandar el archivo
        $inicio = Http::withToken($token)->timeout(60)
            ->withHeaders(['X-Upload-Content-Type' => 'application/gzip', 'X-Upload-Content-Length' => (string) filesize($ruta)])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&supportsAllDrives=true&fields=id,name', [
                'name'     => $nombre,
                'parents'  => [config('respaldo.drive.folder_id')],
                'mimeType' => 'application/gzip',
            ]);

        $destino = $inicio->header('Location');
        if (!$inicio->successful() || !$destino) {
            throw new RuntimeException('Drive no abrió la subida (' . $inicio->status() . '): ' . (string) ($inicio->json('error.message') ?? 'revisa el ID de la carpeta y que la cuenta tenga acceso.'));
        }

        // 2) Se manda el archivo
        $envio = Http::withToken($token)->timeout(280)
            ->withBody((string) file_get_contents($ruta), 'application/gzip')
            ->put($destino);

        if (!$envio->successful() || !$envio->json('id')) {
            throw new RuntimeException('Drive no recibió el archivo (' . $envio->status() . '): ' . (string) ($envio->json('error.message') ?? 'inténtalo de nuevo.'));
        }

        try {
            self::limpiar($token);
        } catch (\Throwable $e) {
            report($e);   // no poder borrar copias viejas no invalida la copia nueva
        }

        $id = (string) $envio->json('id');

        return ['id' => $id, 'enlace' => 'https://drive.google.com/file/d/' . $id . '/view'];
    }

    /** Borra de Drive las copias más viejas, dejando las últimas N */
    private static function limpiar(string $token): void
    {
        $conservar = max(1, (int) config('respaldo.conservar_drive', 30));
        $carpeta   = config('respaldo.drive.folder_id');

        $r = Http::withToken($token)->timeout(30)->get('https://www.googleapis.com/drive/v3/files', [
            'q'                         => "'" . $carpeta . "' in parents and trashed=false and name contains 'sica-respaldo-'",
            'orderBy'                   => 'createdTime desc',
            'pageSize'                  => 200,
            'fields'                    => 'files(id,name)',
            'supportsAllDrives'         => 'true',
            'includeItemsFromAllDrives' => 'true',
        ]);

        if (!$r->successful()) {
            return;
        }

        foreach (array_slice((array) $r->json('files', []), $conservar) as $f) {
            Http::withToken($token)->timeout(30)->delete('https://www.googleapis.com/drive/v3/files/' . $f['id'] . '?supportsAllDrives=true');
        }
    }
}
