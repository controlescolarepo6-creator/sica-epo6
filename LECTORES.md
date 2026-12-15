# Lectores Zebra DS9308 (4 estaciones de entrada)

El sistema ya sabe recibir lo que "escribe" un lector USB (modo teclado). No hay que instalar nada en las computadoras.
Cada lectura se procesa sola: el sistema busca al alumno, ve su turno y su grupo, y registra **Entrada** o **Salida** según el horario del grupo
(si el grupo no tiene horario, usa el normal de su turno: Matutino 7:10–14:00, Vespertino 13:10–20:00).

## Configurar cada lector (igual en los 4)
1. Conecta el cable USB **directo a la computadora** (no a un concentrador sin corriente propia). Suenan 3 tonos al encender.
2. Con el instructivo en mano, en **STEP 2 – USB**, escanea el código **USB KEYBOARD (HID)**. Suena alto-bajo-alto-bajo si funcionó.
3. En **SET DEFAULTS / ENTER KEY**, escanea **ADD AN ENTER KEY (Carriage Return/Line Feed)**. Así cada lectura termina con Enter.
4. **No** escanees "Add a Tab key" ni "IBM"/"RS-232"/"OPOS".
5. Si algo se desconfigura: escanea **RETURN TO FACTORY DEFAULTS** y repite los pasos 2 y 3.

## Probar el lector (antes de usar el sistema)
Abre el Bloc de notas, escanea una credencial: debe escribirse el código (por ejemplo `SICA1A2B3C4D5E6F7A8B`) y saltar a la línea siguiente.

## Usarlo en el sistema
1. En cada computadora abre el sistema y entra con la cuenta **Lector Fijo**.
2. Deja el modo **Automático** (no pulses Entrada ni Salida).
3. Junto al modo debe decir **[ Automático (lector USB listo) ]**. Si dice «lector USB en pausa», haz clic en un espacio vacío de la pantalla.
4. Mantén esa ventana **al frente** y la pantalla encendida (desactiva el reposo de la computadora).
5. Pasa la credencial: aparece una tarjeta con el nombre, el grupo y si fue Entrada, Salida o Retardo.

## Qué hace cada código del instructivo
- **USB KEYBOARD (HID):** el lector se comporta como un teclado. Es lo que necesita el sistema.
- **ADD AN ENTER KEY:** hace que el lector pulse Enter al terminar cada lectura. Es un "fin de lectura" extra; el sistema también la reconoce sin él.
- **RETURN TO FACTORY DEFAULTS:** borra toda la configuración del lector. Solo para empezar de nuevo.
- IBM, RS-232, OPOS, Nixdorf, Fujitsu, Tab key, Caps Lock: otros equipos o usos. No se escanean.

## Apagar los lectores
No tienen botón de encendido: se alimentan por el cable USB. Se apagan al apagar o desconectar la computadora (con la computadora encendida, el lector queda en espera con su luz verde). No hace falta apagarlos entre turnos.

## Notas
- Un lector por computadora. Las 4 estaciones pueden usar la misma cuenta a la vez; todas comparten los registros.
- Si falla el internet, cada estación sigue registrando y sube los registros al volver la conexión.
- Teclado: la computadora debe tener el idioma de teclado normal (Español o Inglés). Las credenciales usan solo letras y números.
