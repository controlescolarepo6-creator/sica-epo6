<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClavesController;
use App\Http\Controllers\ControlEscolarController;
use App\Http\Controllers\PaginasController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\RespaldoController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// ===== Públicas (no necesitan iniciar sesión) =====

// Pantalla de inicio y de inicio de sesión del sistema SICA
Route::get('/', [PaginasController::class, 'inicio']);

Route::get('/login', [PaginasController::class, 'login'])->name('login');

// Aviso externo para el respaldo de cada noche (cron-job.org, UptimeRobot...): solo existe con la clave secreta RESPALDO_TOKEN
Route::get('/respaldo-nocturno/{token}', [RespaldoController::class, 'nocturno'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class])
    ->middleware('throttle:10,1')
    ->name('sica.respaldo.nocturno');

// Inicio y cierre de sesión
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('auth.login');
// "Olvidé mi contraseña": no necesita haber iniciado sesión (cualquiera podría usarla),
// por eso tiene un límite de 5 veces por minuto. Al no usar sesión, el sistema trabaja menos en cada petición.
Route::post('/auth/olvide', [AuthController::class, 'olvide'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class])
    ->middleware(['throttle:5,1,olvide', 'pulso:c'])   // pulso:c = el aviso le llega a Control Escolar al instante
    ->name('auth.olvide');
// Aviso para Control Escolar en la pantalla de inicio: quién pidió una contraseña nueva (burbuja y sonido). No necesita sesión, igual que /auth/olvide.
Route::get('/api/sica/olvidos', [AuthController::class, 'olvidos'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class])
    ->middleware('throttle:600,1,olvidos')
    ->name('sica.olvidos');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

// Solo nombres de orientadores, para llenar la lista del inicio de sesión.
// No incluye alumnos, CURP ni asistencias.
Route::get('/api/sica/orientadores', [PaginasController::class, 'orientadores'])->middleware('throttle:30,1')->name('sica.orientadores');

// Plantilla oficial guardada en el sistema (como imagen, igual que las de public/img)
Route::get('/plantilla-oficial/{turno}/{lado}', [ControlEscolarController::class, 'verPlantillaOficial'])
    ->name('sica.plantilla.ver');

// ===== Requieren haber iniciado sesión =====
Route::middleware('auth')->group(function () {

    Route::get('/lector-fijo', [PaginasController::class, 'lector'])->name('lector');

    Route::get('/control-escolar', [PaginasController::class, 'controlEscolar'])->name('control.escolar');

    // Todos los datos del sistema (los descargan computadoras y teléfonos)
    Route::get('/api/sica/estado', [ControlEscolarController::class, 'estado'])->name('sica.estado');

    // Guardado general de datos (del navegador al servidor) y escaneos del teléfono.
    // El sistema revisa el rol y el permiso según lo que se quiera hacer.
    Route::post('/api/sica/sync', [ControlEscolarController::class, 'sync'])
        ->middleware(['sica:sync', 'pulso:sync'])
        ->name('sica.sync');

    // Plantilla oficial de credenciales (frente y reverso): solo Control Escolar
    // (pulso:p = al subir o borrar, las demás computadoras y celulares ven la plantilla nueva al instante)
    Route::post('/api/sica/plantilla-oficial/{lado}', [ControlEscolarController::class, 'plantillaOficial'])
        ->whereIn('lado', ['frente', 'reverso'])
        ->middleware(['sica:control', 'pulso:p'])
        ->name('sica.plantilla');

    Route::get('/api/sica/plantilla-oficial/lista', [ControlEscolarController::class, 'listaPlantillasSubidas'])
        ->middleware('sica:control')
        ->name('sica.plantilla.lista');

    // Respaldos de la base de datos (Secretario Escolar y Encargados)
    Route::get('/api/sica/respaldo/estado', [RespaldoController::class, 'estado'])->middleware('sica:control')->name('sica.respaldo.estado');
    Route::get('/api/sica/respaldo/descargar', [RespaldoController::class, 'descargar'])->middleware(['sica:control', 'throttle:6,1'])->name('sica.respaldo.descargar');
    Route::post('/api/sica/respaldo/ahora', [RespaldoController::class, 'ahora'])->middleware(['sica:control', 'throttle:6,1'])->name('sica.respaldo.ahora');
    // Fin de ciclo escolar: borrar definitivamente a los egresados (con respaldo previo)
    Route::post('/api/sica/ciclo/cerrar', [ControlEscolarController::class, 'cerrarCiclo'])->middleware(['sica:control', 'throttle:6,1', 'pulso:e'])->name('sica.ciclo.cerrar');

    // Lista de plantillas subidas por lado: verlas, ponerlas en uso o quitarlas
    Route::get('/api/sica/plantilla-oficial/{turno}/{lado}/lib/{id}', [ControlEscolarController::class, 'verLibreria'])
        ->where('id', '[A-Za-z0-9]+')
        ->middleware('sica:control')
        ->name('sica.plantilla.lib.ver');

    Route::post('/api/sica/plantilla-oficial/{turno}/{lado}/usar', [ControlEscolarController::class, 'usarPlantilla'])
        ->middleware(['sica:control', 'pulso:p'])
        ->name('sica.plantilla.usar');

    Route::delete('/api/sica/plantilla-oficial/{turno}/{lado}/lib/{id}', [ControlEscolarController::class, 'eliminarDeLibreria'])
        ->where('id', '[A-Za-z0-9]+')
        ->middleware(['sica:control', 'pulso:p'])
        ->name('sica.plantilla.lib.borrar');

    Route::delete('/api/sica/plantilla-oficial/{turno}/{lado}', [ControlEscolarController::class, 'borrarPlantillaOficial'])
        ->middleware(['sica:control', 'pulso:p'])
        ->name('sica.plantilla.borrar');

    // Borra PARA SIEMPRE el archivo de Word anterior (el original de public/plantillas) cuando ya se usa uno nuevo
    Route::delete('/api/sica/plantilla-oficial/{turno}/{lado}/anterior', [ControlEscolarController::class, 'eliminarPlantillaAnterior'])
        ->middleware(['sica:control', 'pulso:p'])
        ->name('sica.plantilla.anterior');

    // Personal no docente (intendencia): Control Escolar sube la lista (nombre y CURP) para sus credenciales y ve sus reportes de asistencia.
    // El Encargado solo ve y cambia su turno; el Secretario Escolar, los dos.
    Route::middleware('sica:control')->prefix('/api/sica/personal')->group(function () {
        Route::get('/', [PersonalController::class, 'index'])->name('sica.personal');
        Route::get('/reporte', [PersonalController::class, 'reporte'])->middleware('throttle:120,1,personal-reporte')->name('sica.personal.reporte');
        Route::post('/', [PersonalController::class, 'store'])->middleware('throttle:60,1,personal')->name('sica.personal.guardar');
        Route::put('/{id}', [PersonalController::class, 'update'])->whereNumber('id')->middleware('throttle:60,1,personal')->name('sica.personal.editar');
        Route::get('/horario', [PersonalController::class, 'horario'])->middleware('throttle:120,1,personal-horario')->name('sica.personal.horario');
        Route::put('/horario', [PersonalController::class, 'guardarHorario'])->middleware('throttle:30,1,personal-horario-guardar')->name('sica.personal.horario.guardar');
        Route::put('/apellidos', [PersonalController::class, 'acomodar'])->middleware('throttle:10,1,personal-acomodar')->name('sica.personal.acomodar');
        Route::delete('/', [PersonalController::class, 'destroyAll'])->middleware('throttle:10,1,personal-borrar-todos')->name('sica.personal.borrar.todos');
        Route::delete('/{id}', [PersonalController::class, 'destroy'])->whereNumber('id')->middleware('throttle:60,1,personal')->name('sica.personal.borrar');
    });

    // Contraseñas: Control Escolar. El Secretario Escolar cambia todas (también las de los Encargados); cada Encargado solo las del Director,
    // el Subdirector y los orientadores de su turno (lo revisa ClavesController).
    // La pantalla revisa el estado cada ~2.5 segundos: antes compartía el límite de 20 por minuto con las demás acciones,
    // se agotaba en medio minuto y entonces desbloquear o guardar fallaban o tardaban. Ahora cada cosa tiene su propio límite.
    Route::middleware('sica:control')->prefix('/api/sica/claves')->group(function () {
        Route::get('/', [ClavesController::class, 'index'])->middleware('throttle:300,1,claves-leer')->name('sica.claves');

        Route::middleware(['throttle:90,1,claves', 'pulso:c'])->group(function () {
            Route::post('/rol', [ClavesController::class, 'rol'])->name('sica.claves.rol');
            Route::post('/orientador', [ClavesController::class, 'orientador'])->name('sica.claves.orientador');
            Route::delete('/rol/{rol}', [ClavesController::class, 'borrarRol'])->name('sica.claves.borrar.rol');
            Route::post('/orientador/{orientador}/borrar', [ClavesController::class, 'borrarOrientador'])->name('sica.claves.borrar.orientador');
            Route::post('/rol/{rol}/desbloquear', [ClavesController::class, 'desbloquearRol'])->name('sica.claves.desbloquear.rol');
            Route::post('/orientador/{orientador}/desbloquear', [ClavesController::class, 'desbloquearOrientador'])->name('sica.claves.desbloquear.orientador');
            Route::delete('/orientador/{orientador}', [ClavesController::class, 'quitarOrientador'])->name('sica.claves.quitar');
        });
    });
});
