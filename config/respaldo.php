<?php

/*
 * Respaldos de la base de datos (ver RESPALDOS.md).
 */
return [
    // Cuántas copias manuales se dejan guardadas en el servidor (en Render el disco se borra al reiniciar:
    // la copia que vale es la que se descarga con el botón «Descargar respaldo ahora»)
    'conservar_local' => (int) env('RESPALDO_CONSERVAR_LOCAL', 3),
];
