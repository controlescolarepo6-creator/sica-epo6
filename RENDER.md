# Publicar SICA en Render

Render guarda tanto el sistema como la base de datos. No se necesita ningún otro servicio.

## Paso 1. Crear la base de datos
1. En Render pulsa **New +** y elige **Postgres**.
2. Ponle un nombre (por ejemplo `sica-epo6`) y elige la misma región que usará el servidor web.
3. Cuando esté lista, copia la **Internal Database URL** (la dirección de la base de datos).

## Paso 2. Crear el servidor web
1. Pulsa **New +** y elige **Web Service**.
2. Conecta este repositorio y en "Language" elige **Docker** (Render usa el archivo `Dockerfile`).

## Paso 3. Datos de configuración (Environment)
Agrega estas variables en el servidor web:

| Variable | Qué poner |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Una clave secreta (ver Paso 4) |
| `APP_URL` | La dirección de tu sitio, por ejemplo `https://sica-epo6.onrender.com` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | La **Internal Database URL** del Paso 1 |
| `SESSION_SECURE_COOKIE` | `true` |

## Paso 4. Crear la clave secreta (APP_KEY)
En tu computadora, dentro de la carpeta del proyecto, escribe:

    php artisan key:generate --show

Copia el resultado (empieza con `base64:`) y pégalo en `APP_KEY`.

## Paso 5. Listo
Al encender, el sistema crea solo las tablas y las cuentas que falten. No tienes que hacer nada más.
Entra a tu dirección de Render con la cuenta de Control Escolar (contraseña inicial `prepa06`) y cámbiala de inmediato.

## Respaldos (importante)
- El sistema hace **cada noche (2:00 a. m.) un respaldo completo y lo sube a tu Google Drive**. Configúralo una sola vez con la guía **RESPALDOS.md**. Con servidor de pago no necesitas nada más.
- Mientras no lo configures, usa el botón **Descargar respaldo ahora** (panel de Control Escolar) con frecuencia.

## Cosas que conviene saber
- **Plan gratis:** el sitio se "duerme" si nadie lo usa y tarda cerca de un minuto en despertar. Ábrelo un poco antes de la entrada. Dormido no puede hacer el respaldo de la noche por sí solo: por eso RESPALDOS.md explica un aviso externo gratuito que lo despierta cada noche.
- **Base de datos gratis:** caduca a los 30 días (después hay 14 días para pasarla a un plan de pago; si no, se borra con todos sus datos) y **Render no le hace ningún respaldo**. Para uso real de la escuela, usa una base de datos de pago: esas sí tienen recuperación de los últimos días. Aun así conserva los respaldos a Drive: son tu copia fuera de Render.
- **Servidor y base de datos de pago (lo recomendado):** el servidor se mantiene siempre encendido y la base de datos de pago tiene recuperación de los últimos días dentro de Render. Si se pone lento, sube a un plan mayor.
- **Celulares sin señal:** el escaneo se guarda en el teléfono y se envía solo cuando regresa la conexión.
- **Si sale "500 Server Error":** revisa los registros (Logs) en el panel de Render.
