# Respaldos de SICA

## Respaldo manual (siempre disponible)
En el panel de **Control Escolar** (Secretario Escolar y Encargados) hay una tarjeta **Respaldo de la base de datos**:

- **Descargar respaldo ahora**: baja a tu computadora un archivo `sica-respaldo-AAAAMMDD-HHMMSS.json.gz` con todos los datos (alumnos, asistencias, grupos, horarios, orientadores, cuentas, plantillas y personal).
- Guárdalo en un lugar privado (USB, disco externo, tu Drive personal). Contiene datos de alumnos y contraseñas ya cifradas.
- Hazlo con frecuencia (por ejemplo cada semana) y **siempre antes de borrar datos**.

## Respaldos de Render
Con la **base de datos de pago** de Render tienes además recuperación automática de los últimos días (según el plan) desde el panel de Render. La base **gratis** caduca a los 30 días y no tiene respaldos: no la uses para datos reales.

## Restaurar un respaldo descargado
En tu computadora con el proyecto, o en la consola (**Shell**) del servicio web en Render:

    php artisan sica:restaurar sica-respaldo-AAAAMMDD-HHMMSS.json.gz

Reemplaza **todos** los datos por los del respaldo (todo o nada; pide confirmación). Antes comprueba que el archivo esté completo. Para crear un respaldo desde la consola: `php artisan sica:respaldo`.

## Fin de ciclo escolar (borrar egresados)
En Control Escolar, tarjeta **Fin de ciclo escolar: borrar egresados**:
1. Se listan los grupos de 3.er grado (marcados). Desmarca los que no quieras borrar.
2. Pulsa **Descargar respaldo antes de borrar**. Sin un respaldo descargado en las últimas 24 horas, el sistema no borra nada.
3. Escribe `BORRAR EGRESADOS` y pulsa **Borrar egresados definitivamente**.

Se borran los alumnos y todas sus asistencias; sus QR dejan de funcionar porque el alumno ya no existe. Cada Encargado solo puede hacerlo con su turno; el Secretario Escolar, con los dos.
