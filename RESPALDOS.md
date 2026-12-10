# Respaldos de SICA (todo en Render)

Qué hace el sistema:

- **Cada noche a las 2:00 a. m.** guarda una copia completa de la base de datos (alumnos, asistencias, grupos, horarios, orientadores, cuentas, plantillas, personal) en una carpeta de **tu Google Drive**. Se conservan las últimas 30 copias; las más viejas se borran solas.
- En el panel de **Control Escolar** (Secretario Escolar y Encargados) hay una tarjeta **Respaldos**: muestra cómo salió el último, permite **descargar un respaldo ahora** y **subirlo a Drive ahora**.
- Los respaldos son archivos `.json.gz`. Contienen contraseñas ya cifradas y datos de alumnos: guárdalos en un lugar privado.

> Con la base de datos **de pago** de Render ya tienes recuperación de los últimos días dentro de Render. Estos respaldos a Drive son tu segunda copia, **fuera de Render**, y la que te permite guardar un mes completo y restaurar en otro lugar si hace falta.

## Paso 1. Carpeta en Drive
1. En tu Google Drive crea una carpeta, por ejemplo `Respaldos SICA`.
2. Ábrela. En la dirección del navegador, lo que va después de `folders/` es el **ID de la carpeta** (`https://drive.google.com/drive/folders/ESTE-ES-EL-ID`). Cópialo.

## Paso 2. Permiso de Google (una sola vez)
1. Entra a https://console.cloud.google.com con la cuenta dueña de la carpeta y crea un proyecto (`sica-respaldos`).
2. **APIs y servicios > Biblioteca**: busca **Google Drive API** y pulsa **Habilitar**.
3. **APIs y servicios > Pantalla de consentimiento de OAuth**:
   - Si la cuenta es de un dominio escolar de Google Workspace, elige **Interno**. Es lo mejor: el permiso no caduca.
   - Si es una cuenta personal (gmail), elige **Externo**, llena los datos mínimos y, al terminar, pulsa **Publicar aplicación** (estado "En producción"). **Si la dejas en "Pruebas", Google borra el permiso a los 7 días y los respaldos dejan de subir.**
4. **Credenciales > Crear credenciales > ID de cliente de OAuth**, tipo **Aplicación web**. En "URI de redireccionamiento autorizados" agrega: `https://developers.google.com/oauthplayground`. Guarda y copia el **ID de cliente** y el **Secreto del cliente**.

## Paso 3. Obtener el token de actualización
1. Abre https://developers.google.com/oauthplayground
2. Arriba a la derecha pulsa el engrane ⚙ y marca **Use your own OAuth credentials**; pega tu ID de cliente y tu secreto.
3. A la izquierda, en "Input your own scopes" escribe `https://www.googleapis.com/auth/drive` (no uses `drive.file`: con ese permiso Google no deja escribir en una carpeta que creaste tú) y pulsa **Authorize APIs**. Entra con la cuenta dueña de la carpeta y acepta. Si Google avisa que la app no está verificada, es normal (la creaste tú): "Configuración avanzada" > continuar.
4. Pulsa **Exchange authorization code for tokens** y copia el **Refresh token**.

## Paso 4. Variables en Render (Environment)
| Variable | Valor |
|---|---|
| `GOOGLE_DRIVE_CLIENT_ID` | ID de cliente (Paso 2) |
| `GOOGLE_DRIVE_CLIENT_SECRET` | Secreto del cliente (Paso 2) |
| `GOOGLE_DRIVE_REFRESH_TOKEN` | Refresh token (Paso 3) |
| `GOOGLE_DRIVE_FOLDER_ID` | ID de la carpeta (Paso 1) |
| `RESPALDO_TOKEN` | *Opcional.* Solo se usa con el aviso externo del Paso 5 (plan gratis). Con servidor de pago déjala vacía. |

Guarda; Render vuelve a desplegar. Entra a Control Escolar y pulsa **Respaldar en Drive ahora**: debe aparecer un archivo `sica-respaldo-…json.gz` en tu carpeta.

## Paso 5. Que se haga solo cada noche
**Con servidor de pago (siempre encendido): no tienes que hacer nada.** El propio servidor hace el respaldo todos los días a las 2:00 a. m. (hora de México) y lo sube a Drive. Para confirmarlo, al día siguiente revisa que haya un archivo nuevo en la carpeta, o mira la tarjeta **Respaldos** en Control Escolar.

*Solo si algún día usas un servidor gratis* (que se "duerme"): crea una tarea gratis en https://cron-job.org que visite cada noche `https://TU-SITIO.onrender.com/respaldo-nocturno/TU-RESPALDO_TOKEN`. Si ya hay un respaldo de las últimas 20 horas, el sistema no hace otro, así que repetirlo no causa problema.

## Restaurar un respaldo
Descarga el archivo desde Drive y, en la consola de Render (**Shell** del servicio web) o en tu computadora con el proyecto:

    php artisan sica:restaurar sica-respaldo-AAAAMMDD-HHMMSS.json.gz

Reemplaza **todos** los datos por los del respaldo (todo o nada; pide confirmación). Primero comprueba que el archivo esté completo.

## Fin de ciclo escolar (borrar egresados)
En Control Escolar, tarjeta **Fin de ciclo escolar**:
1. Se listan los grupos de 3.er grado (marcados). Desmarca los que no quieras borrar.
2. Pulsa **Descargar respaldo antes de borrar** (si Drive está configurado, el sistema además sube uno a Drive por su cuenta).
3. Escribe `BORRAR EGRESADOS` y pulsa **Borrar egresados definitivamente**.

Se borran los alumnos y todas sus asistencias; sus QR dejan de funcionar porque el alumno ya no existe. Si Drive está configurado y el respaldo no se sube bien, **no se borra nada**. Cada Encargado solo puede hacerlo con su turno; el Secretario Escolar, con los dos.
