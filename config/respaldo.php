<?php

/*
 * Respaldos de la base de datos (ver RESPALDOS.md).
 * Todo se configura con variables de entorno (en Render: Environment).
 */
return [
    // Clave secreta para que un reloj externo (cron-job.org, UptimeRobot...) pueda pedir el respaldo nocturno visitando
    // https://TU-SITIO/respaldo-nocturno/ESA-CLAVE . Si no se define, esa dirección no existe.
    'token' => env('RESPALDO_TOKEN'),

    // Cuántas copias se guardan en el servidor (en Render el disco se borra al reiniciar: la copia que vale está en Drive)
    'conservar_local' => (int) env('RESPALDO_CONSERVAR_LOCAL', 3),

    // Cuántas copias se dejan en Drive (una por noche: 30 = el último mes). Las más viejas se borran solas.
    'conservar_drive' => (int) env('RESPALDO_DRIVE_CONSERVAR', 30),

    // Google Drive: autorización de la cuenta dueña de la carpeta (ver RESPALDOS.md, paso a paso)
    'drive' => [
        'client_id'     => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_DRIVE_REFRESH_TOKEN'),
        'folder_id'     => env('GOOGLE_DRIVE_FOLDER_ID'),
    ],
];
