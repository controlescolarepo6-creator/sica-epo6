# SICA-EPO6

Sistema de Identificacion y Control de Acceso (Laravel 12).
Se usa en una computadora con XAMPP (MySQL) o publicado en Render (Postgres). Para publicarlo en Render lee `RENDER.md`.

## Instalacion en XAMPP (Windows)
1. Copia esta carpeta a `C:\xampp\htdocs\sica-epo6`.
2. Abre el Panel de XAMPP y da **Start** en **MySQL**.
3. Haz doble clic en `instalar.bat` (crea el .env, la clave, la base de datos, las tablas y las cuentas).
4. Haz doble clic en `iniciar.bat` y se abre el sistema en http://127.0.0.1:8000
   (deja abierta la ventana negra mientras uses el sistema).

Requisitos: XAMPP con PHP 8.2 o mayor y Composer (https://getcomposer.org/download/) solo si falta la carpeta `vendor`.
En `C:\xampp\php\php.ini` deben estar activas (sin `;`): `extension=zip`, `extension=gd`, `extension=mbstring`, `extension=intl`, `extension=fileinfo`.

Cuentas iniciales: ver `database/seeders/UsuarioSeeder.php` (contrasena inicial `prepa06`; cambiala desde Control Escolar).
Si aparece "500 Server Error": pon `APP_DEBUG=true` en `.env` o revisa `storage/logs/laravel.log`.

## Arranque rápido
`iniciar.bat`, `iniciar-codespaces.sh` y `php rapido.php` ejecutan `php artisan sica:preparar`: configuración, rutas, pantallas y base de datos
en UN solo arranque de Laravel, y solo repiten lo que cambió (pantallas y rutas si se editaron sus archivos; `migrate` si hay migraciones nuevas
o cambió la base de datos). Con `--forzar` repite todo. Si editas `routes/` o `resources/views`, vuelve a abrir el sistema para que lo tome.

## Cambios al instante (computadoras y celulares)
Cada escaneo, guardado, borrado, plantilla subida o contraseña desbloqueada sube un contador (`storage/framework/pulso.json`).
Todos los equipos lo consultan unas 2 veces por segundo en `public/pulso.php` (no arranca Laravel ni usa la base de datos, responde en ~1 ms)
y en cuanto cambia descargan lo nuevo: los cambios se ven en menos de un segundo. Si `pulso.php` no responde, el sistema vuelve solo a las
consultas de siempre (cada 1.2 a 3.5 s). La carpeta `storage/framework` debe poder escribirse (ya lo está en XAMPP, Codespaces y Render).

## Plantillas de credencial (Word o PDF)
El diseño de la credencial es un archivo de Word (.docx) o un PDF: `FrenteMatutino.docx`, `FrenteVespertino.docx` y `Reverso.docx`
(carpeta `public/plantillas`). El sistema los lee y escribe encima nombre, CURP, grado, grupo, turno y el QR de cada alumno,
todo con la misma letra y el mismo tamaño.

**Cómo cambiar el diseño (paso a paso):**
1. Haz el diseño en Word y guárdalo como `.docx`, o expórtalo como PDF.
2. Entra a **Portal del Alumno > Plantilla Oficial de Credenciales** (solo Control Escolar) y elige el turno (Matutino / Vespertino).
3. En "Frente" o "Reverso" pulsa **Elegir archivo** y luego **Actualizar**. Queda guardado y vale para todos los equipos.

También puedes reemplazar los archivos de `public/plantillas`; esos se usan mientras no se suba uno nuevo.

**Reglas del frente:** debe tener un cuadro con el texto `QR` y las etiquetas `NOMBRE DEL ESTUDIANTE:`, `CURP:`, `GRADO:`, `GRUPO:`, `TURNO:`
(opcional: un cuadro con el texto `FOTOGRAFÍA`). Deja libre el espacio junto a las etiquetas: ahí escribe el sistema.
- **Si es PDF:** el texto debe poder seleccionarse (no una foto) y se usa solo la primera hoja.
- Si el nombre es muy largo, baja la letra de todos los datos juntos para que siempre queden del mismo tamaño.
- El nombre va debajo de su etiqueta; CURP, grado, grupo y turno van al frente (a la derecha de su etiqueta). Para que la letra salga lo más grande posible, deja espacio libre entre "GRADO:" y "GRUPO:" y no pongas el cuadro del QR junto a la CURP.
- El PDF de credenciales se descarga en tamaño Carta u Oficio, con las credenciales a tamaño real.
- Si el diseño usa elementos muy especiales (efectos, WordArt, formas rotadas) puede que no se dibujen igual: revisa la vista previa.

## Los 4 roles abiertos a la vez (mismo navegador)
Cada rol tiene su **propia sesión**: puedes tener Control Escolar, Orientador, Director y Subdirector abiertos al mismo tiempo, **una pestaña por rol**.
1. Abre una pestaña, elige el rol (Control Escolar sale primero en la lista) e inicia sesión. La dirección cambia a `/?rol=control` (o `orientador`, `director`, `subdirector`).
2. Para otro rol, abre **otra pestaña** en la dirección del sistema e inicia sesión con ese rol. La primera pestaña sigue abierta.
3. Recargar (F5) o «Recargar sistema» vuelve al mismo rol de esa pestaña. «Cerrar sesión» cierra solo el rol de esa pestaña.
Cómo funciona: `app/Http/Middleware/SesionPorRol.php` usa una cookie por rol (`sica_sesion_control`, ...). Solo elige qué sesión leer; el rol y los permisos reales
salen siempre de la cuenta guardada en esa sesión. Si abres dos pestañas con el MISMO rol comparten sesión (como antes).
En el mismo navegador solo cabe un Orientador a la vez (para dos orientadores a la vez usa otro navegador o una ventana de incógnito).

## Reporte de un solo alumno (Panel de Orientadores)
Si escribes un nombre en el **Buscador de Alumno**, «Descargar Excel / PDF» baja solo el historial de ese alumno (del período elegido: día, semana o mes;
sus faltas salen como «Sin registro»). Con el buscador vacío baja el grupo completo, como siempre.

## Límite de intentos al iniciar sesión
Se permiten **5 intentos fallidos por minuto** (por correo y equipo). Los primeros 4 fallos avisan cuántos intentos quedan; en el 5.º sale
el aviso de límite y el botón «Ingresar» queda bloqueado con una cuenta regresiva (ni con la contraseña correcta se entra mientras dura la espera).
Entrar bien reinicia la cuenta. En el rol **Orientador** cada nombre cuenta sus intentos por separado: los fallos de un orientador no bloquean a los demás
(aunque compartan el mismo correo y la misma red). Las cuentas bloqueadas por «olvidé mi contraseña» no gastan intentos.

## Si sale «No se pudo conectar con el servidor»
La página puede abrirse aunque el servidor esté apagado (el modo sin internet guarda una copia), pero al iniciar sesión necesita el servidor.
Revisa que la ventana negra de `iniciar.bat` (o de `php artisan serve`) siga abierta y sin errores; si se cerró, ábrela de nuevo y recarga con Ctrl+F5.
Ahora el aviso distingue entre «servidor apagado» y «tardó demasiado en responder». Se quitó el JIT de PHP (`opcache.jit`) de los arranques porque en Windows puede cerrar el servidor de golpe.
