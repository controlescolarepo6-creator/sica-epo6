# SICA-EPO6 en modo local (mientras Render está apagado)

## En Codespaces (un solo comando)
1. Abre el repositorio en Codespaces y, en la terminal, escribe:

       bash iniciar-local.sh

   La primera vez tarda 1-2 minutos (instala dependencias, crea la base de datos y las cuentas).
2. Al final aparece un **LINK** (`https://...-8000.app.github.dev`). Cópialo y ábrelo en la computadora y en el celular.
3. Deja la terminal abierta. Para apagar: `Ctrl+C`. Para volver a encender: el mismo comando (ya no tarda).

- La pestaña **Puertos** debe mostrar el 8000 como **Público**. El script lo intenta poner solo; si no, clic derecho en el puerto > Visibilidad > Público.
- Cuentas iniciales: `control.escolar@epo6.edu.mx` / `prepa06` (cámbiala al entrar).
- La base de datos es un archivo (`database/sica.sqlite`): altas, escaneos, listas y plantillas se guardan ahí y se ven al instante en todos los equipos conectados al mismo link.
- Los datos que tenías en Render/Neon NO pasan solos: vuelve a subir tus listas una vez.
  (Si prefieres seguir con la base de Neon, pon `DB_CONNECTION=pgsql` y `DB_URL=...` en `.env` ANTES de ejecutar el script; el script no toca un `.env` que ya exista.)

## Cosas que conviene saber
- **Codespaces se apaga solo** tras ~30 min sin actividad en el navegador. Mantén la pestaña de Codespaces abierta, y en GitHub > Settings > Codespaces puedes subir el "idle timeout". Si se apaga, reabre el Codespace y ejecuta otra vez `bash iniciar-local.sh` (el link es el mismo).
- **Respalda la base de datos** descargando `database/sica.sqlite` (clic derecho > Download). Si borras el Codespace, se pierde.
- **La cámara del celular exige https.** El link de Codespaces ya es https, por eso funciona. Con `http://IP-de-tu-PC:8000` (WiFi) la página abre, pero la cámara no.
- Si una pantalla se ve sin estilos o con una versión vieja: es la copia del "modo sin internet". Pulsa `Ctrl+F5` (computadora) o borra los datos del sitio (celular) una vez.

## En tu propia computadora
- Con XAMPP: `instalar.bat` y `iniciar.bat` como siempre (http://127.0.0.1:8000).
- Para que el celular escanee desde cualquier lugar necesitas un link https: con la computadora encendida puedes usar un túnel, por ejemplo `cloudflared tunnel --url http://localhost:8000`, que entrega un link `https://...trycloudflare.com`.
