<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#800020">
<title>SICA-EPO6 | Sistema de Identificación y Control de Acceso</title>
<link rel="manifest" href="/manifest.webmanifest">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="SICA-EPO6">
<link rel="apple-touch-icon" href="{{ asset('img/logo6.png') }}">
<link rel="preload" as="image" href="{{ asset('img/logo6.png') }}">
{{-- Fondo: imagen ligera (WebP) con prioridad alta. En celular baja una versión de ~40 KB; en computadora, una de ~100 KB. El JPG queda de respaldo para navegadores viejos. Mientras baja se ve una miniatura borrosa que aparece al instante. --}}
<link rel="preload" as="image" href="{{ asset('img/epo6-movil.webp') }}" type="image/webp" media="(max-width: 820px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('img/epo6.webp') }}" type="image/webp" media="(min-width: 821px)" fetchpriority="high">
{{-- Librerías guardadas en public/vendor (sin depender de internet): así el sistema abre aunque no haya conexión --}}
<link href="{{ asset('vendor/bootstrap.min.css') }}" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
{{-- Todas las librerías empiezan a bajar YA, al mismo tiempo que la página (antes esperaban a que se mostrara y se bajaban por grupos). Usan las mismas direcciones (?v=21) que el cargador de más abajo, así que al pedirlas ya están listas. Las fuentes de iconos también. --}}
@foreach (['jszip.min.js', 'qrious.min.js', 'sica-docx.js', 'sica-compresion.js', 'chart.umd.min.js', 'html5-qrcode.min.js'] as $lib)
<link rel="preload" as="script" href="{{ asset('vendor/' . $lib) }}?v=21">
@endforeach
@foreach (['xlsx.full.min.js', 'jspdf.umd.min.js', 'jspdf.plugin.autotable.min.js', 'pdf.min.js', 'exceljs.min.js'] as $lib)
<link rel="preload" as="script" fetchpriority="low" href="{{ asset('vendor/' . $lib) }}?v=21">
@endforeach
<link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/fontawesome/webfonts/fa-solid-900.woff2') }}">
<link rel="prefetch" href="{{ asset('vendor/pdf.worker.min.js') }}">
<style>
/* Colores de los retardos: entrada = ámbar, salida = morado (distintos entre sí y del verde de asistencia y el gris de "sin registro") */
.bg-ret-ent{background:#dc3545 !important;color:#fff !important}
.bg-ret-sal{background:#a71d2a !important;color:#fff !important}
.txt-ret-ent{color:#dc3545;font-weight:700}
.txt-ret-sal{color:#a71d2a;font-weight:700}
.bg-sin-reg{background:#ffc107 !important;color:#212529 !important}
tr.fila-sin-reg>td{background:#fff3cd !important}
body{background:#f4f6f9;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;color:#333;margin:0}
/* Fondo epo6.jpg: public/img/epo6.jpg. Se ve a partir del inicio de sesión, con brillo y color originales. */
.bg-escuela{min-height:100vh;background-color:#757362 !important;background-position:center !important;background-size:cover !important;background-repeat:no-repeat !important;background-attachment:fixed !important;
 /* capas: 1) oscurecido leve, 2) foto, 3) miniatura borrosa de 32 px (la que se ve mientras la foto baja) */
 background-image:linear-gradient(rgba(0,0,0,.12),rgba(0,0,0,.12)),url("{{ asset('img/epo6.jpg') }}"),url("data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDABIMDRANCxIQDhAUExIVGywdGxgYGzYnKSAsQDlEQz85Pj1HUGZXR0thTT0+WXlaYWltcnNyRVV9hnxvhWZwcm7/2wBDARMUFBsXGzQdHTRuST5Jbm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm7/wAARCAAUACADASIAAhEBAxEB/8QAGAAAAwEBAAAAAAAAAAAAAAAAAAMEBgX/xAAnEAACAQQBAwIHAAAAAAAAAAABAgADBBESIhMhMSNRQWFxgZGh4f/EABYBAQEBAAAAAAAAAAAAAAAAAAIAA//EABgRAQEBAQEAAAAAAAAAAAAAAAIBACEx/9oADAMBAAIRAxEAPwCG3tqxuEFYdKk5BL/BfnNJReiMIayFQBz95w36pA2R8AYGYhrcbH03A+8EVPTqCP3aO7qW/QdeVQkYAXI/cz9SzYVgQxBY5y2OI94yz3pB15akg6kSiodyMUtu3kLkiFpXt1BDpqQ7ShXceHb8mEIlmc9GZsbMT9THDsP7CExW0m//2Q==") !important}
/* Si el navegador soporta WebP usa la imagen ligera; si no, ignora estas reglas y queda el JPG de arriba */
.bg-escuela{background-image:linear-gradient(rgba(0,0,0,.12),rgba(0,0,0,.12)),image-set(url("{{ asset('img/epo6.webp') }}") type("image/webp"),url("{{ asset('img/epo6.jpg') }}") type("image/jpeg")),url("data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDABIMDRANCxIQDhAUExIVGywdGxgYGzYnKSAsQDlEQz85Pj1HUGZXR0thTT0+WXlaYWltcnNyRVV9hnxvhWZwcm7/2wBDARMUFBsXGzQdHTRuST5Jbm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm7/wAARCAAUACADASIAAhEBAxEB/8QAGAAAAwEBAAAAAAAAAAAAAAAAAAMEBgX/xAAnEAACAQQBAwIHAAAAAAAAAAABAgADBBESIhMhMSNRQWFxgZGh4f/EABYBAQEBAAAAAAAAAAAAAAAAAAIAA//EABgRAQEBAQEAAAAAAAAAAAAAAAIBACEx/9oADAMBAAIRAxEAPwCG3tqxuEFYdKk5BL/BfnNJReiMIayFQBz95w36pA2R8AYGYhrcbH03A+8EVPTqCP3aO7qW/QdeVQkYAXI/cz9SzYVgQxBY5y2OI94yz3pB15akg6kSiodyMUtu3kLkiFpXt1BDpqQ7ShXceHb8mEIlmc9GZsbMT9THDsP7CExW0m//2Q==") !important}
@media (max-width:820px){.bg-escuela{background-image:linear-gradient(rgba(0,0,0,.12),rgba(0,0,0,.12)),image-set(url("{{ asset('img/epo6-movil.webp') }}") type("image/webp"),url("{{ asset('img/epo6.jpg') }}") type("image/jpeg")),url("data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDABIMDRANCxIQDhAUExIVGywdGxgYGzYnKSAsQDlEQz85Pj1HUGZXR0thTT0+WXlaYWltcnNyRVV9hnxvhWZwcm7/2wBDARMUFBsXGzQdHTRuST5Jbm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm7/wAARCAAUACADASIAAhEBAxEB/8QAGAAAAwEBAAAAAAAAAAAAAAAAAAMEBgX/xAAnEAACAQQBAwIHAAAAAAAAAAABAgADBBESIhMhMSNRQWFxgZGh4f/EABYBAQEBAAAAAAAAAAAAAAAAAAIAA//EABgRAQEBAQEAAAAAAAAAAAAAAAIBACEx/9oADAMBAAIRAxEAPwCG3tqxuEFYdKk5BL/BfnNJReiMIayFQBz95w36pA2R8AYGYhrcbH03A+8EVPTqCP3aO7qW/QdeVQkYAXI/cz9SzYVgQxBY5y2OI94yz3pB15akg6kSiodyMUtu3kLkiFpXt1BDpqQ7ShXceHb8mEIlmc9GZsbMT9THDsP7CExW0m//2Q==") !important}}
#input-clave::-ms-reveal,#input-clave::-ms-clear{display:none}
.bg-login{background:#fff !important;min-height:100vh}
.main-card{background:rgba(255,255,255,.95);border-radius:20px;box-shadow:0 20px 40px rgba(0,0,0,.3);border:1px solid rgba(128,0,32,.25)}
.login-card{background:rgba(255,255,255,.96);border-radius:20px;box-shadow:0 15px 40px rgba(0,0,0,.35);border:1px solid #e2e8f0}
.btn-vinotinto{background:#800020;color:#fff;font-weight:600;transition:.12s}
.casilla{display:inline-block;width:16px;height:16px;margin-right:8px;vertical-align:-3px;border:2px solid #adb5bd;border-radius:4px;background:#fff;position:relative;transition:.12s}
#requisitos-clave li.cumple .casilla{background:#198754;border-color:#198754}
#requisitos-clave li.cumple .casilla::after{content:"";position:absolute;left:3px;top:0;width:4px;height:8px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
.btn-vinotinto:hover{background:#600018;color:#fff}
.institution-logo{width:130px;height:130px;object-fit:contain}
.small-logo{width:75px;height:75px;object-fit:contain}
.cct-text{font-size:.9rem;color:#444;letter-spacing:.5px;font-weight:500}
.profile-card{border:2px solid #dee2e6;border-radius:12px;cursor:pointer;transition:.12s;background:#fff}
.profile-card.active{border-color:#800020;background:#fdf8f8}
.camera-box-ref{width:100%;max-width:320px;min-height:200px;background:#111;border-radius:10px;margin:0 auto;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;flex-direction:column}
.camera-box-ref video{width:100%}
.form-control,.form-select{border-radius:10px}
.form-label{font-weight:600;color:#2c3e50}
.bloqueado-permiso{opacity:.55;cursor:not-allowed !important}
.res-scan{min-height:24px;font-weight:600;font-size:.85rem}
.tarjeta-grado{cursor:pointer;transition:.2s}
.tarjeta-grado:hover{box-shadow:0 6px 16px rgba(0,0,0,.12)}
.tarjeta-grado.seleccionada{border:2px solid #800020 !important;background:#fdf8f8 !important}
.tarjeta-grado.grado-desactivado{opacity:.55;cursor:pointer}   /* se puede pasar directo a otro grado con un toque */
/* Tarjetas de grado: en columna y centradas (grado arriba y luego asistencias, retardo entrada y retardo salida, uno debajo del otro) */
#vista-sistema .btn.tarjeta-grado{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.25rem;text-align:center}
.preview-credencial{width:100%;max-width:340px;border:1px solid #dee2e6;border-radius:10px;background:#eee;display:block;margin:0 auto}
.preview-plantilla{height:240px;object-fit:contain;object-position:center;background:#fff}
/* Vista previa de la plantilla oficial: frente y reverso con el mismo alto y alineados arriba */
.slot-prev-plantilla{min-height:150px;display:flex;align-items:flex-start;justify-content:center}
.slot-prev-plantilla canvas.preview-credencial{max-width:100%;margin:0}
.badge-asignado{font-size:.85rem}
/* ===== Responsivo ===== */
@media (max-width:767.98px){
.form-control,.form-select{font-size:16px;min-height:46px} /* 16px evita que el iPhone haga zoom automático */
.main-card,.login-card{padding:1.5rem !important;border-radius:16px}
.institution-logo{width:90px;height:90px}
.small-logo{width:55px;height:55px}
h2.fw-bold{font-size:1.4rem}
#selector-pestanas-superior .profile-card{padding:.75rem !important}
#selector-pestanas-superior .profile-card i{font-size:1.1rem !important}
.camera-box-ref{max-width:100%}
}
@media (max-width:575.98px){
#vista-sistema .d-flex.justify-content-between.align-items-center.mb-2.flex-wrap.gap-2{flex-direction:column;align-items:flex-start !important;gap:.75rem !important}
#vista-sistema .d-flex.align-items-center.gap-2{width:100%;justify-content:space-between}
#panel-control .row.text-center.mb-4.g-3 > div{margin-bottom:.5rem}
.card.main-card{padding:1rem !important}
}
@media (max-width:400px){
.institution-logo{width:70px;height:70px}
h2.fw-bold{font-size:1.15rem}
}
canvas#grafica-asistencias{max-width:100%;height:auto !important}
/* Botones: texto siempre centrado y del mismo alto, sin importar el ancho de la ventana (pantalla dividida incluida) */
#vista-sistema .btn .fa,#vista-sistema .btn .fas,#vista-sistema .btn i{flex:0 0 auto}
/* Celular y pantalla dividida: el botón que va solo en su columna ocupa todo el ancho, con la misma letra que los demás */
@media (max-width:767.98px){
 .btn-cuenta{white-space:normal;text-align:left}
}
.grupo-botones{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
.grupo-botones .form-select{width:auto}
@media (max-width:991.98px){
 .cab-centrable{justify-content:center !important;text-align:center}
 .cab-centrable>*{justify-content:center}
 .grupo-botones{justify-content:center;width:100%}
 #stats-grados>div{flex:0 0 100%;max-width:100%}
 #panel-control .row.text-center>div{flex:0 0 100%;max-width:100%}
}
#panel-control .row.text-center>[class*="col-"]>div{height:100%}   /* tarjetas de arriba del mismo alto */
/* Tabla de asistencia: columnas de datos en una línea; el nombre puede bajar de renglón */
#bloque-tabla-orientador th,#bloque-tabla-orientador td{white-space:nowrap;vertical-align:middle}
#bloque-tabla-orientador td:nth-child(2){white-space:normal;min-width:170px}
#bloque-tabla-orientador td .badge{white-space:nowrap}
.ori-hor .input-group-text{padding:.25rem .5rem}
/* ===== Ajuste al ancho de la pantalla (teléfonos): nada se sale ni se corta a los lados ===== */
html,body{max-width:100%}
.main-card,.login-card,#vista-sistema{min-width:0;max-width:100%}
#vista-sistema img,#vista-sistema canvas,#vista-sistema video{max-width:100%}
@media (max-width:767.98px){
#vista-sistema .d-flex{min-width:0}
#vista-sistema .d-flex>*{min-width:0}
#vista-sistema h5.fw-bold{overflow-wrap:anywhere}
#vista-sistema .cct-text{overflow-wrap:anywhere}
#vista-sistema .d-flex.align-items-center.gap-2{flex-wrap:wrap}
#badge-rol-activo{white-space:normal;text-align:left;font-size:.85rem !important;max-width:100%;flex:1 1 100%;overflow-wrap:anywhere}
.btn-recargar-sistema{white-space:normal;flex:1 1 100%}
#sel-mi-grupo{max-width:100%;text-overflow:ellipsis}
#bloque-mi-grupo-orientador .badge{white-space:normal;text-align:left}
.table-responsive{max-width:100%;-webkit-overflow-scrolling:touch}
.row{margin-left:0;margin-right:0}
}
html{-webkit-text-size-adjust:100%}
body{padding-bottom:env(safe-area-inset-bottom)}
body{overflow-x:hidden}
/* ===== MODO TELÉFONO (orientador): solo escanear ===== */
/* Lector Fijo (cuenta de la entrada): solo el panel del Lector Fijo (modo Automático/Entrada/Salida y cámara); sin pestañas ni tabla de registros */
body.modo-lector-fijo #selector-pestanas-superior,
body.modo-lector-fijo #btn-regresar-panel,
body.modo-lector-fijo #lector-registros-control{display:none !important}
body.modo-lector-fijo .camera-box-ref{max-width:min(100%,560px);margin-left:auto;margin-right:auto}
body.modo-lector-fijo #res-cam-fija{font-size:1.25rem;min-height:48px}
/* CURP del personal no docente: una sola línea, letras parejas y columna con ancho fijo (antes se cortaba y se veía desalineada) */
.tabla-personal .col-curp-personal{width:1%;white-space:nowrap;text-align:center}
.tabla-personal td,.tabla-personal th{vertical-align:middle}
body.modo-movil #selector-pestanas-superior,
body.modo-movil #panel-orientador > *:not(#bloque-camara-orientador):not(#bloque-mi-grupo-orientador):not(#bloque-buscador-orientador):not(#bloque-tabla-orientador),
body.modo-movil #btn-regresar-panel{display:none !important}
body.modo-movil #vista-sistema{padding:.75rem !important}
body.modo-movil .camera-box-ref{max-width:100%;min-height:260px}
body.modo-movil #res-cam-orient{font-size:1.1rem;min-height:40px}
/* En el teléfono el orientador también ve su grupo y la lista de alumnos (cámara arriba, lista abajo) */
body.modo-movil #bloque-camara-orientador{margin-bottom:1rem !important}
body.modo-movil #bloque-buscador-orientador .col-md-3,
body.modo-movil #bloque-buscador-orientador .botones-descarga-reporte,
body.modo-movil #bloque-tabla-orientador > div:first-child .d-flex.gap-2{display:none !important}
body.modo-movil #bloque-tabla-orientador th:nth-child(1),body.modo-movil #bloque-tabla-orientador td:nth-child(1),
body.modo-movil #bloque-tabla-orientador th:nth-child(3),body.modo-movil #bloque-tabla-orientador td:nth-child(3),
body.modo-movil #bloque-tabla-orientador th:nth-child(4),body.modo-movil #bloque-tabla-orientador td:nth-child(4),
body.modo-movil #bloque-tabla-orientador th:nth-child(7),body.modo-movil #bloque-tabla-orientador td:nth-child(7),
body.modo-movil #bloque-tabla-orientador th:nth-child(9),body.modo-movil #bloque-tabla-orientador td:nth-child(9){display:none}
body.modo-movil #bloque-camara-orientador .btn{width:100%;margin-bottom:.5rem}
/* ---- Orientadores: lista desplegable ---- */
.ori-desplegable{border:1.5px solid #d9c3c8;border-radius:.75rem;background:#fff;overflow:hidden}
.ori-desplegable>summary{cursor:pointer;padding:.55rem .9rem;font-weight:600;color:#5a1020;list-style:none}
.ori-desplegable>summary::-webkit-details-marker{display:none}
.ori-desplegable>summary::after{content:"\25BE";float:right}
.ori-desplegable[open]>summary::after{content:"\25B4"}
.ori-desplegable[open]>summary{border-bottom:1px solid #eee}
.ori-lista{max-height:260px;overflow-y:auto}
.ori-item{display:flex;justify-content:space-between;align-items:center;gap:.75rem;padding:.5rem .9rem;border-bottom:1px solid #f1e6e8}
.ori-item:last-child{border-bottom:0}
.ori-actual{background:#fdf3f5}
/* ---- Contraseñas: botones de cuenta y ventana central ---- */
.btn-cuenta{border:1.5px solid #d9c3c8;background:#fff;color:#5a1020;border-radius:.3rem;padding:.4rem .9rem;font-size:.85rem;font-weight:600;display:inline-flex;align-items:center;gap:.45rem;cursor:pointer;transition:all .15s}
.btn-cuenta:hover{border-color:#800020;background:#fdf3f5}
.btn-cuenta.activa{background:#800020;border-color:#800020;color:#fff}
.btn-cuenta.alerta:not(.activa){border-color:#dc3545}
.btn-cuenta .etq{font-size:.68rem;font-weight:600;border-radius:999px;padding:.1rem .5rem;background:#e9ecef;color:#495057}
.btn-cuenta .etq.mal{background:#dc3545;color:#fff}
.btn-cuenta .etq.bien{background:#d1e7dd;color:#0f5132}
.btn-cuenta.activa .etq{background:rgba(255,255,255,.22);color:#fff}
.modal-cuenta{position:fixed;inset:0;z-index:2000;background:rgba(30,0,8,.62);display:flex;align-items:center;justify-content:center;padding:1rem}
.modal-cuenta.d-none{display:none!important}
.modal-cuenta-caja{background:#fff;border-radius:1.1rem;max-width:440px;width:100%;padding:2rem 1.6rem 1.6rem;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.4);border-top:6px solid #800020}
.modal-cuenta-icono{width:64px;height:64px;border-radius:50%;background:#fdf3f5;color:#800020;font-size:1.7rem;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.modal-cuenta-caja h5{font-weight:700;color:#800020}
.modal-cuenta-caja p{color:#444;font-size:.95rem}
.dd-ori{position:relative;display:inline-block}
.dd-menu{position:absolute;top:calc(100% + 6px);left:0;min-width:290px;max-height:260px;overflow:auto;background:#fff;border:1px solid #d9c3c8;border-radius:.8rem;box-shadow:0 10px 30px rgba(0,0,0,.18);z-index:30;padding:.35rem}
.dd-menu.d-none{display:none!important}
.dd-item{display:flex;width:100%;justify-content:space-between;align-items:center;gap:.6rem;border:0;background:transparent;text-align:left;padding:.45rem .6rem;border-radius:.5rem;font-size:.88rem;color:#333;cursor:pointer}
.dd-item:hover{background:#fdf3f5}
.dd-item .etq{font-size:.68rem;font-weight:600;border-radius:999px;padding:.1rem .5rem;background:#e9ecef;color:#495057}
.dd-item .etq.mal{background:#dc3545;color:#fff}
.dd-item .etq.bien{background:#d1e7dd;color:#0f5132}
.burbujas-claves{position:fixed;top:14px;right:14px;z-index:1900;display:flex;flex-direction:column;gap:10px;max-width:340px;width:calc(100% - 28px)}
.burbuja{position:relative;background:#800020;color:#fff;border-radius:1.1rem 1.1rem .3rem 1.1rem;padding:.8rem 2rem .8rem 1rem;box-shadow:0 8px 24px rgba(0,0,0,.3);font-size:.9rem;animation:burbujaEntra .15s ease-out}
.burbuja-x{position:absolute;top:4px;right:10px;border:0;background:transparent;color:#fff;font-size:1.3rem;line-height:1;cursor:pointer;opacity:.8}
.burbuja .burbuja-acciones{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.5rem}
.burbuja .burbuja-acciones .mt-2{margin-top:0!important}
.burbuja .burbuja-mudo{border:1px solid rgba(255,255,255,.7);background:transparent;color:#fff;border-radius:.3rem;font-size:.8rem;font-weight:600;padding:.2rem .6rem;cursor:pointer}
.burbuja .burbuja-mudo:hover{background:rgba(255,255,255,.15)}
.burbuja.silenciada{background:#5c1a2c}
/* Avisos de guardado (horarios y tolerancias): misma burbuja que las alertas de cuentas */
.burbuja.aviso-error{background:#b00020}
.burbuja.aviso-ok .aviso-ico{margin-right:.4rem}
/* Botón rojo con borde: siempre legible (antes se veía desvanecido) */
.btn-outline-danger{color:#b00020;border-color:#b00020;background:#fff;opacity:1}
.btn-outline-danger:hover,.btn-outline-danger:focus,.btn-outline-danger:focus-visible,.btn-outline-danger:active{color:#fff !important;background:#b00020 !important;border-color:#b00020 !important;opacity:1}
@keyframes burbujaEntra{from{opacity:0;transform:translateY(-12px) scale(.95)}to{opacity:1;transform:none}}
/* ===== ACCESIBILIDAD Y USABILIDAD =====
   Botones y campos más grandes (objetivo táctil de 44-48 px), letra legible, foco visible con teclado, buen contraste y avisos claros. */
.burbujas-claves{max-width:380px}
/* Botones blancos con borde (turno no elegido, Entrada/Salida): al pasar el mouse o enfocarlos el texto se volvía blanco sobre blanco y no se leía */
.btn-outline-dark.bg-white:hover,.btn-outline-dark.bg-white:focus,.btn-outline-dark.bg-white:focus-visible,.btn-outline-dark.bg-white:active{color:#212529 !important;background-color:#f3e3e7 !important;border-color:#800020 !important}
#vista-sistema .form-control,#vista-sistema .form-select,.main-card .form-control,.main-card .form-select,.login-card .form-control,.login-card .form-select{min-height:48px;font-size:1rem}
#vista-sistema .form-control-sm,#vista-sistema .form-select-sm,#vista-sistema .input-group-sm>.form-control,#vista-sistema .input-group-sm>.input-group-text{min-height:44px;font-size:1rem;padding-top:.4rem;padding-bottom:.4rem}
#vista-sistema .form-check-input{width:1.4em;height:1.4em;margin-top:.15em}
#vista-sistema .form-check-label{padding-left:.3rem}
.text-muted{color:#505a63 !important}   /* contraste alto sobre fondo claro */
.res-scan{min-height:28px;font-size:1.05rem;font-weight:700;line-height:1.4}
.res-scan.text-success{color:#0b6b3a !important}
.res-scan.text-danger{color:#b00020 !important}
/* Varios escaneos a la vez: cada lectura es su propia tarjeta; la más reciente arriba y se conservan las últimas */
.res-item{padding:.45rem .7rem;margin-bottom:.4rem;border-radius:.3rem;border-left:6px solid #6c757d;background:#f1f3f5;color:#343a40;font-size:1.05rem;font-weight:700;line-height:1.4;overflow-wrap:anywhere}
.res-item.res-ok{border-left-color:#0b6b3a;background:#e8f5ee;color:#0b6b3a}
.res-item.res-ya{border-left-color:#0b5ed7;background:#e7f0ff;color:#0a3d91}   /* ya estaba registrado: aviso amistoso, no es error */
.res-item.res-ret,.res-item.res-err{border-left-color:#b00020;background:#fdecee;color:#b00020}
.res-item.res-pend{opacity:.85;font-weight:600}
.res-item:nth-child(n+2){opacity:.8;font-size:.95rem}
/* Aviso de retardo al escanear (entrada o salida) en ROJO, con ícono y borde para que no dependa solo del color */
.res-retardo{color:#b00020;background:#fdecee;border-left:6px solid #b00020;border-radius:.4rem;padding:.55rem .8rem;font-size:1.15rem;font-weight:800}
.hor-estado{font-size:.95rem}
.hor-estado.text-success{color:#0b6b3a !important}
.hor-estado.text-danger{color:#b00020 !important}
.ori-hor [aria-invalid="true"]{border-color:#b00020;box-shadow:0 0 0 .2rem rgba(176,0,32,.2)}
#lista-horarios-actual .ori-lista{max-height:70vh}
.ori-desplegable>summary{min-height:48px;padding:.8rem 1rem;font-size:1rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem}
.ori-desplegable>summary::after{float:none}
.btn-cuenta{min-height:44px;font-size:.95rem}
.dd-item{min-height:44px;font-size:1rem}
.burbuja-x{width:44px;height:44px;top:0;right:0;font-size:1.7rem;opacity:1}
.burbuja .burbuja-mudo{min-height:44px;font-size:.95rem;padding:.4rem .9rem}
#selector-pestanas-superior .profile-card{min-height:76px;display:flex;flex-direction:column;align-items:center;justify-content:center}
.profile-card:hover{border-color:#800020}
/* Foco claro al navegar con el teclado (Tab) */
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,summary:focus-visible,.profile-card:focus-visible,[tabindex]:focus-visible{outline:3px solid #1d4ed8 !important;outline-offset:2px;box-shadow:0 0 0 6px #fff !important}
@media (max-width:767.98px){
}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms !important;animation-iteration-count:1 !important;transition-duration:.01ms !important;scroll-behavior:auto !important}}

/* ===== Retardo: todo el mensaje en rojo ===== */
.res-scan.text-danger,.res-scan.text-danger *{color:#b00020 !important}
.res-retardo{font-size:1.2rem}
td.txt-ret-ent,td.txt-ret-sal{color:#b00020;font-weight:700}
.txt-ret-ent,.txt-ret-sal{color:#b00020}
/* ===== Botones más grandes ===== */
/* ===== Pantalla dividida y celular: nada se sale ni se corta ===== */
#vista-sistema :is(p,span,div,label,h1,h2,h3,h4,h5,h6,summary,li,small,.alert,.badge){overflow-wrap:anywhere}
#bloque-tabla-orientador td,#bloque-tabla-orientador th,.table-responsive td,.table-responsive th{overflow-wrap:normal}
.res-scan,.res-retardo,.hor-estado,.resumen-txt,[id^="resumen-"]{overflow-wrap:anywhere;word-break:break-word;max-width:100%}
#vista-sistema .row>*{min-width:0}
#vista-sistema .input-group{flex-wrap:nowrap}
#vista-sistema .input-group>.form-control{min-width:0}
#vista-sistema .form-select{max-width:100%;text-overflow:ellipsis}
#vista-sistema .btn{max-width:100%}
@media (max-width:991.98px){
 .ori-hor .col-xl-2,.ori-hor .col-xl-4{flex:0 0 auto;width:50%}
 .ori-hor .col-xl-4{width:100%}
 .ori-hor .col-12{width:100%}
 .ori-item{flex-wrap:wrap}
 .ori-item>.d-flex{width:100%}
}
@media (max-width:575.98px){
 .ori-hor .col-xl-2{width:100%}
 .res-retardo{font-size:1.05rem;padding:.5rem .6rem}
 .res-scan{font-size:1rem}
}

/* =====================================================================
   SISTEMA UNIFICADO DE BOTONES Y TEXTO  (una sola fuente de verdad)
   Todo botón mide lo mismo y usa la misma letra, sin importar si trae btn-sm, btn-lg, py-*, px-*, fs-* o el ancho de la pantalla.
   Para cambiar el tamaño de TODOS los botones o textos del sistema, solo se editan estas variables.
   ===================================================================== */
:root{
 --btn-h:40px;          /* alto de todos los botones (objetivo táctil cómodo) */
 --btn-fs:.95rem;        /* letra de todos los botones */
 --btn-px:1.1rem;      /* relleno lateral */
 --btn-radius:.3rem;   /* esquinas discretas (antes .6rem) */
 --btn-minw:0px;        /* sin ancho mínimo: cada botón mide lo que necesita su texto */
 --fs-base:1rem;        /* texto normal, etiquetas, tablas */
 --fs-small:.95rem;     /* texto secundario (.small) */
 --fs-badge:.85rem;     /* etiquetas / insignias */
}
body{font-size:var(--fs-base);line-height:1.5}
/* --- Texto: misma escala en todas las pantallas --- */
body .small,body small,body .form-text{font-size:var(--fs-small) !important}
body .form-label,body .form-check-label{font-size:var(--fs-base) !important}
body .badge,body .badge-asignado{font-size:var(--fs-badge) !important;font-weight:600}
body .table,body .table-responsive table{font-size:.95rem !important}
body .table code,body .table .badge{font-size:inherit}
body .table .badge{font-size:var(--fs-badge) !important}
body h6,body .modal-cuenta-caja h6{font-size:1rem !important}
body h5,body h5.fw-bold{font-size:1.15rem !important}
body .cct-text,body .hor-estado,body #badge-rol-activo{font-size:var(--fs-small) !important}
body .burbuja{font-size:var(--fs-base)}
body .btn-cuenta .etq,body .dd-item .etq{font-size:var(--fs-badge) !important}
body .dd-item,body .modal-cuenta-caja p{font-size:var(--fs-base)}
/* --- Botones: mismo alto, misma letra, texto centrado --- */
body .btn:not(.btn-close):not(.btn-icono),
body .btn-cuenta,
body .burbuja .burbuja-mudo{
 display:inline-flex;align-items:center;justify-content:center;gap:.45rem;box-sizing:border-box;
 height:auto;min-height:var(--btn-h) !important;
 padding:.4rem var(--btn-px) !important;
 font-family:inherit;font-size:var(--btn-fs) !important;font-weight:600 !important;line-height:1.25 !important;
 letter-spacing:0 !important;text-transform:none !important;text-align:center;
 border-radius:var(--btn-radius) !important;
 white-space:normal;overflow-wrap:break-word;max-width:100%;
}
body .btn:not(.btn-close):not(.btn-icono){min-width:var(--btn-minw)}
body .btn *{font-size:inherit !important;font-weight:inherit !important;line-height:inherit !important;letter-spacing:inherit !important;text-transform:none !important}
body .btn .fa,body .btn .fas,body .btn .far,body .btn i{font-size:1.1em !important;width:auto;flex:0 0 auto}
body .btn.btn-icono{display:inline-flex;align-items:center;justify-content:center;min-width:var(--btn-h) !important;width:var(--btn-h);min-height:var(--btn-h) !important;padding:0 !important;font-size:var(--btn-fs) !important;border-radius:var(--btn-radius) !important}
.btn.rounded-pill{border-radius:var(--btn-radius) !important}
/* En tablas el botón no se parte en dos líneas */
#vista-sistema td .btn,#vista-sistema th .btn,#panel-cuenta-clave .btn{white-space:nowrap}
/* Filas de botones: se reparten el ancho por igual y bajan de renglón si no caben (nada se corta) */
.d-flex.flex-wrap{min-width:0}
.btn-vinotinto,.btn-vinotinto:hover{color:#fff}
/* Botones que van en pareja (turnos, Entrada/Salida, Excel/PDF, cámara): mismo ancho para que no varíen */
body #btn-modo-entrada,body #btn-modo-salida,body #btn-orient-entrada,body #btn-orient-salida,
body .btn.btn[onclick^="descargarReporte"],body .btn.btn[onclick^="descargarGraficas"],body .btn.btn[onclick^="activarCamara"],body .btn.btn[onclick^="apagarCamara"],body .btn.btn[onclick^="detener("],body #btn-activar-camara-orientador{min-width:170px}
/* Entrar al sistema: un poco más grande que el resto, es la acción principal */
body #btn-ingresar.btn,body .btn.btn.btn[onclick="entrarBienvenida()"]{min-height:56px !important;font-size:1.2rem !important;padding:.6rem 1.5rem !important;border-radius:.4rem !important;width:100%}
/* Avisos (burbujas): los botones de abajo ocupan todo el ancho y miden igual */
.burbuja .burbuja-acciones>*{flex:1 1 100%;width:100%}
/* "Recargar sistema" de la pantalla de inicio: texto pequeño y discreto, igual que "¿Olvidaste tu contraseña?" */
a.btn-recargar-sistema{display:inline;flex:0 0 auto;min-height:0;padding:0;font-size:var(--fs-small);font-weight:400}

/* ===== Botón "Elegir archivos": gris como el original, pero COMPLETO y rodeado de negro para que se note que es un botón ===== */
body input[type=file],body input[type=file].form-control{display:flex;align-items:center;flex-wrap:nowrap;width:100%;min-height:var(--btn-h);padding:.25rem !important;font-size:var(--btn-fs) !important;line-height:1.25;color:#495057;border-radius:var(--btn-radius);overflow:hidden;text-overflow:ellipsis}
body input[type=file]::file-selector-button{box-sizing:border-box;flex:0 0 auto;white-space:nowrap;min-width:max-content;height:calc(var(--btn-h) - .5rem - 2px);margin:0 .8rem 0 0;padding:0 1rem;border:2px solid #000;border-radius:var(--btn-radius);background:#e9ecef;color:#212529;font-family:inherit;font-size:var(--btn-fs);font-weight:600;line-height:1.25;cursor:pointer;transition:background .12s}
body input[type=file]:hover::file-selector-button{background:#d8dde2}
@media (max-width:359.98px){body input[type=file]::file-selector-button{padding:0 .7rem;margin-right:.5rem;font-size:.9rem}}
/* ===== CUALQUIER TELÉFONO: nada se sale ni se corta, con muescas, barras del navegador y pantallas desde 320 px ===== */
html{overflow-x:hidden}
body{min-height:100vh;min-height:100dvh;padding-left:env(safe-area-inset-left);padding-right:env(safe-area-inset-right)}
.bg-escuela,.bg-login{min-height:100vh;min-height:100dvh}
img,canvas,video,svg{max-width:100%;height:auto}
.table-responsive{overflow-x:auto;-webkit-overflow-scrolling:touch}
.form-control,.form-select,.input-group{min-width:0;max-width:100%}
input[type=time],input[type=date],input[type=number]{min-width:0}
.modal-cuenta-caja{max-height:calc(100dvh - 2rem);overflow-y:auto}
.burbujas-claves{max-width:min(380px,calc(100vw - 28px))}
@media (max-width:767.98px){
 #vista-sistema,.main-card,.login-card{padding-left:max(1rem,env(safe-area-inset-left)) !important;padding-right:max(1rem,env(safe-area-inset-right)) !important}
 .d-flex.justify-content-between{flex-wrap:wrap;gap:.5rem}
 .camera-box-ref,.preview-credencial{max-width:100%}
 h2,h3{overflow-wrap:anywhere}
}
@media (max-width:359.98px){
 :root{--btn-px:.8rem;--fs-small:.9rem}
 .main-card,.login-card{padding:.75rem !important}
}
</style>
</head>
<body id="cuerpo-contenedor" class="bg-login">
<div class="container d-flex flex-column justify-content-center align-items-center min-vh-100 py-4">
<!-- ============ INICIO ============ -->
<div id="vista-inicio" class="card main-card p-4 p-md-5 text-center col-12 col-md-8 col-lg-6">
 <div class="d-flex justify-content-center mb-3">
 <img src="{{ asset('img/logo6.png') }}" alt="Logo EPO6" class="institution-logo" width="130" height="127" decoding="async" fetchpriority="high">
 </div>
<h2 class="fw-bold mb-1">SICA - EPO6</h2>
<p class="text-muted fw-semibold mb-3">Sistema de Identificación y Control de Acceso</p>
<div class="mb-4 bg-light p-3 rounded-4 border">
 <h5 class="fw-bold text-uppercase mb-1" style="color:#800020">Escuela Preparatoria Oficial Núm. 6</h5>
 <p class="small text-muted mb-2">Selecciona tu turno:</p>
 <div class="row g-2" role="group" aria-label="Turno">
 @foreach(['Matutino' => '15EBH0008G', 'Vespertino' => '15EBH0199N'] as $turno => $cct)
 <div class="col-sm-6">
 <button type="button" onclick="elegirTurnoInicio('{{ $turno }}')" data-turno="{{ $turno }}" aria-pressed="false" class="btn btn-outline-dark bg-white btn-turno-inicio w-100 h-100 py-2 d-flex flex-column align-items-center justify-content-center">
 <span class="d-block fw-bold">Turno {{ $turno }}</span>
 <span class="d-block small">C.C.T. {{ $cct }}</span>
 </button>
 </div>
 @endforeach
 </div>
 <div id="aviso-elige-turno" class="small text-danger fw-semibold mt-2 d-none" role="alert">Primero selecciona un turno.</div>
</div>
 <button onclick="entrarBienvenida()" class="btn btn-vinotinto btn-lg rounded-pill py-3 px-5 shadow fs-5">
 BIENVENIDO
</button>
</div>
<!-- ============ LOGIN ============ -->
<div id="vista-login" class="card login-card p-4 p-md-5 col-12 col-sm-10 col-md-7 col-lg-5 d-none">
<div class="text-center mb-2">
 <img src="{{ asset('img/logo6.png') }}" alt="Logo EPO6" class="small-logo mb-2">
 <h4 class="fw-bold mb-1">SICA - EPO6</h4>
 <p class="text-muted small mb-2">Sistema de Identificación y Control de Acceso</p>
 <hr class="w-25 mx-auto my-2" style="border-top:2px solid #800020">
 <h5 class="fw-bold m-0" style="color:#800020">Iniciar Sesión</h5>
 <div class="small mt-1">Turno <span class="fw-bold txt-turno-elegido">Matutino</span> · <a href="#" class="text-muted text-decoration-underline" onclick="mostrarSeccion('vista-inicio'); return false;">Cambiar turno</a></div>
</div>
<form id="form-login" onsubmit="return false">
 <div class="mb-3">
 <label class="form-label">Seleccionar Rol</label>
 <select id="rol-select" class="form-select shadow-sm" onchange="actualizarCredenciales(true)">
 <option value="secretario">Secretario Escolar</option>
 <option value="control" selected>Encargado de Control Escolar</option>
 <option value="orientador">Orientador</option>
 <option value="director">Director</option>
 <option value="subdirector">Subdirector</option>
 <option value="lector">Lector Fijo</option>
 </select>
 </div>
 <!-- Solo aparece cuando el rol elegido es Orientador: ahí se elige su nombre de la lista que subió Control Escolar. El grupo se calcula solo, el orientador no lo elige. -->
 <div id="campo-orientador-login" class="mb-3 d-none">
 <label class="form-label">Selecciona tu nombre</label>
 <select id="select-orientador-login" class="form-select shadow-sm">
 <option value="" selected disabled>Selecciona tu nombre...</option>
 </select>
 <div id="aviso-sin-orientadores" class="form-text text-danger d-none">
 Aún no hay orientadores dados de alta. Control Escolar debe subir la lista de orientadores primero.
 </div>
 </div>
 <div class="mb-3">
 <label class="form-label">Correo Institucional</label>
 <input type="email" id="input-correo" class="form-control shadow-sm" autocomplete="username" autocapitalize="off" spellcheck="false" oninput="_correoEditado = true">
 </div>
 <div class="mb-4">
 <label class="form-label">Contraseña</label>
 <div class="position-relative shadow-sm rounded">
 <input type="password" id="input-clave" class="form-control pe-5" placeholder="Escribe tu contraseña" autocomplete="current-password" onkeydown="if(event.key==='Enter') intentarEntrar()">
 <button type="button" id="btn-ver-clave" onclick="verOcultarClave()" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"
 style="position:absolute;top:0;bottom:0;right:0;width:46px;border:0;background:transparent;color:#6c757d;display:flex;align-items:center;justify-content:center;cursor:pointer">
 <svg id="ojo-abierto" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
 <svg id="ojo-cerrado" class="d-none" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
 </button>
 </div>
 </div>
 <div class="text-end mb-3" style="margin-top:-1rem"><a href="#" class="small text-muted text-decoration-underline" onclick="olvideContrasena(); return false;">¿Olvidaste tu contraseña?</a></div>
 <button type="button" id="btn-ingresar" onclick="intentarEntrar()" class="btn btn-vinotinto w-100 py-3 rounded-3 shadow fs-5">Ingresar al Sistema</button>
 <div class="text-center mt-3"><a href="#" class="small text-muted text-decoration-underline btn-recargar-sistema" onclick="recargarSistema(this); return false;" title="Si el sistema se trabó o tarda en responder">Recargar sistema</a></div>
</form>
</div>
<!-- ============ SISTEMA ============ -->
<div id="vista-sistema" class="card main-card p-3 p-md-4 col-12 col-lg-11 d-none text-start">
<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
 <div class="d-flex align-items-center gap-3">
 <img src="{{ asset('img/logo6.png') }}" alt="Logo EPO6" class="small-logo">
 <div>
 <h5 class="fw-bold text-uppercase m-0" style="color:#800020">Escuela Preparatoria Oficial Núm. 6</h5>
 <p class="cct-text m-0 small">C.C.T. <span id="cct-turno">15EBH0008G</span> · Turno <span class="txt-turno-elegido">Matutino</span></p>
 </div>
 </div>
 <div class="d-flex align-items-center gap-2 flex-wrap">
 <!-- Solo el Secretario Escolar: cambia de turno para ver lo que hace cada Encargado -->
 <div id="selector-turno-secretario" class="btn-group btn-group-sm d-none" role="group" aria-label="Ver turno">
  <button type="button" class="btn btn-turno-secretario" data-turno="Matutino" onclick="cambiarTurnoSecretario('Matutino')">Matutino</button>
  <button type="button" class="btn btn-turno-secretario" data-turno="Vespertino" onclick="cambiarTurnoSecretario('Vespertino')">Vespertino</button>
 </div>
 <span id="badge-rol-activo" class="badge bg-dark px-3 py-2 fs-6">Rol: --</span>
 <button onclick="recargarSistema(this)" class="btn btn-outline-dark btn-sm rounded-pill px-3 shadow-sm btn-recargar-sistema">
 <span class="txt-recargar">Recargar Sistema</span>
 </button>
 </div>
</div>
<hr class="mt-2 mb-3">
<div id="selector-pestanas-superior" class="mb-4">
 <label class="form-label mb-2 text-uppercase fs-6">Selecciona tu sección:</label>
 <div class="row g-2 text-center justify-content-center" id="fila-pestanas">
 @foreach([['alumno','fa-user-graduate','Portal del Alumno'],['lector','fa-qrcode','Lector Fijo (Entrada/Salida)'],['orientador','fa-users-rectangle','Panel de Orientadores'],['control','fa-user-gear','Control Escolar'],['personal','fa-user-tie','Personal No Docente']] as $t)
 <div class="col-md-3 col-tab-pestana">
 <div id="tab-{{ $t[0] }}" role="button" tabindex="0" aria-pressed="false" onclick="seleccionarPerfil('{{ $t[0] }}')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();seleccionarPerfil('{{ $t[0] }}')}" class="profile-card p-3">
 <i class="fa-solid {{ $t[1] }} mb-1 text-secondary" style="font-size:1.4rem" aria-hidden="true"></i>
 <h6 class="fw-bold m-0 text-dark small">{{ $t[2] }}</h6>
 </div>
 </div>
 @endforeach
 </div>
</div>
<!-- ===== 5. PERSONAL NO DOCENTE (solo Control Escolar: Secretario y Encargados) ===== -->
<div id="panel-personal" class="panel-perfil d-none">
 <div class="text-center mb-3">
  <h5 class="fw-bold text-uppercase mb-1" style="color:#800020">Personal No Docente <span class="badge bg-secondary ms-2 align-middle txt-turno-activo">Matutino</span></h5>
  <p class="small text-muted mb-0">Sube la lista con nombre y CURP, mira cómo queda su credencial y revisa su asistencia por día, semana o mes.</p>
 </div>

 <!-- 1. Lista -->
 <div class="p-3 bg-light rounded-4 border shadow-sm mb-4">
  <h6 class="fw-bold mb-2" style="color:#800020">1. Subir lista del personal</h6>
  <div class="row g-3 align-items-end mb-2">
   <div class="col-md-8"><label class="form-label small">Archivo (.xlsx/.xls/.csv/.pdf) con dos columnas: <b>Nombre completo</b> y <b>CURP</b>. Se darán de alta en el turno elegido (si la CURP ya existe, se actualiza esa persona).</label><input type="file" id="archivo-personal" class="form-control form-control-sm" accept=".xlsx,.xls,.csv,.pdf"></div>
   <div class="col-md-4"><button onclick="subirPersonal()" class="btn btn-vinotinto btn-sm w-100 py-2 fw-semibold">Subir Personal</button></div>
  </div>
  <div class="form-check small mb-2"><input class="form-check-input" type="checkbox" id="personal-acomodar"><label class="form-check-label" for="personal-acomodar">Los nombres del archivo vienen como <b>Nombre + Apellidos</b>: acomodarlos por apellidos al subirlos. (Si ya vienen con los apellidos primero, déjalo sin marcar y no se mueven.)</label></div>
  <div id="resumen-personal" class="small text-muted"></div>
  <div id="rechazados-personal" class="small text-danger mt-1"></div>
  <div id="lista-personal-actual" class="small mt-2"></div>
 </div>

 <!-- 2. Horario y tolerancia del personal (uno por turno) -->
 <div class="p-3 bg-light rounded-4 border shadow-sm mb-4">
  <h6 class="fw-bold mb-1" style="color:#800020">2. Horario y tolerancia del personal <span class="badge bg-secondary ms-1 align-middle txt-turno-activo">Matutino</span></h6>
  <p class="small text-muted mb-2">Cada turno tiene su propio horario. El Lector lo usa para decidir si el escaneo es Entrada o Salida y para marcar el retardo; el reporte y las gráficas del personal también.</p>
  <div class="row g-2 align-items-end">
   <div class="col-6 col-md-2"><label class="form-label small mb-1" for="hor-pers-ent">Entrada</label><input type="time" id="hor-pers-ent" class="form-control form-control-sm"></div>
   <div class="col-6 col-md-2"><label class="form-label small mb-1" for="hor-pers-sal">Salida</label><input type="time" id="hor-pers-sal" class="form-control form-control-sm"></div>
   <div class="col-6 col-md-3"><label class="form-label small mb-1" for="hor-pers-te" title="Minutos después de la hora de entrada en que todavía no es retardo">Tolerancia entrada</label><div class="input-group input-group-sm"><input type="number" inputmode="numeric" min="0" max="180" step="1" id="hor-pers-te" class="form-control"><span class="input-group-text">min</span></div></div>
   <div class="col-6 col-md-3"><label class="form-label small mb-1" for="hor-pers-ts" title="Minutos después de la hora de salida en que todavía no es retardo de salida">Tolerancia salida</label><div class="input-group input-group-sm"><input type="number" inputmode="numeric" min="0" max="180" step="1" id="hor-pers-ts" class="form-control"><span class="input-group-text">min</span></div></div>
   <div class="col-12 col-md-2"><button type="button" onclick="guardarHorarioPersonal()" class="btn btn-vinotinto btn-sm w-100 py-2 fw-semibold">Guardar horario</button></div>
  </div>
  <div id="msg-horario-personal" class="small text-muted mt-2"></div>
 </div>

 <!-- 3. Credencial -->
 <div class="p-3 bg-light rounded-4 border shadow-sm mb-4">
  <h6 class="fw-bold mb-2" style="color:#800020">3. Cómo se ve la credencial</h6>
  <div class="row g-2 align-items-end mb-3">
   <div class="col-md-12"><label class="form-label small mb-1" for="sel-personal-cred">Persona</label><select id="sel-personal-cred" class="form-select form-select-sm" onchange="elegirPersonalCred(this.value)"></select></div>
  </div>
  <div class="row g-2 align-items-end mb-3 p-2 rounded-3 border bg-white">
   <div class="col-12 small fw-semibold" style="color:#800020">Editar datos de la credencial (si la CURP o el nombre están mal)</div>
   <div class="col-md-5"><label class="form-label small mb-1" for="edit-nombre-personal">Nombre completo</label><input type="text" id="edit-nombre-personal" class="form-control form-control-sm" autocomplete="off" maxlength="150" oninput="editarPersonalEnVivo()"></div>
   <div class="col-md-4"><label class="form-label small mb-1" for="edit-curp-personal">CURP</label><input type="text" id="edit-curp-personal" class="form-control form-control-sm" autocomplete="off" maxlength="18" spellcheck="false" style="text-transform:uppercase" oninput="editarPersonalEnVivo()"></div>
   <div class="col-md-3"><button type="button" id="btn-guardar-personal" onclick="guardarCambiosPersonal()" class="btn btn-success btn-sm w-100">Guardar cambios</button></div>
   <div class="col-12"><div id="curp-contador-personal" class="form-text fw-semibold m-0">La CURP debe tener exactamente 18 caracteres.</div></div>
  </div>
  <div class="row g-3 justify-content-center">
   <div class="col-md-5 text-center"><div class="small fw-semibold mb-1">Frente</div><canvas id="prev-personal-frente" class="preview-credencial" width="380" height="240" style="display:none"></canvas></div>
   <div class="col-md-5 text-center"><div class="small fw-semibold mb-1">Reverso</div><canvas id="prev-personal-reverso" class="preview-credencial" width="380" height="240" style="display:none"></canvas></div>
  </div>
  <div id="msg-prev-personal" class="small text-muted text-center mt-2"></div>
  <div class="mt-3 p-2 border rounded-3 bg-white">
   <div class="d-flex align-items-center gap-2 mb-2 flex-wrap"><label class="small fw-semibold m-0" for="sel-hoja-pdf-personal">Tamaño de hoja al imprimir:</label><select id="sel-hoja-pdf-personal" class="form-select form-select-sm sel-hoja-pdf" style="max-width:250px" onchange="cambiarHoja(this.value)"><option value="carta">Carta (21.6 × 27.9 cm)</option><option value="oficio">Oficio (21.6 × 33.0 cm)</option></select></div>
   <div class="small fw-semibold mb-1">Para imprimir por separado (primero el frente, luego el reverso):</div>
   <div class="d-flex align-items-center gap-2 mb-2 flex-wrap"><label class="small m-0" for="sel-voltear-personal">Al voltear la hoja:</label>
    <select id="sel-voltear-personal" class="form-select form-select-sm" style="max-width:300px"><option value="largo" selected>Por el borde largo (impresión por ambos lados)</option><option value="corto">Por el borde corto</option></select></div>
   <div class="d-flex gap-2 flex-wrap">
    <button id="btn-personal-frente" onclick="descargarCredencialesPersonal('frente')" class="btn btn-vinotinto btn-sm">1. Descargar FRENTE de todo el turno</button>
    <button id="btn-personal-reverso" onclick="descargarCredencialesPersonal('reverso')" class="btn btn-outline-dark btn-sm">2. Descargar REVERSO de todo el turno</button>
   </div>
   <div class="d-flex gap-2 flex-wrap mt-2">
    <button id="btn-personal-uno-frente" onclick="descargarCredencialesPersonal('frente', true)" class="btn btn-outline-dark btn-sm">Solo FRENTE (persona elegida)</button>
    <button id="btn-personal-uno-reverso" onclick="descargarCredencialesPersonal('reverso', true)" class="btn btn-outline-dark btn-sm">Solo REVERSO (persona elegida)</button>
   </div>
   <div class="form-text">Los dos archivos salen con las personas en el mismo orden y lugar: el reverso queda alineado con el frente al imprimir por ambos lados o al voltear la hoja a mano.</div>
  </div>
  <div class="form-text text-center">En las credenciales del personal no docente, grado y grupo llevan un guion (-). El QR se escanea en el Lector Fijo igual que el de los alumnos.</div>
 </div>

 <!-- 3. Gráficas y reportes (igual que las estadísticas de los alumnos: periodo Hoy / Semana / Mes y descarga en Excel y PDF) -->
 <div class="p-4 bg-white rounded-4 border shadow-sm mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2 cab-centrable">
   <h6 class="fw-bold m-0" style="color:#800020">4. Gráficas Comparativas y Estadísticas</h6>
   <div class="d-flex align-items-center gap-2 flex-wrap grupo-botones">
    <select id="sel-periodo-personal" class="form-select form-select-sm" style="width:auto" onchange="cargarReportePersonal()" aria-label="Periodo del reporte"><option value="dia" selected>Hoy</option><option value="semana">Semana</option><option value="mes">Mes</option></select>
    <input type="date" id="fecha-personal" class="form-control form-control-sm" style="width:auto" title="Fecha a consultar (se toma su mes o su semana)" onchange="cargarReportePersonal()">
    <button type="button" onclick="descargarReportePersonal('Excel')" class="btn btn-success px-4 py-2 fw-semibold shadow-sm small">Excel</button>
    <button type="button" onclick="descargarReportePersonal('PDF')" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm small">PDF</button>
   </div>
  </div>
  <p class="text-muted small mb-2" id="subtitulo-personal"></p>
  <p class="small mb-2"><span class="fw-semibold" style="color:#800020">Se descargará:</span> <span class="fw-semibold">Gráfica, resumen y tabla del personal del turno (nombre, hora de asistencia, retardo por entrada y retardo por salida)</span></p>
  <div class="row g-2 text-center mb-3">
   <div class="col-6 col-md"><div class="p-2 bg-white border rounded-3"><div class="small text-secondary">Personal</div><div class="fw-bold fs-5" id="pe-total">0</div></div></div>
   <div class="col-6 col-md"><div class="p-2 bg-white border rounded-3"><div class="small text-secondary">Asistencia</div><div class="fw-bold fs-5 text-success" id="pe-asis">0</div></div></div>
   <div class="col-6 col-md"><div class="p-2 bg-white border rounded-3"><div class="small text-secondary">Retardo entrada</div><div class="fw-bold fs-5" style="color:#dc3545" id="pe-ret">0</div></div></div>
   <div class="col-6 col-md"><div class="p-2 bg-white border rounded-3"><div class="small text-secondary">Retardo salida</div><div class="fw-bold fs-5" style="color:#a71d2a" id="pe-rets">0</div></div></div>
   <div class="col-6 col-md"><div class="p-2 bg-white border rounded-3"><div class="small text-secondary">Sin registro</div><div class="fw-bold fs-5 text-secondary" id="pe-falta">0</div></div></div>
  </div>
  <div class="mb-3" style="max-width:640px;margin:0 auto"><canvas id="grafica-personal" height="220"></canvas></div>
  <div id="tabla-reporte-personal" class="small"></div>
 </div>
</div>

<!-- ===== 1. PORTAL DEL ALUMNO ===== -->
<div id="panel-alumno" class="panel-perfil d-none">
 <!-- ===== PLANTILLA OFICIAL DE CREDENCIALES (solo Control Escolar, dentro del Portal del Alumno) ===== -->
 <div id="bloque-plantilla-oficial" class="p-4 bg-white rounded-4 border shadow-sm mb-4 d-none">
 <h6 class="fw-bold mb-2" style="color:#800020" title="Word (.docx) o PDF con texto seleccionable. En el frente debe existir el cuadro con el texto QR y las etiquetas NOMBRE DEL ESTUDIANTE:, CURP:, GRADO:, GRUPO: y TURNO:. Vale para todos los grupos del turno.">Plantilla Oficial de Credenciales <span id="turno-plantilla-actual" class="badge bg-secondary ms-2 align-middle">Matutino</span></h6>
 <div class="row g-3">
 <div class="col-md-6">
 <label class="form-label small">Frente (Word .docx o PDF)</label>
 <div class="input-group input-group-sm mb-2">
 <input type="file" class="form-control" id="input-plantilla-oficial-frente" accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
 <button class="btn btn-vinotinto" type="button" onclick="subirPlantillaOficial('frente')">Actualizar</button>
 </div>
 <div class="slot-prev-plantilla">
 <canvas id="prev-plantilla-oficial-frente" class="preview-credencial" width="380" height="240" style="display:none"></canvas>
 </div>
 <div id="msg-prev-plantilla-frente" class="small text-muted text-center mt-1"></div>
 <div class="input-group input-group-sm mt-2" title="Elige una plantilla para verla; pulsa «Usar» para aplicarla a las credenciales">
  <select id="sel-plantilla-frente" class="form-select" aria-label="Plantillas de frente" onchange="verPlantillaSeleccionada('frente')"></select>
  <button id="btn-usar-frente" class="btn btn-outline-success" type="button" onclick="usarPlantillaSeleccionada('frente')" disabled>Usar</button>
  <button id="btn-del-frente" class="btn btn-outline-danger" type="button" onclick="eliminarPlantillaSeleccionada('frente')" disabled>Eliminar</button>
 </div>
 </div>
 <div class="col-md-6">
 <label class="form-label small">Reverso (Word .docx o PDF)</label>
 <div class="input-group input-group-sm mb-2">
 <input type="file" class="form-control" id="input-plantilla-oficial-reverso" accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
 <button class="btn btn-vinotinto" type="button" onclick="subirPlantillaOficial('reverso')">Actualizar</button>
 </div>
 <div class="slot-prev-plantilla">
 <canvas id="prev-plantilla-oficial-reverso" class="preview-credencial" width="380" height="240" style="display:none"></canvas>
 </div>
 <div id="msg-prev-plantilla-reverso" class="small text-muted text-center mt-1"></div>
 <div class="input-group input-group-sm mt-2" title="Elige una plantilla para verla; pulsa «Usar» para aplicarla a las credenciales">
  <select id="sel-plantilla-reverso" class="form-select" aria-label="Plantillas de reverso" onchange="verPlantillaSeleccionada('reverso')"></select>
  <button id="btn-usar-reverso" class="btn btn-outline-success" type="button" onclick="usarPlantillaSeleccionada('reverso')" disabled>Usar</button>
  <button id="btn-del-reverso" class="btn btn-outline-danger" type="button" onclick="eliminarPlantillaSeleccionada('reverso')" disabled>Eliminar</button>
 </div>
 <div class="form-check small mt-2"><input class="form-check-input" type="checkbox" id="plantilla-ambos-turnos" checked><label class="form-check-label" for="plantilla-ambos-turnos">Usar este reverso en los dos turnos</label></div>
 </div>
 </div>
 <div class="d-flex flex-wrap gap-2 mt-3">
 <button id="btn-restaurar-plantilla" class="btn btn-outline-dark btn-sm" onclick="restaurarPlantillaOficial()">
 Restaurar plantilla original
 </button>
  </div>
 <div id="resumen-plantilla-oficial" class="mt-2 small fw-semibold"></div>
 </div>

 
 <div class="text-center p-4 bg-light rounded-4 border mb-3">
 <h5 class="fw-bold text-uppercase mb-2" style="color:#800020">Credencial digital con código QR</h5>
 {{-- Un clic abre la lista del grupo; otro clic al mismo grupo cierra la lista y regresa a la vista inicial para elegir otro grupo. --}}
 <div class="row g-2 mb-2 justify-content-center">
 @foreach(['Primero','Segundo','Tercero'] as $i => $gr)
 @foreach([1,2,3,4] as $n)
 <div class="col-lg-2 col-md-3 col-sm-4">
 <button onclick="clickGrupoCred({{ $i+1 }},{{ $n }})" data-g="{{ $i+1 }}-{{ $n }}" class="btn-grupo-cred btn btn-outline-dark w-100 py-2 bg-white fw-semibold border shadow-sm small">{{ $gr }} {{ $n }}</button>
 </div>
 @endforeach
 @endforeach
 </div>
 <p id="txt-grupo-cred" class="small text-muted fw-semibold mb-4">Elige un grupo para ver sus alumnos y credenciales.</p>
 <div id="resultado-credencial-box" class="d-none p-4 bg-white rounded-3 border shadow-sm mb-3 col-md-10 mx-auto text-start">
 <div class="d-flex justify-content-between mb-3">
 <h6 class="fw-bold m-0 text-danger" id="titulo-grupo-credencial"></h6>
 <span id="badge-plantilla" class="badge bg-secondary">Plantilla oficial</span>
 </div>
 <div class="table-responsive bg-white rounded-3 border mb-3">
 <table class="table table-striped table-hover align-middle mb-0 small">
 <thead class="table-dark"><tr><th>Matrícula (CURP)</th><th>Nombre Completo</th><th class="text-center">Acción</th></tr></thead>
 <tbody id="tabla-alumnos-credencial"></tbody>
 </table>
 </div>
 <div class="d-flex align-items-center gap-2 mb-2 flex-wrap"><label class="small fw-semibold m-0" for="sel-hoja-pdf-grupo">Tamaño de hoja al imprimir:</label><select id="sel-hoja-pdf-grupo" class="form-select form-select-sm sel-hoja-pdf" style="max-width:250px" onchange="cambiarHoja(this.value)"><option value="carta">Carta (21.6 × 27.9 cm)</option><option value="oficio">Oficio (21.6 × 33.0 cm)</option></select></div>
 <div class="mt-2 p-2 border rounded-3 bg-white">
 <div class="small fw-semibold mb-1">Para imprimir por separado (primero el frente, luego el reverso):</div>
 <div class="d-flex align-items-center gap-2 mb-2 flex-wrap"><label class="small m-0" for="sel-voltear">Al voltear la hoja:</label>
 <select id="sel-voltear" class="form-select form-select-sm" style="max-width:300px">
 <option value="largo" selected>Por el borde largo (impresión por ambos lados)</option>
 <option value="corto">Por el borde corto</option>
 </select></div>
 <div class="d-flex gap-2 flex-wrap">
 <button id="btn-pdf-frente" onclick="descargarCredencialesLado('frente')" class="btn btn-vinotinto btn-sm btn-accion-restringida">1. Descargar FRENTE</button>
 <button id="btn-pdf-reverso" onclick="descargarCredencialesLado('reverso')" class="btn btn-outline-dark btn-sm btn-accion-restringida">2. Descargar REVERSO</button>
 </div>
 <div class="form-text">Los dos archivos salen con los alumnos en el mismo orden y lugar: el reverso queda alineado con el frente al imprimir por ambos lados o al voltear la hoja a mano.</div>
 </div>
 </div>
 <div id="vista-editar-credencial-individual" class="d-none p-4 bg-white rounded-3 border shadow-sm mb-3 col-md-10 mx-auto text-start">
 <div class="d-flex justify-content-between mb-3">
 <h6 class="fw-bold m-0 text-danger">Editar Credencial Individual</h6>
 <button onclick="regresarListaGrupo()" class="btn btn-outline-dark btn-sm">Regresar a Todos</button>
 </div>
 <div id="aviso-credencial-solo-lectura" class="alert alert-warning py-2 small fw-semibold d-none">Solo lectura: para editar o descargar esta credencial se requiere autorización del Encargado de Control Escolar.</div>
 <div class="row">
 <div class="col-md-6">
 <div class="mb-3"><label class="form-label small">Matrícula (CURP)</label>
 <input type="text" id="edit-curp-alumno" class="form-control form-control-sm" autocomplete="off" oninput="actualizarVistaPreviaCredencial()">
 <div id="curp-contador" class="form-text fw-semibold">La CURP debe tener exactamente 18 caracteres.</div></div>
 <div class="mb-3"><label class="form-label small">Nombre Completo (Apellido paterno, Apellido materno y Nombre)</label>
 <input type="text" id="edit-nombre-alumno" class="form-control form-control-sm" oninput="actualizarVistaPreviaCredencial()"></div>
 <div class="d-flex align-items-center gap-2 mb-2 flex-wrap"><label class="small fw-semibold m-0" for="sel-hoja-pdf-individual">Tamaño de hoja al imprimir:</label><select id="sel-hoja-pdf-individual" class="form-select form-select-sm sel-hoja-pdf" style="max-width:250px" onchange="cambiarHoja(this.value)"><option value="carta">Carta (21.6 × 27.9 cm)</option><option value="oficio">Oficio (21.6 × 33.0 cm)</option></select></div>
  <div class="d-flex gap-2">
 <button onclick="guardarCambiosCredencial()" class="btn btn-success w-100 btn-accion-restringida">Guardar Cambios</button>
 <button id="btn-pdf-individual" onclick="descargarCredencialIndividual()" class="btn btn-vinotinto w-100 btn-accion-restringida">Descargar PDF</button>
 </div>
 </div>
 <div class="col-md-6">
 <label class="form-label small d-block text-center">Vista previa (se actualiza mientras editas)</label>
 <div class="row g-2">
 <div class="col-12 text-center">
 <span class="d-block small text-muted mb-1">Frente</span>
 <canvas id="preview-canvas-frente" width="380" height="240" class="preview-credencial" style="max-width:480px"></canvas>
 </div>
 <div class="col-12 text-center">
 <span class="d-block small text-muted mb-1">Reverso</span>
 <canvas id="preview-canvas-reverso" width="380" height="240" class="preview-credencial" style="max-width:480px"></canvas>
 </div>
 </div>
 </div>
 </div>
 </div>
 </div>
</div>
<!-- ===== 2. LECTOR FIJO (no visible para Director/Subdirector) ===== -->
<div id="panel-lector" class="panel-perfil d-none">
 <div class="p-3 bg-light rounded-4 border mb-3 text-center">
 <h6 class="fw-bold mb-3 text-uppercase" style="color:#800020">Lector Fijo - Control de Entradas y Salidas</h6>
 {{-- Por defecto el modo es AUTOMÁTICO: el sistema detecta el grupo del alumno y, según el horario del grupo, registra Entrada o Salida. Pulsar Entrada o Salida fuerza ese modo; pulsar el mismo botón otra vez regresa a Automático. --}}
 <div class="grupo-modo-lector d-flex justify-content-center gap-2 mb-1 flex-wrap">
 <button onclick="setModoEscaneo('Entrada')" id="btn-modo-entrada" class="btn btn-outline-dark bg-white px-3 py-2 fw-semibold shadow-sm small">Entrada</button>
 <button onclick="setModoEscaneo('Salida')" id="btn-modo-salida" class="btn btn-outline-dark bg-white px-3 py-2 fw-semibold shadow-sm small">Salida</button>
 </div>
 <p id="txt-modo-lector" class="small fw-semibold mb-3" style="color:#0b6b3a" role="status" aria-live="polite">Modo AUTOMÁTICO: el sistema detecta el grupo del alumno y registra solo si es entrada o salida según su horario.</p>
 <div class="camera-box-ref mb-2 border shadow-sm">
 <div class="cam-ph text-center text-warning"><span class="d-block small">[ <span id="lbl-modo">Automático</span><span id="lbl-lector-usb" role="status" aria-live="polite"></span> ] - Cámara apagada</span></div>
 <div id="cam-fija" style="width:100%"></div>
 </div>
 <div id="res-cam-fija" class="res-scan mb-2" role="status" aria-live="polite"></div>
 <button onclick="activarCamaraFija()" class="btn btn-vinotinto px-4 py-2 rounded-pill shadow-sm small">Activar Cámara</button>
 <button onclick="apagarCamaraFija()" id="btn-apagar-cam-fija" class="btn btn-dark py-2 px-3 rounded-pill small">Apagar</button>
 </div>
 <!-- SOLO CONTROL ESCOLAR: registros de entradas y salidas (el buscador y la tabla se pasan aquí desde el Panel de Orientadores) -->
 <div id="lector-registros-control" class="d-none">
 <div class="p-3 bg-light rounded-4 border shadow-sm mb-3">
 <h6 class="fw-bold mb-2 text-uppercase" style="color:#800020">Registros de Entradas y Salidas</h6>
 <div class="row g-2">
 <div class="col-12 text-center text-muted small mb-1">La tabla muestra solo tu turno. La cámara registra la entrada y la salida de cualquier alumno, sea matutino o vespertino.</div>
 <div class="col-12"><label class="form-label small mb-1">Grupo</label>
 <select id="sel-grupo-lector" class="form-select form-select-sm shadow-sm" onchange="elegirGrupoLector(this.value)">
 <option value="">Todos los grupos</option>
 @foreach([1,2,3] as $g)@foreach([1,2,3,4] as $n)<option value="{{ $g }}-{{ $n }}">{{ $g }}° grado - Grupo {{ $n }}</option>@endforeach @endforeach
 </select></div>
 </div>
 </div>
 <div id="destino-tabla-lector"></div>
 </div>
</div>
<!-- ===== 3. PANEL DE ORIENTADORES ===== -->
<div id="panel-orientador" class="panel-perfil d-none">
 <!-- VISUALIZAR GRUPO: para Control Escolar, Director y Subdirector (eligen cualquier grupo) -->
 <div id="bloque-visualizar-grupo" class="mb-3">
 <label class="form-label mb-2 text-uppercase fs-6">Visualizar Grupo:</label>
 <div class="row g-2">
 @foreach([1,2,3] as $g)
 <div class="col-md-4">
 <label class="form-label small mb-1">Grado {{ $g }}</label>
 <select id="sel-grado-{{ $g }}" class="form-select form-select-sm shadow-sm" onchange="elegirGrupo({{ $g }},this.value)">
 <option value="" selected disabled>Selecciona el grupo...</option>
 @foreach([1,2,3,4] as $n)<option value="{{ $n }}">Grupo {{ $n }}</option>@endforeach
 </select>
 </div>
 @endforeach
 </div>
 </div>
 <!-- MI GRUPO: solo para el rol Orientador. Su grupo lo asigna Control Escolar, aquí no lo elige. -->
 <div id="bloque-mi-grupo-orientador" class="mb-3 d-none">
 <label class="form-label mb-2 text-uppercase fs-6">Mi Grupo Asignado:</label>
 <div class="p-3 bg-light rounded-3 border d-flex align-items-center gap-3 flex-wrap">
 <div id="sin-grupo-orientador" class="text-danger fw-semibold small d-none">
 Aún no tienes un grupo asignado. Solicita a Control Escolar que te asigne uno.
 </div>
 <div id="con-grupo-orientador" class="d-none w-100">
 <div class="row g-2 align-items-end">
 <div class="col-md-8">
 <label class="form-label small mb-1">Grupo(s) que te corresponden</label>
 <select id="sel-mi-grupo" class="form-select form-select-sm shadow-sm" onchange="elegirMiGrupo(this.value)"></select>
 </div>
 <div class="col-md-4">
 <span class="badge bg-dark">Solo puedes ver tu(s) grupo(s) asignado(s)</span>
 </div>
 </div>
 </div>
 </div>
 </div>
 <!-- COMPARATIVAS EN PORCENTAJE (solo se ven, no se descargan): Orientador = una gráfica por cada grupo suyo; Director y Subdirector = todos los grupos -->
 <div id="bloque-comparativas" class="p-3 bg-white rounded-4 border shadow-sm mb-4 d-none">
 <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2 cab-centrable">
 <h6 class="fw-bold m-0" style="color:#800020" id="titulo-comparativas">Comparativa de asistencia</h6>
 <div class="d-flex align-items-center gap-2 flex-wrap grupo-botones">
 <select id="sel-periodo-cmp" class="form-select form-select-sm" style="width:auto" onchange="renderComparativas()" aria-label="Periodo de la comparativa">
 <option value="hoy" selected>Hoy</option>
 <option value="semana">Semana</option>
 <option value="mes">Mes</option>
 </select>
 <input type="date" id="fecha-cmp" class="form-control form-control-sm" style="width:auto" title="Fecha a consultar (se toma su mes o su semana)" onchange="renderComparativas()">
 </div>
 </div>
 <p class="text-muted small mb-2" id="subtitulo-comparativas"></p>
 <div class="row g-3" id="contenedor-comparativas" oncontextmenu="return false" style="user-select:none;-webkit-user-select:none"></div>
 </div>
 <!-- SOLO CONTROL ESCOLAR: subir lista del grupo elegido arriba -->
 <div id="bloque-listas-orientador" class="p-3 bg-light rounded-4 border shadow-sm mb-4 d-none">
 <h6 class="fw-bold mb-2" style="color:#800020">Subir Lista del Grupo</h6>
 <div class="row g-3 align-items-end">
 <div class="col-md-3"><label class="form-label small">Grupo seleccionado</label><input type="text" id="lbl-grupo-lista" class="form-control form-control-sm" value="Selecciona grado y grupo arriba" readonly></div>
 <div class="col-md-5"><label class="form-label small" id="lbl-archivo-lista">Archivo del turno Matutino (.xlsx/.xls/.csv/.pdf): CURP y nombre</label><input type="file" id="archivo-lista" class="form-control form-control-sm" accept=".xlsx,.xls,.csv,.pdf" multiple></div>
 <div class="col-md-4 d-flex"><button onclick="subirLista()" class="btn btn-vinotinto btn-sm w-100 py-1 fw-semibold btn-accion-restringida" style="max-width:220px">Subir Lista</button></div>
 <div class="col-12">
 <label class="form-label small">Orden de los nombres en el archivo</label>
 <select id="orden-nombre-lista" class="form-select form-select-sm">
 <option value="auto" selected>Detectar solo (si ya trae un orden se respeta; si no, se acomoda con la CURP o se deja como viene)</option>
 <option value="tal-cual">Ya vienen como Apellido paterno, materno y nombre (no cambiar)</option>
 <option value="reordenar">Vienen como Nombre(s) + Apellidos (reordenar a Apellido paterno, materno y nombre)</option>
 </select>
 </div>
 </div>
 </div>
  <!-- SOLO CONTROL ESCOLAR: todos los grupos con alumnos y borrado de varios a la vez -->
 <div id="bloque-grupos-cargados" class="p-3 bg-light rounded-4 border shadow-sm mb-4 d-none">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
 <h6 class="fw-bold mb-0" style="color:#800020">Grupos cargados</h6>
 <div class="d-flex flex-wrap gap-2">
 <button type="button" onclick="grpSeleccionarTodos(true)" class="btn btn-outline-dark btn-sm">Seleccionar todos</button>
 <button type="button" onclick="grpSeleccionarTodos(false)" class="btn btn-outline-secondary btn-sm">Quitar selección</button>
 </div>
 </div>
 <div id="lista-grupos-cargados" class="small"></div>
 <div class="form-check mt-2 small">
 <input class="form-check-input" type="checkbox" id="grp-borrar-config">
 <label class="form-check-label" for="grp-borrar-config">Quitar también el horario y el orientador(a) de esos grupos (si no lo marcas, solo se borran los alumnos)</label>
 </div>
 <div class="d-flex flex-wrap gap-2 mt-2">
 <button type="button" id="btn-grp-borrar-sel" onclick="borrarGruposCargados(false)" class="btn btn-outline-danger btn-sm py-2 px-3 fw-semibold" disabled>Borrar seleccionados</button>
 <button type="button" onclick="borrarGruposCargados(true)" class="btn btn-danger btn-sm py-2 px-3 fw-semibold">Borrar todos los grupos del turno</button>
 </div>
 </div>
 <!-- SOLO CONTROL ESCOLAR: dar de alta a los orientadores (con su grado, grupo y turno) -->
 <div id="bloque-orientadores-control" class="p-3 bg-light rounded-4 border shadow-sm mb-4 d-none">
 <h6 class="fw-bold mb-2" style="color:#800020">Subir Lista de Orientadores</h6>
 <div class="row g-3 align-items-end mb-2">
 <div class="col-md-8"><label class="form-label small" id="lbl-archivo-orientadores">Archivo del turno Matutino (.xlsx/.xls/.csv/.pdf): Nombre completo, Grado, Grupo y Turno, en cualquier orden (el turno es opcional; si no lo pones se usa Matutino)</label><input type="file" id="archivo-orientadores" class="form-control form-control-sm" accept=".xlsx,.xls,.csv,.pdf" multiple></div>
 <div class="col-md-4"><button onclick="subirOrientadores()" class="btn btn-vinotinto btn-sm w-100 py-2 fw-semibold">Subir Orientadores</button></div>
 </div>
 <div id="resumen-orientadores" class="small text-muted"></div>
 <div id="estado-sync-orientadores" class="small mt-1"></div>
 <div id="lista-orientadores-actual" class="small mt-2"></div>
 </div>
 <!-- SOLO CONTROL ESCOLAR: horario de entrada/salida y orientador del grupo -->
 <div id="bloque-horario-control" class="p-3 bg-light rounded-4 border shadow-sm mb-4 d-none">
 <h6 class="fw-bold mb-2" style="color:#800020">Horario y Orientador(a) del Grupo <span class="badge bg-secondary ms-2 align-middle txt-turno-activo">Matutino</span></h6>
 <p class="small text-muted mb-0">Ajusta aquí el horario y las tolerancias de cada grupo. El lector fijo y el teléfono los leen solos al escanear el QR y deciden si es entrada o salida.</p>
 <div id="resumen-horario-grupo" class="mt-2 small text-muted"></div>
 <div id="lista-horarios-actual" class="small mt-3"></div>
 </div>
 <!-- Cámara (orientador / director / subdirector) -->
 <div id="bloque-camara-orientador" class="p-3 bg-light rounded-4 border mb-4 text-center">
 <h6 class="fw-bold mb-3 text-uppercase" style="color:#800020">Cámara de Escaneo (Entradas y Salidas)</h6>
 <!-- CAMBIO: cualquier orientador puede registrar entrada o salida de cualquier alumno -->
 <div class="d-flex justify-content-center gap-2 mb-1 flex-wrap">
 <button onclick="setModoOrient('Entrada')" id="btn-orient-entrada" class="btn btn-outline-dark bg-white px-3 py-2 fw-semibold shadow-sm small">Entrada</button>
 <button onclick="setModoOrient('Salida')" id="btn-orient-salida" class="btn btn-outline-dark bg-white px-3 py-2 fw-semibold shadow-sm small">Salida</button>
 </div>
 <p id="txt-modo-orient" class="small fw-semibold mb-3" style="color:#0b6b3a" role="status" aria-live="polite">Modo AUTOMÁTICO: el sistema detecta el grupo del alumno y registra solo si es entrada o salida según su horario.</p>
 <div class="camera-box-ref mb-2 border shadow-sm">
 <div class="cam-ph text-center text-warning"><span class="d-block small">Escáner apagado</span></div>
 <div id="cam-orient" style="width:100%"></div>
 </div>
 <div id="res-cam-orient" class="res-scan mb-2" role="status" aria-live="polite"></div>
 <div id="aviso-camara-bloqueada" class="small text-danger fw-semibold mb-2 d-none">Necesitas autorización de Control Escolar para usar la cámara.</div>
 <button onclick="activarCamaraOrientador()" id="btn-activar-camara-orientador" class="btn btn-vinotinto px-4 py-2 rounded-pill shadow-sm small btn-accion-restringida">Activar Cámara</button>
 <button onclick="detener('cam-orient')" class="btn btn-dark py-2 px-3 rounded-pill small">Apagar</button>
 </div>
 <div id="bloque-buscador-orientador" class="row g-3 mb-4 bg-light p-3 rounded-3 border">
 <div class="col-md-5"><label class="form-label">Buscador de Alumno</label><input type="text" id="buscador-alumno" class="form-control shadow-sm" placeholder="Ej. Maria Jose..." oninput="renderTablaPronto()"></div>
 <div class="col-md-4"><label class="form-label">Calendario (fecha a consultar)</label><input type="date" id="calendario-orientador" class="form-control shadow-sm" onchange="renderTabla()"></div>
 <div class="col-md-3">
 <label class="form-label">Período del reporte</label>
 <select id="sel-periodo-reporte" class="form-select shadow-sm">
 <option value="dia">Día</option>
 <option value="semana" selected>Semana</option>
 <option value="mes">Mes</option>
 </select>
 </div>
 <div class="col-12 d-flex justify-content-end gap-2 flex-wrap botones-descarga-reporte">
 <button onclick="descargarReporte('Excel')" class="btn btn-success px-4 py-2 fw-semibold shadow-sm small btn-accion-restringida">Descargar Excel</button>
 <button onclick="descargarReporte('PDF')" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm small btn-accion-restringida">Descargar PDF</button>
 </div>
 </div>
 <div id="bloque-tabla-orientador">
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 cab-centrable">
 <h6 class="fw-bold m-0" id="titulo-tabla-orientador">Turno Matutino</h6>
 <div class="d-flex gap-2 flex-wrap grupo-botones">
 <div class="w-100 small text-muted" id="nota-descarga-busqueda">Si escribes un nombre en el Buscador de Alumno, se descarga solo el historial de ese alumno.</div>
 </div>
 </div>
 <div class="table-responsive bg-white rounded-3 p-2 border shadow-sm mb-4">
 <table class="table table-striped table-hover align-middle mb-0 small">
 <thead class="table-dark"><tr><th>Matrícula / QR</th><th>Alumno</th><th>Grado</th><th>Grupo</th><th>Entrada</th><th>Salida</th><th>Retardo entrada</th><th>Retardo salida</th><th>Estatus</th><th>Orientador(a)</th><th class="text-center">Acción</th></tr></thead>
 <tbody id="tabla-cuerpo-orientador"></tbody>
 </table>
 </div>
</div>
<!-- SOLO CONTROL ESCOLAR: mantenimiento (respaldo y fin de ciclo), en una sección aparte que se abre solo cuando se necesita -->
 <details id="bloque-mantenimiento" class="mb-4 d-none" ontoggle="if (this.open) { cargarEstadoRespaldo(); renderCiclo(); }">
 <summary class="p-3 bg-white rounded-4 border shadow-sm fw-bold" style="cursor:pointer;color:#800020">Mantenimiento: respaldo de la base de datos y fin de ciclo escolar</summary>
 <div class="pt-3">
  <!-- SOLO CONTROL ESCOLAR: respaldos de la base de datos -->
 <div id="bloque-respaldos" class="p-3 bg-light rounded-4 border shadow-sm mb-3">
 <h6 class="fw-bold mb-1" style="color:#800020">Respaldo de la base de datos</h6>
 <div class="small text-muted mb-2">Descarga una copia completa (alumnos, asistencias, grupos, horarios y cuentas) y guárdala en un lugar seguro. Hazlo con frecuencia y siempre antes de borrar datos.</div>
 <div id="resp-estado" class="small mb-2 text-muted">Consultando…</div>
 <div class="d-flex flex-wrap gap-2">
 <button type="button" id="btn-resp-descargar" onclick="descargarRespaldo()" class="btn btn-outline-dark btn-sm py-2 px-3 fw-semibold">Descargar respaldo ahora</button>
 </div>
 </div>
  <!-- SOLO CONTROL ESCOLAR: fin de ciclo, borrar definitivamente a los egresados (3.er grado) -->
 <div id="bloque-ciclo" class="p-3 bg-light rounded-4 border border-danger-subtle shadow-sm mb-3">
 <h6 class="fw-bold mb-1" style="color:#800020">Fin de ciclo escolar: borrar egresados</h6>
 <div class="small text-muted mb-2">Borra <b>de forma definitiva</b> a los alumnos de 3.er grado (egresados) y todas sus asistencias. Sus QR dejan de funcionar y sus datos ya no se guardan. Antes de borrar tienes que descargar un respaldo.</div>
 <div id="ciclo-lista" class="small mb-2"></div>
 <div class="form-check small mb-2">
 <input class="form-check-input" type="checkbox" id="ciclo-config" checked>
 <label class="form-check-label" for="ciclo-config">Quitar también el horario y el orientador(a) de esos grupos</label>
 </div>
 <div class="d-flex flex-wrap gap-2 mb-2">
 <button type="button" onclick="descargarRespaldo()" class="btn btn-outline-dark btn-sm py-2 px-3 fw-semibold">1. Descargar respaldo antes de borrar</button>
 <span id="ciclo-respaldo-ok" class="small text-success align-self-center d-none">✓ Respaldo descargado</span>
 </div>
 <div class="row g-2 align-items-end">
 <div class="col-md-6"><label class="form-label small mb-1" for="ciclo-frase">2. Para confirmar escribe <b>BORRAR EGRESADOS</b></label><input type="text" id="ciclo-frase" class="form-control form-control-sm" autocomplete="off" oninput="renderCiclo()"></div>
 <div class="col-md-6"><button type="button" id="btn-ciclo-borrar" onclick="cerrarCicloEscolar()" class="btn btn-danger btn-sm py-2 px-3 fw-semibold w-100" disabled>Borrar egresados definitivamente</button></div>
 </div>
 <div id="ciclo-msg" class="small mt-2"></div>
 </div>
 </div>
 </details>
</div>
<!-- ===== 4. CONTROL ESCOLAR ===== -->
<div id="panel-control" class="panel-perfil d-none">
 <div class="row text-center mb-4 g-3">
 <div class="col-md-4"><div class="p-3 bg-white rounded-4 border shadow-sm"><span class="text-muted d-block fw-bold small mb-1">TOTAL ALUMNOS</span><h3 class="fw-bold mb-0" id="st-total">0</h3></div></div>
 <div class="col-md-4"><div class="p-3 bg-white rounded-4 border shadow-sm"><span class="text-muted d-block fw-bold small mb-1">ASISTENCIAS DE HOY</span><h3 class="fw-bold text-success mb-0" id="st-asis">0</h3></div></div>
 <div class="col-md-4"><div class="p-3 bg-white rounded-4 border shadow-sm"><span class="text-muted d-block fw-bold small mb-1">RETARDOS (ENTRADA Y SALIDA)</span><h3 class="fw-bold text-primary mb-0" id="st-ret">0</h3></div></div>
 </div>
 <div class="p-4 bg-white rounded-4 border shadow-sm mb-4">
 <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2 cab-centrable">
 <h6 class="fw-bold m-0" style="color:#800020">Gráficas Comparativas y Estadísticas</h6>
 <div class="d-flex align-items-center gap-2 flex-wrap grupo-botones">
 <select id="sel-turno-stats" class="form-select form-select-sm d-none" style="width:auto" aria-label="Turno de las gráficas" onchange="cambiarTurnoStats(this.value)">
 <option value="Matutino">Turno Matutino</option>
 <option value="Vespertino">Turno Vespertino</option>
 </select>
 <select id="sel-periodo-stats" class="form-select form-select-sm" style="width:auto" onchange="renderStats()">
 <option value="hoy" selected>Hoy</option>
 <option value="semana">Semana</option>
 <option value="mes">Mes</option>
 </select>
 <input type="date" id="calendario-stats" class="form-control form-control-sm" style="width:auto" title="Fecha a consultar (se toma su mes o su semana)" onchange="renderStats()">
 <button onclick="descargarGraficas('Excel')" class="btn btn-success px-4 py-2 fw-semibold shadow-sm small btn-accion-restringida btn-descarga-stats">Excel</button>
 <button onclick="descargarGraficas('PDF')" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm small btn-accion-restringida btn-descarga-stats">PDF</button>
 </div>
 </div>
 <p class="text-muted small mb-2" id="subtitulo-periodo-stats">Estadísticas de asistencia -Hoy</p>
 <p id="p-se-descargara" class="small mb-2"><span class="fw-semibold" style="color:#800020">Se descargará:</span> <span id="lbl-descarga-seleccion" class="fw-semibold">Estadísticas generales (todos los grados)</span></p>
 <div class="mb-3" style="max-width:640px;margin:0 auto"><canvas id="grafica-asistencias" height="220"></canvas></div>
 <div class="row text-center g-3" id="stats-grados"></div>
 <!-- Al elegir un grado arriba se muestra aquí su comparativa por grupo (en porcentaje) del turno en pantalla; se ve siempre, se descarga solo con autorización -->
 <div id="bloque-cmp-grado" class="mt-3 d-none">
  <div class="border rounded-3 p-2 bg-white" style="max-width:760px;margin:0 auto"><canvas id="grafica-cmp-grado" height="240"></canvas></div>
  <div id="detalle-cmp-grado" class="small text-muted text-center mt-2"></div>
 </div>
 </div>

<div id="bloque-permisos-roles" class="p-4 bg-white rounded-4 border shadow-sm mb-4 d-none">
 <h6 class="fw-bold mb-2" style="color:#800020">Permisos y Roles</h6>
 <div class="row g-3 align-items-end">
 <div class="col-md-4"><label class="form-label small">Rol</label>
 <select id="select-rol-permiso" class="form-select form-select-sm">
 <option value="director">Director</option>
 <option value="subdirector">Subdirector</option>
 </select>
 </div>
 <div class="col-md-5"><label class="form-label small">Tarea a realizar</label>
 <select id="select-tarea-permiso" class="form-select form-select-sm">
 <option value="ver">Solo visualizar</option>
 <option value="editar">Puede editar / realizar acciones (incluye cámara)</option>
 </select>
 </div>
 <div class="col-md-3"><button onclick="guardarPermisoRol()" class="btn btn-vinotinto btn-sm w-100 py-2 fw-semibold">Guardar</button></div>
 </div>
 <div id="resumen-permisos" class="mt-3 small text-muted"></div>
 </div>

<div id="bloque-claves" class="p-4 bg-white rounded-4 border shadow-sm mb-4 d-none">
 <h6 class="fw-bold mb-2" style="color:#800020">Contraseñas</h6>
 <div class="fw-semibold small mb-2" style="color:#800020">Roles</div>
 <div id="botones-roles-clave" class="d-flex flex-wrap gap-2 mb-2"></div>
 <div id="resumen-bloqueadas" class="mt-3 small"></div>

 <div id="panel-cuenta-clave" class="mt-3 p-3 rounded-3 d-none" style="background:#fdf8f8;border:1px solid #eee">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
   <div><span class="fw-bold" id="panel-titulo"></span> <span id="panel-estado" class="ms-1"></span></div>
   <div class="d-flex flex-wrap gap-2">
    <button type="button" id="btn-borrar-clave" onclick="borrarClaveCuenta()" class="btn btn-outline-danger btn-sm">Borrar contraseña</button>
    <button type="button" id="btn-desbloquear-clave" onclick="desbloquearCuenta()" class="btn btn-outline-secondary btn-sm d-none">Desbloquear sin cambiar</button>
    <button type="button" id="btn-quitar-clave" onclick="quitarClaveOrientador()" class="btn btn-outline-secondary btn-sm d-none" title="El orientador vuelve a entrar con la contraseña general">Quitar propia</button>
   </div>
  </div>
  <div class="small text-muted mb-3" id="panel-ayuda"></div>
  <div class="row g-3 align-items-end">
   <div class="col-md-12 d-none" id="campo-clave-actual"><label class="form-label small">Contraseña actual</label>
    <input type="password" id="clave-actual" class="form-control form-control-sm" autocomplete="current-password">
   </div>
   <div class="col-md-4"><label class="form-label small">Contraseña nueva</label>
    <input type="password" id="clave-nueva" class="form-control form-control-sm" autocomplete="new-password" maxlength="72" oninput="revisarRequisitosClave()">
   </div>
   <div class="col-md-4"><label class="form-label small">Repite la contraseña nueva</label>
    <input type="password" id="clave-confirmar" class="form-control form-control-sm" autocomplete="new-password" maxlength="72" oninput="revisarRequisitosClave()">
   </div>
   <div class="col-lg-4 d-flex flex-wrap gap-2">
    <button type="button" onclick="generarClave()" class="btn btn-outline-dark btn-sm" title="Crea una contraseña segura al azar">Generar</button>
    <button type="button" onclick="guardarClave()" class="btn btn-vinotinto btn-sm">Guardar</button>
    <button type="button" id="btn-generar-guardar" onclick="generarYGuardar()" class="btn btn-success btn-sm d-none" title="Crea una contraseña al azar, la guarda y la deja lista para entregar (no hace falta borrar la anterior)">Generar y guardar</button>
   </div>
  </div>
  <div class="form-check mt-2 small"><input class="form-check-input" type="checkbox" id="ver-claves" onchange="verClavesNuevas()"><label class="form-check-label" for="ver-claves">Mostrar lo que escribo</label></div>
  <div class="mt-3 p-3 rounded-3 small bg-white" style="border:1px solid #eee">
   <div class="fw-semibold mb-1" style="color:#800020">Cómo hacer una contraseña segura</div>
   <ul class="list-unstyled mb-2" id="requisitos-clave">
    <li data-req="largo"><span class="casilla" aria-hidden="true"></span>Mínimo 8 caracteres (máximo 72).</li>
    <li data-req="mayus"><span class="casilla" aria-hidden="true"></span>Una letra mayúscula y una minúscula.</li>
    <li data-req="numero"><span class="casilla" aria-hidden="true"></span>Al menos un número.</li>
    <li data-req="espacios"><span class="casilla" aria-hidden="true"></span>Sin espacios.</li>
    <li data-req="especial"><span class="casilla" aria-hidden="true"></span>Solo letras y números: sin caracteres especiales (@ # $ % & * . - _ ! ?) ni acentos.</li>
    <li data-req="escuela"><span class="casilla" aria-hidden="true"></span>Sin el nombre de la escuela ni la clave inicial (prepa06, epo6).</li>
    <li data-req="igual"><span class="casilla" aria-hidden="true"></span>Las dos casillas deben coincidir.</li>
   </ul>
  </div>
  <div id="entrega-clave" class="mt-3 p-3 rounded-3 d-none" style="background:#eef7f0;border:1px solid #b7dcc0">
   <div class="fw-semibold mb-1" style="color:#0f5132">Contraseña lista para entregar</div>
   <div class="small mb-2">Para: <b id="entrega-para"></b> · Correo: <span id="entrega-correo"></span></div>
   <div class="d-flex flex-wrap align-items-center gap-2">
    <code id="entrega-clave-texto" class="fs-5 px-3 py-1 bg-white rounded border" style="user-select:all"></code>
    <button type="button" onclick="copiarEntrega()" class="btn btn-outline-success btn-sm">Copiar</button>
    <button type="button" onclick="imprimirEntrega()" class="btn btn-outline-success btn-sm">Imprimir hoja de entrega</button>
    <button type="button" onclick="ocultarEntrega()" class="btn btn-success btn-sm">Ya la entregué</button>
   </div>
   <div class="small text-muted mt-2">Entrégala en persona. Esta es la única vez que se muestra: el sistema solo guarda su versión cifrada.</div>
  </div>
 </div>
 <div id="resumen-claves" class="mt-3 small text-muted"></div>
</div>
</div>
<div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
 <button onclick="regresarPanel()" id="btn-regresar-panel" class="btn btn-vinotinto px-4 rounded-pill fw-semibold shadow-sm d-none">Regresar</button>
 <button onclick="cerrarSesion()" class="btn btn-dark px-4 rounded-pill fw-semibold shadow-sm ms-auto">Cerrar Sesión</button>
</div>
</div>
</div>
<div id="burbujas-claves" class="burbujas-claves"></div>
<div id="modal-cuenta" class="modal-cuenta d-none" role="dialog" aria-modal="true" aria-labelledby="modal-cuenta-titulo">
 <div class="modal-cuenta-caja">
    <h5 id="modal-cuenta-titulo"></h5>
  <p id="modal-cuenta-texto"></p>
  <div id="modal-cuenta-botones" class="d-flex gap-2 justify-content-center flex-wrap"></div>
 </div>
</div>
<div id="canvas-temporal" style="position:absolute;left:-9999px;top:-9999px;"></div>
<script src="{{ asset('vendor/jquery.min.js') }}"></script>
<script>
/*
 * Librerías pesadas: se cargan en segundo plano para que la pantalla aparezca de inmediato (el modo sin internet las guarda,
 * así que desde la segunda visita salen del propio equipo). Cuando están listas se avisa con libsOk().
 */
(function(){
 const base = "{{ asset('vendor') }}/";
 window.SICA_VENDOR_BASE = base;   // la reducción de PDF baja pdf-lib solo cuando hace falta, desde esta misma ruta
 const grupos = [
  ['jszip.min.js', 'qrious.min.js', 'sica-docx.js', 'sica-compresion.js'],   // lo mínimo para dibujar credenciales (lector de Word + QR) y reducir el peso de lo que se sube
  ['html5-qrcode.min.js', 'chart.umd.min.js'],                        // escáner y gráficas
  ['xlsx.full.min.js', 'exceljs.min.js', 'jspdf.umd.min.js', 'pdf.min.js']   // Excel, Excel con gráficas, PDF y lector de PDF
 ];
 const cargar = (src, baja) => new Promise(ok => {
  const s = document.createElement('script');
  if (baja) s.fetchPriority = 'low';   // Excel, PDF y gráficas bajan en paralelo pero sin quitarle ancho de banda a lo que se ve primero
  s.src = base + src + '?v=21'; s.onload = s.onerror = () => ok();
  document.head.appendChild(s);
 });
 // 1) Primero lo de las credenciales; 2) lo demás se baja en paralelo (antes iban uno tras otro y las plantillas esperaban a TODO)
 // Esperan a que termine de cargar la pantalla (CSS, logo, fondo): así el login aparece y responde primero
 // Todo arranca de inmediato y en paralelo (ya están precargados desde la cabecera); solo autotable espera a jsPDF
 window.SICA_DOCX_LISTO = Promise.all(grupos[0].map(x => cargar(x)));
 // Escáner y gráficas SÍ se ven al entrar (prioridad normal); Excel y PDF solo se usan al descargar (siguen bajando detrás, sin frenar la entrada)
 window.SICA_VISTA_LISTA = Promise.all([window.SICA_DOCX_LISTO].concat(grupos[1].map(x => cargar(x))));
 const resto = Promise.all([
  window.SICA_DOCX_LISTO,
  window.SICA_VISTA_LISTA,
  Promise.all(grupos[2].map(x => cargar(x, true))).then(() => cargar('jspdf.plugin.autotable.min.js', true))   // autotable depende de jsPDF
 ]);
 window.SICA_LIBS_LISTAS = resto.then(() => {
  if (window.Chart) Chart.defaults.devicePixelRatio = Math.max(window.devicePixelRatio || 1, 2);
  if (window.pdfjsLib) pdfjsLib.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.js';
 });
 window.libsOk = function (global) {
  if (typeof window[global] !== 'undefined') return true;
  alert('Todavía se está cargando una herramienta del sistema. Espera unos segundos e inténtalo de nuevo.');
  return false;
 };
})();
</script>
<script>
/*
 * Lo incluye el servidor al abrir la página: quién tiene sesión y la lista de nombres de orientadores.
 * Así, al abrir, NO hace falta pedir /auth/me ni /api/sica/orientadores (el arranque es más rápido).
 * OJO: esto solo sirve para mostrar la pantalla; los permisos reales los decide siempre el servidor.
 */
window.SICA_SESION = @json($sesion ?? null);
window.SICA_ORIENTADORES = @json($orientadoresLogin ?? []);
window.SICA_CLAVES = @json($claves ?? null);   // solo Control Escolar con sesión: el estado de las contraseñas ya se puede mostrar
window.SICA_ESTADO = @json($estado ?? null);   // solo con sesión iniciada: listas, horarios y asistencias ya vienen incluidos en la página
</script>
<script>
/* ============ UNA SESIÓN POR ROL (los 4 roles abiertos a la vez en el mismo navegador) ============
 * Cada pestaña trabaja con UN rol. La URL lleva ese rol (/?rol=control) y todas las peticiones al servidor mandan el encabezado
 * X-Sica-Rol: así el servidor usa la cookie de sesión de ese rol y no la de otra pestaña. Lo que se guarda en el navegador
 * (datos, cola de escaneos, pendientes) también lleva el rol en su nombre para que las pestañas no se pisen entre sí.
 * Solo sirve para elegir la sesión: los permisos reales los decide siempre el servidor. */
const ROLES_SICA = ['control', 'orientador', 'director', 'subdirector', 'lector'];
let ROL_SESION = (function () { try { const r = new URLSearchParams(location.search).get('rol'); return ROLES_SICA.indexOf(r) > -1 ? r : null; } catch (e) { return null; } })();
let SUF_ROL = ROL_SESION ? '_' + ROL_SESION : '';   // al abrir la página sale de la URL; al iniciar o cerrar sesión se cambia con fijarClavesDeRol()
(function () {
 const fetchOriginal = window.fetch.bind(window);
 window.fetch = function (url, opciones) {
  try {
   if (ROL_SESION && typeof url === 'string' && url.indexOf('pulso.php') === -1 && (url.charAt(0) === '/' || url.indexOf(location.origin) === 0)) {
    opciones = Object.assign({}, opciones);
    const h = new Headers(opciones.headers || {});
    h.set('X-Sica-Rol', ROL_SESION);
    opciones.headers = h;
   }
  } catch (e) {}
  return fetchOriginal(url, opciones);
 };
})();
let LS = 'sica_epo6_v4' + SUF_ROL;
const TITULO_BASE = document.title;
/*
 * Limpieza única de los datos guardados en el navegador.
 * Para volver a borrar en el futuro, cambia '_3' por '_4'.
 * (Se subió a _3 porque cambió el formato de las claves de horario y de plantillas: ahora llevan turno.)
 */
const LIMPIEZA = 'sica_epo6_limpieza_3';
if (!localStorage.getItem(LIMPIEZA)) {
 ['', '_control', '_orientador', '_director', '_subdirector', '_lector'].forEach(x => localStorage.removeItem('sica_epo6_v4' + x));
 localStorage.removeItem('sica_epo6_plantilla_oficial');
 localStorage.setItem(LIMPIEZA, '1');
}
// Detecta si se abrió desde un teléfono (cámara trasera, modo "solo escanear" para el orientador)
const ES_MOVIL = /Android|iPhone|iPad|iPod|Mobile|Tablet|Silk|webOS|BlackBerry|Opera Mini/i.test(navigator.userAgent)
 || (/Macintosh/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1) // iPad con iPadOS se identifica como Mac
 || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches); // pantalla táctil (aunque use "sitio de escritorio")
const correosRoles = {orientador:'orientador1@epo6.edu.mx',director:'director@epo6.edu.mx',subdirector:'subdirector@epo6.edu.mx',control:'control.escolar@epo6.edu.mx',lector:'lector.fijo@epo6.edu.mx'};
const CORREOS_ENCARGADO = {Matutino: 'encargado.matutino@epo6.edu.mx', Vespertino: 'encargado.vespertino@epo6.edu.mx'};
let turnoSesion = null;   // turno al que está limitada la sesión (Encargado de Control Escolar); null = sin límite (Secretario Escolar u otros roles)
/* El selector de rol tiene "Secretario Escolar" y "Encargado de Control Escolar" como roles separados; los dos son el rol interno 'control'
   (el Secretario sin límite de turno, el Encargado limitado al turno elegido). rolElegido() devuelve el rol interno. */
const rolElegido = () => { const v = $('#rol-select').val(); return v === 'secretario' ? 'control' : v; };
/* Correo que corresponde al rol elegido: Secretario Escolar, o Encargado (según el turno elegido). */
function correoDeRol(rol) {
 if (rol === 'control' && $('#rol-select').val() !== 'secretario') return CORREOS_ENCARGADO[turnoActivo] || CORREOS_ENCARGADO.Matutino;
 return correosRoles[rol] || '';
}
const nombresRoles = {orientador:'Orientador',director:'Director',subdirector:'Subdirector',control:'Encargado de Control Escolar',lector:'Lector Fijo'};
/* Nombre del rol tal como se muestra: la cuenta de Control Escolar sin límite de turno es el Secretario Escolar; con turno, el Encargado de ese turno */
function nombreRolMostrado(rol) { return (rol === 'control' && !turnoSesion) ? 'Secretario Escolar' : nombresRoles[rol]; }
const ordenPaneles = ['orientador','lector','alumno'];
let db = JSON.parse(localStorage.getItem(LS) || 'null') || {
 permisos: {orientador:'editar', lector:'editar', director:'ver', subdirector:'ver'},
 plantillas: {}, // claveGrupo -> {frente:{img,fmt}, reverso:{img,fmt}} (plantilla propia opcional por grupo)
 horarios: {}, // claveGrupo ("Turno-grado-grupo") -> {entrada, salida, orientadorId, tolEntrada, tolSalida (minutos)}
 orientadores: [], // {id, nombre}
 alumnos: []
};
// Compatibilidad con datos guardados en versiones anteriores
db.plantillas = db.plantillas || {};
db.horarios = db.horarios || {};
db.orientadores = db.orientadores || [];
Object.keys(db.horarios).forEach(k => {
 const h = db.horarios[k];
 if (h && h.orientador && !h.orientadorId) {
 // Migración: si existía un nombre libre de orientador, se crea el registro correspondiente
 let o = db.orientadores.find(x => norm(x.nombre) === norm(h.orientador));
 if (!o) { o = {id: generarId(), nombre: h.orientador}; db.orientadores.push(o); }
 h.orientadorId = o.id;
 }
});
/*
 * Guarda SOLO orientadores y grupos en el servidor (rápido, sin mandar alumnos ni plantillas) y avisa si quedó guardado.
 * Esto hace que los orientadores aparezcan en la pantalla de inicio (lista de nombres) en cualquier equipo.
 */
/* Mientras se guardan orientadores y horarios (o justo después), una consulta de actualización más vieja no debe sobrescribirlos */
let _oriGuardando = 0, _oriUltimoCambio = 0;
let _errorGuardadoOri = '';
let _cadenaOri = Promise.resolve();   // los guardados salen de uno en uno y en orden: el aviso de "guardado" nunca llega antes que el servidor
function guardarOrientadoresServidor() {
 localStorage.setItem(LS, JSON.stringify(db));
 _oriGuardando++; _oriUltimoCambio = Date.now();
 const caja = $('#estado-sync-orientadores');
 caja.removeClass('text-danger text-success').addClass('text-muted').text('Guardando en el servidor…');
 const enviar = () => fetchT('/api/sica/sync', {
  method: 'POST',
  headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''},
  body: JSON.stringify({accion: 'guardar_orientadores', datos: {orientadores: db.orientadores, horarios: db.horarios}})   // se arma al momento de enviar: siempre va lo último
 }, 20000);
 // Si no hubo respuesta (red o servidor ocupado), se reintenta una vez: guardar es seguro de repetir
 const envio = _cadenaOri.then(() => enviar().catch(() => new Promise(ok => setTimeout(ok, 1500)).then(enviar))).then(r => {
  if (r.status === 419) return refrescarCsrf().then(() => Promise.reject('csrf'));
  if (r.status === 401) { sesionExpirada(); return Promise.reject('sesion'); }
  // El servidor explica el motivo (permiso, validación, error): se muestra tal cual en vez de culpar siempre a la conexión
  if (!r.ok) return r.json().catch(() => ({})).then(j => Promise.reject({http: r.status, msg: j && (j.mensaje || j.message)}));
  // Solo cuenta como guardado si el servidor lo confirma ({ok:true})
  return r.json().catch(() => ({ok: true})).then(j => {
   if (j && j.ok === false) return Promise.reject({http: 200, msg: j.mensaje || j.message});
   _errorGuardadoOri = '';
   caja.removeClass('text-muted text-danger').addClass('text-success').text('');   // guardado correcto: el aviso se oculta (los errores sí se siguen mostrando)
   return true;
  });
 }).catch(e => {
  if (e === 'sesion') return false;
  _errorGuardadoOri = e === 'csrf' ? 'la sesión se renovó, inténtalo otra vez'
   : (e && e.http) ? (e.msg || 'el servidor respondió con error ' + e.http)
   : 'sin conexión con el servidor o tardó demasiado';
  const texto = 'No se pudo guardar en el servidor: ' + _errorGuardadoOri + '. Los cambios siguen en este equipo; vuelve a intentarlo.';
  caja.removeClass('text-muted text-success').addClass('text-danger').text('⚠ ' + texto);
  if (!caja.is(':visible')) alert(texto);   // el cuadro emergente solo si el aviso en pantalla no se ve
  return false;
 }).finally(() => { _oriGuardando--; _oriUltimoCambio = Date.now(); });
 _cadenaOri = envio.then(() => {}, () => {});
 return envio;
}
// El teléfono nunca sobrescribe toda la base de datos del servidor: solo envía cada escaneo (registrar_asistencia).
let _temporizadorSave = null;
const save = () => {
 try { localStorage.setItem(LS, JSON.stringify(db)); } catch (e) {}
 if (ES_MOVIL) return;
 // Varias acciones seguidas (subir lista, escanear varios QR...) se envían al servidor todas juntas, de una sola vez.
 // Mientras tanto queda la marca de pendiente: si se cierra la página antes, se envía al volver a abrir.
 try { localStorage.setItem(PEND_TODO, '1'); } catch (e) {}
 clearTimeout(_temporizadorSave);
 acelerarSync();   // se está trabajando: se consulta más seguido durante unos segundos
 _temporizadorSave = setTimeout(() => { _temporizadorSave = null; enviarTodo(); }, 300);
};
/* Envía YA lo guardado (sin esperar el medio segundo de espera de save()). Para acciones grandes y únicas, como subir una lista. */
const guardarYa = () => { if (ES_MOVIL) return; clearTimeout(_temporizadorSave); _temporizadorSave = null; enviarTodo(); };
/*
 * ============ SINCRONIZACIÓN CON EL SERVIDOR (se guarda en la base de datos) ============
 * Envía {accion, datos} a /api/sica/sync (ControlEscolarController@sync).
 * Si el servidor no responde, no muestra error y el sistema sigue funcionando con lo guardado en el navegador.
 */
/* Aviso que NO bloquea la pantalla (a diferencia de alert): sale abajo, se va solo y se puede seguir trabajando o escaneando */
function avisoRapido(mensaje, ms) {
 alert(mensaje);   // todos los avisos de una acción salen como el cuadro del navegador («... dice»)
 return;
 try {
  let cont = document.getElementById('avisos-rapidos');
  if (!cont) {
   cont = document.createElement('div');
   cont.id = 'avisos-rapidos';
   cont.setAttribute('role', 'status'); cont.setAttribute('aria-live', 'polite');
   cont.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:calc(14px + env(safe-area-inset-bottom));z-index:2300;display:flex;flex-direction:column;gap:8px;align-items:center;width:calc(100% - 24px);max-width:520px;pointer-events:none';
   document.body.appendChild(cont);
  }
  const el = document.createElement('div');
  el.textContent = mensaje;
  el.style.cssText = 'pointer-events:auto;background:#1f2937;color:#fff;border-left:5px solid #198754;border-radius:.5rem;padding:.65rem .9rem;font-size:.92rem;box-shadow:0 8px 24px rgba(0,0,0,.3);white-space:pre-line;width:100%;cursor:pointer';
  el.onclick = () => el.remove();
  cont.appendChild(el);
  while (cont.children.length > 3) cont.removeChild(cont.firstChild);
  setTimeout(() => { if (el.parentNode) el.remove(); }, ms || 5000);
 } catch (e) { alert(mensaje); }
}
let _ultimoAvisoPermiso = 0;
function avisoPermiso(mensaje) {
 if (Date.now() - _ultimoAvisoPermiso < 5000) return;   // un solo aviso cada 5 s
 _ultimoAvisoPermiso = Date.now();
 alert(mensaje || 'No tienes permiso para realizar esta acción.');
}
/*
 * Petición con tiempo límite: con señal mala (o con internet "a medias") una petición puede quedarse esperando
 * para siempre y detener la cola de escaneos. Pasados los segundos indicados se corta y cuenta como "sin conexión".
 */
function fetchT(url, opciones, ms) {
 if (typeof AbortController === 'undefined') return fetch(url, opciones);
 const ctl = new AbortController();
 const reloj = setTimeout(() => ctl.abort(), ms || 12000);
 return fetch(url, Object.assign({}, opciones, {signal: ctl.signal}))
  .then(r => { clearTimeout(reloj); return r; }, e => { clearTimeout(reloj); throw e; });
}
/*
 * Pide al modo sin internet que guarde la página de inicio YA CON la sesión iniciada: así, al abrir el sistema sin
 * internet, entra directo (sin esto aparecía "Sin conexión" si no se había recargado la página con internet).
 */
function guardarPaginaOffline() {
 try {
  if (!navigator.serviceWorker) return;
  navigator.serviceWorker.ready.then(reg => { if (reg.active) reg.active.postMessage({tipo: 'guardar-pagina', rol: ROL_SESION}); }).catch(() => {});
 } catch (e) {}
}
let PEND_TODO = 'sica_epo6_pend_todo' + SUF_ROL;   // marca: hay cambios guardados solo en este equipo (se hicieron sin internet)
/*
 * ---- Guardado de todo (alumnos, asistencias, horarios) ----
 * Antes se reenviaba TODA la base (todos los alumnos con todo su historial) en cada cambio: con listas grandes el envío
 * pesaba megas, tardaba y el servidor podía rechazarlo por tamaño sin avisar. Ahora:
 * - solo se envían los alumnos que cambiaron desde la última vez que el servidor los guardó (se compara su "firma"),
 * - y se mandan por lotes chicos, uno tras otro.
 */
const LOTE_ALUMNOS = 250;
const _firmasGuardadas = new Map();   // id del alumno -> firma de lo que ya tiene el servidor
const firmaAlumno = a => JSON.stringify([a.curp, a.nombre, a.grado, a.grupo, a.turno, a.reg]);
let _enviando = false, _hayOtroEnvio = false, _timerReint = null, _demoraReint = 2000;
function _postSyncBase(accion, datos, ms) {
 const cuerpo = JSON.stringify({ accion: accion, datos: datos });
 const una = () => fetchT('/api/sica/sync', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '' },
  body: cuerpo
 }, ms || 60000);
 const pausa = () => new Promise(ok => setTimeout(ok, 600));
 // Un reintento al instante si no hubo respuesta (red) o el servidor falló un momento (5xx): todos los guardados se pueden repetir sin riesgo
 return una().then(r => r.status >= 500 ? pausa().then(una).catch(() => r) : r, () => pausa().then(una))
  .then(r => r.status !== 419 ? r : refrescarCsrf().then(una));   // el código de seguridad venció: se pide otro y se reintenta
}
/*
 * Todo cambio confirmado por el servidor (guardar, borrar, subir lista...) avisa a las otras pestañas de este equipo para que
 * se actualicen AL INSTANTE (sin esperar su próxima consulta), y hace que este equipo consulte más seguido unos segundos.
 */
function _postSync(accion, datos, ms) {
 return _postSyncBase(accion, datos, ms).then(r => { if (r && r.ok) { acelerarSync(); avisarEstado(); } return r; });
}
/* sinVacios = true: si no hay ningún alumno distinto al del servidor, no manda nada. Devuelve true o false al terminar. */
function enviarTodo(sinVacios) {
 if (_enviando) { _hayOtroEnvio = true; return Promise.resolve(false); }
 const cambiados = db.alumnos.filter(a => _firmasGuardadas.get(a.id) !== firmaAlumno(a));
 if (!cambiados.length && sinVacios) { if (!_temporizadorSave) localStorage.removeItem(PEND_TODO); return Promise.resolve(true); }
 _enviando = true;
 const lotes = [];
 for (let i = 0; i < cambiados.length; i += LOTE_ALUMNOS) lotes.push(cambiados.slice(i, i + LOTE_ALUMNOS));
 if (!lotes.length) lotes.push([]);
 const hayPlantillas = db.plantillas && Object.keys(db.plantillas).length;
 let fallo = false, noReint = false;
 return lotes.reduce((prev, lote, n) => prev.then(() => {
  if (fallo) return;
  // Orientadores y horarios solo en el primer lote: los demás van más ligeros y el servidor no repite ese trabajo
  const datos = {orientadores: n === 0 ? db.orientadores : [], horarios: n === 0 ? db.horarios : {}, plantillas: n === 0 && hayPlantillas ? db.plantillas : {}, alumnos: lote};
  return _postSync('guardar_todo', datos).then(r => {
   if (r.status === 401) { fallo = true; noReint = true; sesionExpirada(); return; }
   if (r.status === 403) { fallo = true; noReint = true; localStorage.removeItem(PEND_TODO); return r.json().then(d => avisoPermiso(d && d.mensaje)).catch(() => avisoPermiso()); }
   if (!r.ok) { fallo = true; return; }
   lote.forEach(a => { _firmasGuardadas.set(a.id, firmaAlumno(a)); a.enServidor = true; a.enServidorTs = Date.now(); });
  });
 }), Promise.resolve()).catch(() => { fallo = true; }).then(() => {
  _enviando = false;
  if (!fallo) _demoraReint = 2000;
  else if (!noReint && !_timerReint) {   // falló (red o servidor): se reintenta solo, esperando cada vez un poco más (2, 4, 8… hasta 20 s)
   const d = _demoraReint; _demoraReint = Math.min(d * 2, 20000);
   _timerReint = setTimeout(() => { _timerReint = null; enviarTodo(); }, d);
  }
  if (!fallo && !_temporizadorSave) localStorage.removeItem(PEND_TODO);
  else if (fallo && localStorage.getItem(PEND_TODO) !== null) { /* se queda pendiente y se reintenta solo */ }
  if (_hayOtroEnvio) { _hayOtroEnvio = false; setTimeout(() => enviarTodo(), 200); }
  return !fallo;
 });
}
function sincronizarConServidor(accion, datos, reintento) {
 if (accion === 'guardar_todo') { enviarTodo(); return; }
 try {
  _postSync(accion, datos, 30000).then(r => {
   if (r.status === 401) { sesionExpirada(); return; }
   if (r.status === 403) return r.json().then(d => avisoPermiso(d && d.mensaje)).catch(() => avisoPermiso());
  }).catch(() => { /* sin conexión: lo guardado en el navegador sigue funcionando */ });
 } catch (err) { /* si el navegador no puede hacer peticiones: se ignora */ }
}
/*
 * Mezcla los datos del servidor con los de este equipo sin perder entradas/salidas ya registradas.
 * Los alumnos se emparejan por CURP (el id del servidor es distinto al id de este equipo).
 */
function fusionarServidor(s, inicioConsulta) {
 if (!s || !Array.isArray(s.alumnos)) return;
 let corregidos = 0;
 const clv = a => a.curp ? 'c:' + a.curp : 'i:' + a.id;
 const locales = new Map(db.alumnos.map(a => [clv(a), a])), claves = new Set();
 const lista = s.alumnos.map(sa => {
  claves.add(clv(sa)); sa.reg = sa.reg || {}; sa.enServidor = true;
  const firmaServidor = firmaAlumno(sa);   // lo que el servidor ya tiene de este alumno (antes de mezclar lo local)
  if (sa.curp) { const ok = acomodarConCurp(sa.nombre, sa.curp); if (ok !== sa.nombre) { sa.nombre = ok; corregidos++; } }   // nombres viejos: se acomodan solos
  const la = locales.get(clv(sa));
  if (la) {
   sa.id = la.id;
   if (la.reg) Object.keys(la.reg).forEach(f => {
    const l = la.reg[f], r = sa.reg[f] = sa.reg[f] || {};
    if (l.entrada && !r.entrada) r.entrada = l.entrada;
    if (l.salida && !r.salida) r.salida = l.salida;
   });
  }
  _firmasGuardadas.set(sa.id, firmaServidor);
  return sa;
 });
 // Se conservan los locales aún no enviados; los que ya estuvieron en el servidor y ya no están (eliminados) se quitan
 // (un alumno guardado DESPUÉS de empezar esta consulta no se quita: la respuesta es anterior a su guardado)
 db.alumnos = lista.concat(db.alumnos.filter(a => !claves.has(clv(a)) && (!a.enServidor || (inicioConsulta && a.enServidorTs > inicioConsulta))));
 const oriProtegidos = _oriGuardando > 0 || _oriUltimoCambio > (inicioConsulta || 0);
 if (s.horarios && !oriProtegidos) db.horarios = s.horarios;
 if (s.orientadores && !oriProtegidos) db.orientadores = s.orientadores;
 if (s.permisos) db.permisos = Object.assign({}, s.permisos, {orientador: 'editar'});   // el orientador siempre descarga listas y usa la cámara: ya no se configura aquí
 if (s.qrClave) db.qrClave = s.qrClave;
 localStorage.setItem(LS, JSON.stringify(db));
 if (corregidos && rolActivo === 'control' && !ES_MOVIL) setTimeout(guardarYa, 0);   // la corrección de nombres queda guardada en el servidor
}
/* Control Escolar: lo que tenga este equipo y aún no esté en el servidor se sube SOLO (sin respaldos manuales). */
let _autoSubiendo = false;
function pintarEstadoDatos() {}   // (ya no hay recuadro de estado; la subida automática sigue funcionando)
function autoSubirPendientes() {
 if (rolActivo !== 'control' || ES_MOVIL) return;
 const faltan = db.alumnos.filter(a => !a.enServidor).length;
 if (!faltan) return;
 if (_autoSubiendo) return;
 _autoSubiendo = true;
 enviarTodo(true).then(() => { _autoSubiendo = false; });
}
/* Pide un código de seguridad (token CSRF) nuevo (cuando la sesión venció, el anterior ya no sirve) */
function refrescarCsrf() {
 return fetchT('/auth/me', {headers:{'Accept':'application/json'}}, 8000)
 .then(r => r.json())
 .then(d => { if (d && d.csrf) $('meta[name="csrf-token"]').attr('content', d.csrf); })
 .catch(() => {});
}
/* Lista de nombres de orientadores para la pantalla de inicio de sesión (no incluye alumnos ni CURP) */
function cargarOrientadoresLogin() {
 return fetch('/api/sica/orientadores', {headers:{'Accept':'application/json'}})
 .then(r => r.ok ? r.json() : null)
 .then(lista => {
 if (!Array.isArray(lista)) return;
 db.orientadores = lista;
 localStorage.setItem(LS, JSON.stringify(db));
 if (!rolActivo && !$('#select-orientador-login').val()) actualizarCredenciales();
 })
 .catch(() => {});
}
/* El servidor respondió 401: no hay sesión (nunca se inició o ya venció) */
function sesionExpirada() {
 if (rolActivo) {
 alert('Tu sesión expiró. Vuelve a iniciar sesión.');
 cerrarSesion();
 } else {
 refrescarCsrf();
 cargarOrientadoresLogin();
 }
}
/* Descarga el estado del servidor (listas, CURPs, horarios, asistencias de todos los dispositivos) */
function cargarDesdeServidor() {
 // Si se hicieron cambios sin internet, primero se envían; así la descarga no los pisa con datos viejos del servidor
 if (!ES_MOVIL && rolActivo && localStorage.getItem(PEND_TODO) && !_temporizadorSave) {
  return enviarTodo(true)
  .then(() => localStorage.getItem(PEND_TODO) ? null : descargarEstadoServidor());
 }
 return descargarEstadoServidor();
}
/*
 * El navegador convierte solo las respuestas "sin cambios" (304) en respuestas normales (200) y entregaba todos los datos cada 3 s: había que leerlos,
 * mezclarlos, guardarlos y redibujar la tabla aunque nada hubiera cambiado. Ahora se manda la marca de versión (ETag) a mano
 * (cache:'no-store') para recibir de verdad el "sin cambios" y no hacer nada cuando no hay cambios.
 */
let _etagEstado = null, _descargandoEstado = false, _repetirEstado = false;
function descargarEstadoServidor() {
 // No se amontonan consultas si el servidor tarda; pero si llegó un aviso de cambio mientras tanto, se repite al terminar (no se pierde)
 if (_descargandoEstado) { _repetirEstado = true; return Promise.resolve(); }
 _descargandoEstado = true;
 const inicioConsulta = Date.now();
 const cab = {'Accept':'application/json'};
 if (_etagEstado) cab['If-None-Match'] = _etagEstado;
 return fetchT('/api/sica/estado', {headers: cab, cache: 'no-store'}, 15000)
  .then(r => {
   if (r.status === 401) { sesionExpirada(); return null; }
   if (r.status === 304) { autoSubirPendientes(); setTimeout(precalentarIndiceQr, 0); return null; }   // sin cambios en el servidor (y el lector queda listo para el siguiente escaneo)
   if (!r.ok) return null;
   const et = r.headers.get('ETag');
   return r.json().then(d => { _etagEstado = et; return d; });
  })
  .then(s => {
   _descargandoEstado = false;
   if (_repetirEstado) { _repetirEstado = false; setTimeout(pedirEstadoYa, 0); }
   if (!s) return;
   fusionarServidor(s, inicioConsulta);
   setTimeout(precalentarIndiceQr, 0);   // la lista de alumnos cambió: el índice del lector se rehace YA, no en el siguiente escaneo
   acelerarSync(6000);   // hubo cambios: seguramente vienen más (una fila de alumnos escaneando, una lista que se sube...)
   autoSubirPendientes();
   if (orientadorActivo) {
    orientadorActivo = db.orientadores.find(o => o.id === orientadorActivo.id) || orientadorActivo;
    const gruposAntes = JSON.stringify(gruposDelOrientador);
    gruposDelOrientador = calcularGruposOrientador(orientadorActivo.id);
    // Control Escolar asignó (o cambió) el grupo mientras este equipo ya estaba dentro: se actualiza la lista de grupos
    if (rolActivo === 'orientador' && JSON.stringify(gruposDelOrientador) !== gruposAntes) {
     const elegido = $('#sel-mi-grupo').val();
     configurarMiGrupoOrientador();
     if (elegido && $('#sel-mi-grupo option[value="' + elegido + '"]').length) { $('#sel-mi-grupo').val(elegido); elegirMiGrupo(elegido); }
    }
   }
   if (rolActivo) {
    renderTabla();
    if (rolActivo === 'control') renderListaOrientadores();
    // Portal del Alumno: si se está viendo la lista de un grupo, se actualiza (alumnos nuevos que subió otra computadora)
    if (credSel && !$('#resultado-credencial-box').hasClass('d-none') && !$('#panel-alumno').hasClass('d-none')) selCred(credSel.grado, credSel.grupo);
   }
   else if (!$('#vista-login').hasClass('d-none') && !$('#select-orientador-login').val()) actualizarCredenciales();
  })
  .catch(() => { _descargandoEstado = false; _repetirEstado = false; });
}
/* El turno se elige en la pantalla de bienvenida. Se recuerda por pestaña (y como respaldo, en el equipo) para que al recargar no se pierda. */
const CCT_TURNO = {Matutino: '15EBH0008G', Vespertino: '15EBH0199N'};
function leerTurnoGuardado(almacen) { try { const t = window[almacen].getItem('sica_turno'); return CCT_TURNO[t] ? t : null; } catch (e) { return null; } }
let turnoMarcado = leerTurnoGuardado('sessionStorage');   // el elegido en ESTA pestaña (null = todavía no elige)
const turnoInicial = turnoMarcado || leerTurnoGuardado('localStorage') || 'Matutino';
let rolActivo = null, turnoActivo = turnoInicial, indicePanelActual = 0, modoEscaneo = 'Auto';
let filtro = null, credSel = null, idEditando = null, chartAsistencias = null, gradoSeleccionado = null;
let turnoCred = turnoInicial; // turno de las credenciales (siempre el mismo que turnoActivo)
let orientadorActivo = null; // {id, nombre} cuando el rol activo es 'orientador'
let gruposDelOrientador = []; // [{turno,grado,grupo}] calculados a partir de db.horarios
const scanners = {}; let ultimo = {t:'', ts:0};
// imagen de la plantilla oficial de cada turno, guardada para no pedirla otra vez (dataURL)
const plantillasDefault = {Matutino:{frente:null, reverso:null}, Vespertino:{frente:null, reverso:null}};
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const norm = t => (t||'').toString().normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
const p2 = n => String(n).padStart(2,'0');
const fechaLocal = d => { d = d || new Date(); return d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate()); };
const hoy = () => fechaLocal();
const horaAhora = () => { const d = new Date(); return p2(d.getHours())+':'+p2(d.getMinutes()); };
/* Hora para mostrar con a. m. / p. m. (ej. "07:05" -> "7:05 a. m.", "20:10" -> "8:10 p. m."). Lo guardado sigue en 24 h. */
const h12 = hm => { const m = /^(\d{1,2}):(\d{2})/.exec(hm || ''); if (!m) return hm; const h = Number(m[1]); return ((h % 12) || 12) + ':' + m[2] + (h < 12 ? ' a. m.' : ' p. m.'); };
const toMin = hm => { const [h,m] = hm.split(':').map(Number); return h*60+m; };
/* Clave de grupo: "Turno-grado-grupo" (ej. "Vespertino-1-2"). Matutino y Vespertino son grupos distintos. */
const claveGrupo = (grado, grupo, turno) => (turno || 'Matutino') + '-' + grado + '-' + grupo;
/* Lee una clave. Acepta también el formato viejo "grado-grupo" (se toma como Matutino). */
const parseClave = k => {
 const p = String(k).split('-');
 return p.length === 2
  ? {turno:'Matutino', grado:Number(p[0]), grupo:Number(p[1])}
  : {turno:p[0], grado:Number(p[1]), grupo:Number(p[2])};
};
const generarId = () => 'id_' + Date.now().toString(36) + Math.random().toString(36).slice(2,7);
const LIM = {Matutino:{retardo:430,fin:840}, Vespertino:{retardo:790,fin:1200}}; // 7:10-14:00 / 13:10-20:00 (por defecto)
const nomGrado = ['', 'Primero', 'Segundo', 'Tercero'];
const ROMANOS = ['', 'I', 'II', 'III', 'IV']; // grupo en número romano para la credencial
/*
 * Tolerancia (minutos) de cada grupo: entrada = pasada la hora límite, todavía no cuenta como retardo (0 si no se configura);
 * salida = pasada la hora de cierre, todavía no cuenta como retardo (30 si no se configura: se escanea la salida justo después del cierre)
 */
const TOL_DEF = {entrada: 0, salida: 30};
const tolDe = (h, k, def) => (h && h[k] != null && h[k] !== '' && !isNaN(h[k])) ? Math.max(0, Number(h[k])) : def;
/* retardo = hora límite de entrada + tolerancia de entrada; fin = hora de cierre + tolerancia de salida */
function limiteDe(a) {
 const h = db.horarios[claveGrupo(a.grado, a.grupo, a.turno)];
 const te = tolDe(h, 'tolEntrada', TOL_DEF.entrada), ts = tolDe(h, 'tolSalida', TOL_DEF.salida);
 if (h && h.entrada && h.salida) return {retardo: toMin(h.entrada) + te, fin: toMin(h.salida) + ts};
 const d = LIM[a.turno] || LIM.Matutino;
 return {retardo: d.retardo + te, fin: d.fin + ts};
}
/* Minutos de retraso del alumno ese día: en la entrada (llegó después del límite + tolerancia) y en la salida
   (salió después del cierre + tolerancia; solo cuando ya escaneó la salida) */
function retrasosDe(a, r, fecha) {
 const res = {entrada: 0, salida: 0, sinSalida: false};
 if (r && !r.entrada && r.salida) { res.salida = Math.max(0, toMin(r.salida) - limiteDe(a).fin); return res; }   // salió sin entrada registrada: igual lleva su retardo de salida
 if (!r || !r.entrada) return res;
 const l = limiteDe(a);
 res.entrada = Math.max(0, toMin(r.entrada) - l.retardo);
 // El retardo de salida se calcula SOLO cuando ya hay salida registrada (entrada y salida): antes de escanear la salida no aparece ningún retardo de salida
 if (r.salida) res.salida = Math.max(0, toMin(r.salida) - l.fin);
 return res;
}
/* Para las estadísticas: cada alumno-día suma en Asistencias (sin ningún retardo) o en Retardo entrada y/o Retardo salida. Sin entrada = no vino. */
function conteoDe(a, f) {
 const r = a.reg[f];
 if (!r || !r.entrada) return {as: 0, re: 0, rs: 0};
 const t = retrasosDe(a, r, f), re = t.entrada > 0 ? 1 : 0, rs = t.salida > 0 ? 1 : 0;
 return {as: (re || rs) ? 0 : 1, re: re, rs: rs};
}
/* Duración: menos de una hora en minutos ("13 min"); de una hora en adelante horas y minutos ("1 hr", "1 hr 15 min", "2 hrs 5 min") */
function durMin(n) {
 n = Math.max(0, Math.round(Number(n) || 0));
 if (n < 60) return n + ' min';
 const h = Math.floor(n / 60), m = n % 60;
 return h + (h === 1 ? ' hr' : ' hrs') + (m ? ' ' + m + ' min' : '');
}
/* Texto de las columnas "Retardo entrada" y "Retardo salida" (tabla, Excel y PDF). "—" = no vino. */
function textoRetardo(a, r, f) {
 if (!r || (!r.entrada && !r.salida)) return {ent: '—', sal: '—', t: {entrada: 0, salida: 0}};
 const t = retrasosDe(a, r, f);
 if (!r.entrada) return {t: t, ent: '—', sal: t.salida > 0 ? durMin(t.salida) : 'Sin retardo'};
 return {t: t,
  ent: t.entrada > 0 ? durMin(t.entrada) : 'Sin retardo',
  sal: t.salida > 0 ? (t.sinSalida ? 'Sin salida (' + durMin(t.salida) + ')' : durMin(t.salida)) : (r.salida ? 'Sin retardo' : 'Pendiente')};
}
function celdasRetardo(a, r, f) {
 const x = textoRetardo(a, r, f);
 return {ent: '<span class="' + (x.t.entrada > 0 ? 'txt-ret-ent' : 'text-muted small') + '">' + esc(x.ent) + '</span>',
         sal: '<span class="' + (x.t.salida > 0 ? 'txt-ret-sal' : 'text-muted small') + '">' + esc(x.sal) + '</span>',
         lateEnt: x.t.entrada > 0, lateSal: x.t.salida > 0};
}
function estatusDe(a, r, fecha) {
 if (r && !r.entrada && r.salida) return retrasosDe(a, r, fecha).salida > 0 ? 'Retardo salida' : 'Sin registro';
 if (!r || !r.entrada) return 'Sin registro';
 const t = retrasosDe(a, r, fecha);
 if (t.entrada > 0 && t.salida > 0) return 'Retardo entrada y salida';
 if (t.salida > 0) return 'Retardo salida';
 return t.entrada > 0 ? 'Retardo entrada' : 'Asistencia';
}
const claseEst = {'Asistencia':'bg-success','Retardo entrada':'bg-ret-ent','Retardo salida':'bg-ret-sal','Sin registro':'bg-sin-reg'};
/* Insignia(s) del estatus; con retardo en la entrada Y en la salida se muestran las dos */
function badgesEstatus(e) {
 return e === 'Retardo entrada y salida'
  ? '<span class="badge bg-ret-ent">Retardo entrada</span> <span class="badge bg-ret-sal">Retardo salida</span>'
  : '<span class="badge ' + claseEst[e] + '">' + e + '</span>';
}
function diasDePeriodo(periodo, ref) {
 ref = ref || hoy();
 const d = new Date(ref + 'T12:00:00');
 if (periodo === 'mes') {
 const anio = d.getFullYear(), mes = d.getMonth(), ultimoDia = new Date(anio, mes+1, 0).getDate();
 return [...Array(ultimoDia)].map((_, i) => fechaLocal(new Date(anio, mes, i+1)));
 }
 if (periodo === 'semana') {
 const dd = new Date(d); dd.setDate(dd.getDate() - ((dd.getDay() + 6) % 7));
 return [...Array(7)].map((_, i) => { const x = new Date(dd); x.setDate(dd.getDate() + i); return fechaLocal(x); });
 }
 return [ref];
}
function tituloPeriodo(periodo, ref) {
 ref = ref || hoy();
 const d = new Date(ref + 'T12:00:00');
 if (periodo === 'mes') return 'Mes de ' + d.toLocaleDateString('es-MX', {month:'long', year:'numeric'});
 if (periodo === 'semana') { const dias = diasDePeriodo('semana', ref); return 'Semana del ' + dias[0] + ' al ' + dias[6]; }
 return 'Hoy (' + ref + ')';
}
/* ============ ORDEN DEL NOMBRE: APELLIDO PATERNO + APELLIDO MATERNO + NOMBRE(S) ============ */
const PARTICULAS = ['de','del','la','las','los','y','e','san','santa','van','von','mc','mac','da','das','dos','di'];
/* Convierte "Nombre(s) Ap. paterno Ap. materno" en "Ap. paterno Ap. materno Nombre(s)".
 Respeta partículas de apellidos compuestos (DE LA CRUZ, DEL RIO, etc.). Es una regla: revisa los casos raros. */
function reordenarNombrePrimero(txt) {
 const p = String(txt).trim().replace(/\s+/g, ' ').split(' ');
 if (p.length < 2) return p.join(' ');
 const tomarApellido = () => {
  const ap = [p.pop()];
  while (p.length > 1 && PARTICULAS.includes(norm(p[p.length - 1]))) ap.unshift(p.pop());
  return ap;
 };
 const ap2 = tomarApellido();
 if (p.length <= 1) return ap2.concat(p).join(' '); // solo un apellido
 const ap1 = tomarApellido();
 return ap1.concat(ap2, p).join(' ');
}
/* fila = renglón del archivo; desde = columna donde empieza el nombre.
 Si vienen 3 columnas de texto, el selector dice en qué orden están:
   "reordenar"  -> Nombre(s) | Apellido paterno | Apellido materno  (queda: paterno materno nombre)
   "tal-cual"   -> Apellido paterno | Apellido materno | Nombre(s)  (queda igual)
 Si viene una sola columna, la reordena o la deja tal cual según el selector.
 Una columna con número o una sola letra (grado, grupo, sexo) no se toma como parte del nombre. */
function armarNombre(fila, desde, modo) {
 const c = [0,1,2].map(i => String(fila[desde + i] == null ? '' : fila[desde + i]).trim());
 const esTexto = t => t.length > 1 && /[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/.test(t) && !/^\d+$/.test(t);
 if (esTexto(c[1]) && esTexto(c[2])) {
  const partes = modo === 'reordenar' ? [c[1], c[2], c[0]] : c;
  return partes.join(' ').replace(/\s+/g, ' ').trim();
 }
 const t = c[0].replace(/\s+/g, ' ');
 return modo === 'reordenar' ? reordenarNombrePrimero(t) : t;
}
/* ---- Acomodar el nombre con ayuda de la CURP ----
   Las primeras 4 letras de la CURP son: inicial del apellido paterno, su primera vocal interna, inicial del materno e inicial del
   nombre. Con eso el sistema sabe cuál palabra es cada cosa aunque la lista venga revuelta ("Aguilar Óscar Pérez" con CURP PEAO...
   queda "Pérez Aguilar Óscar"). Si el nombre ya está bien, no lo cambia. Sin CURP o si no cuadra, lo deja como está. */
const _nombresCurp = new Map();
function acomodarConCurp(nombre, curp) {
 const c = String(curp || '').toUpperCase();
 if (!/^[A-Z]{4}\d{6}/.test(c)) return nombre;
 const llave = nombre + '|' + c.slice(0, 4);
 if (_nombresCurp.has(llave)) return _nombresCurp.get(llave);
 const res = _acomodarConCurp(String(nombre || ''), c);
 if (_nombresCurp.size > 8000) _nombresCurp.clear();
 _nombresCurp.set(llave, res);
 return res;
}
function _acomodarConCurp(nombre, c) {
 const t = nombre.trim().replace(/\s+/g, ' ').split(' ').filter(Boolean);
 if (t.length < 2 || t.length > 9) return nombre;
 const esPart = w => PARTICULAS.includes(norm(w));
 const bloques = []; let pend = [];
 t.forEach(w => { pend.push(w); if (!esPart(w)) { bloques.push(pend); pend = []; } });
 if (pend.length) { if (bloques.length) bloques[bloques.length - 1] = bloques[bloques.length - 1].concat(pend); else return nombre; }
 const n = bloques.length;
 if (n < 2 || n > 7) return nombre;
 const sinAcento = x => x.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
 const ini = w => /^[ñÑ]/.test(w) ? 'X' : sinAcento(w).charAt(0);
 const principal = b => b.find(w => !esPart(w)) || b[0];
 const vocal = w => { const m = sinAcento(w.replace(/^[ñÑ]/, 'X')).slice(1).match(/[AEIOU]/); return m ? m[0] : 'X'; };
 const iniNombre = bs => {
  const ws = [].concat.apply([], bs).filter(w => !esPart(w));
  const quitar = ['maria', 'jose', 'ma', 'ma.', 'j', 'j.'];
  return ini(ws.length > 1 && quitar.indexOf(norm(ws[0])) > -1 ? ws[1] : ws[0]);
 };
 const variantes = c.charAt(2) === 'X' ? [false, true] : [true];
 let mejor = null;
 const probar = perm => {
  variantes.forEach(conMat => {
   const nom = perm.slice(conMat ? 2 : 1);
   if (!nom.length) return;
   const pat = principal(perm[0]);
   if (ini(pat) !== c.charAt(0)) return;
   if (conMat ? ini(principal(perm[1])) !== c.charAt(2) : c.charAt(2) !== 'X') return;
   if (iniNombre(nom) !== c.charAt(3)) return;
   const moved = perm.reduce((k, b, i) => k + (b === bloques[i] ? 0 : 1), 0);
   let inv = 0;   // los nombres de pila conservan su orden original (María José, no José María)
   for (let i = 0; i < nom.length - 1; i++) if (bloques.indexOf(nom[i]) > bloques.indexOf(nom[i + 1])) inv++;
   const punt = (vocal(pat) === c.charAt(1) ? 0 : 100) + moved + inv * 0.5;   // primero la que cuadra con la vocal; luego la que menos mueve
   if (!mejor || punt < mejor.punt) mejor = {punt: punt, perm: perm.slice()};
  });
 };
 const usados = new Array(n).fill(false), actual = [];
 (function permutar() {
  if (actual.length === n) { probar(actual); return; }
  for (let i = 0; i < n; i++) if (!usados[i]) { usados[i] = true; actual.push(bloques[i]); permutar(); actual.pop(); usados[i] = false; }
 })();
 return mejor ? [].concat.apply([], mejor.perm).join(' ') : nombre;
}
/*
 * ============ LECTURA DE ARCHIVOS (Excel / CSV / PDF) ============
 * Un solo lugar para leer listas de nombres: si es .xlsx/.xls/.csv usa SheetJS (como antes);
 * si es .pdf usa pdf.js y trata cada línea de texto del PDF como una fila (una sola columna).
 * callback(filas) recibe una lista de filas, igual que sheet_to_json({header:1}).
 */
/*
 * Varios archivos a la vez: se leen UNO POR UNO (así no se satura la memoria ni se traba la pantalla), a cada uno se le quita su
 * fila de encabezados y todas las filas se juntan en una sola lista. extensiones = tipos de archivo válidos.
 */
const MAX_ARCHIVOS = 30, MAX_MB_ARCHIVO = 30, MAX_MB_TOTAL = 100;   // límites para que el navegador no se trabe
function leerFilasVarios(input, tipos, esEncabezado, callback, onError) {
 // El mismo archivo elegido dos veces (mismo nombre y peso) se lee una sola vez
 const vistos = new Set(), archivos = Array.from(input.files || []).filter(f => { const k = f.name + '|' + f.size; if (vistos.has(k)) return false; vistos.add(k); return true; });
 if (!archivos.length) { onError && onError('Selecciona al menos un archivo.'); return; }
 const total = archivos.reduce((t, f) => t + f.size, 0), grande = archivos.find(f => f.size > MAX_MB_ARCHIVO * 1048576);
 if (archivos.length > MAX_ARCHIVOS) { input.value = ''; onError && onError('Elegiste ' + archivos.length + ' archivos y el máximo es ' + MAX_ARCHIVOS + ' a la vez. Súbelos en dos tandas.'); return; }
 if (grande) { input.value = ''; onError && onError('"' + grande.name + '" pesa ' + (grande.size / 1048576).toFixed(1) + ' MB y el máximo por archivo es ' + MAX_MB_ARCHIVO + ' MB.'); return; }
 if (total > MAX_MB_TOTAL * 1048576) { input.value = ''; onError && onError('Los archivos juntos pesan ' + (total / 1048576).toFixed(0) + ' MB y el máximo es ' + MAX_MB_TOTAL + ' MB. Súbelos en varias tandas.'); return; }
 // Barra de avance debajo del cuadro de archivos (se crea la primera vez)
 let caja = $(input).nextAll('.avance-archivos').first();
 if (!caja.length) caja = $('<div class="form-text avance-archivos" role="status"></div>').insertAfter(input);
 caja.text(archivos.length > 1 ? 'Revisando ' + archivos.length + ' archivos…' : '');
 // Antes de leer nada se revisa que TODOS sean del tipo permitido, de verdad (no solo por la extensión) y no estén dañados.
 // Si uno falla no se carga ninguno: así no queda la lista a medias.
 const revisar = window.SicaCompresion ? SicaCompresion.validarVarios(archivos, tipos) : Promise.resolve(archivos.every(f => new RegExp('\\.(' + tipos.join('|') + ')$', 'i').test(f.name)) ? null : 'Alguno de los archivos no es de un tipo permitido (' + tipos.join(', ') + ').');
 revisar.then(problema => {
  if (problema) { input.value = ''; caja.text(''); onError && onError(problema); return; }
  leerVariosValidados(archivos, esEncabezado, callback, onError, caja);
 });
}
function leerVariosValidados(archivos, esEncabezado, callback, onError, caja) {
 const todas = [], resumen = [];
 let i = 0;
 const texto = t => { if (caja) caja.text(t); };
 const siguiente = () => {
  if (i >= archivos.length) {
   if (archivos.length > 1) texto('Se leyeron ' + archivos.length + ' archivos (' + todas.length + ' filas en total): ' + resumen.join('; ') + '.');
   else texto('');
   callback(todas);
   return;
  }
  const original = archivos[i++];
  if (archivos.length > 1) texto('Leyendo archivo ' + i + ' de ' + archivos.length + ': ' + original.name + '…');
  // Excel con imágenes, PDF con fotos o CSV con filas vacías se aligeran antes de leerse (el original no se modifica)
  (window.SicaCompresion ? SicaCompresion.comprimirArchivo(original).catch(() => original) : Promise.resolve(original)).then(f => leerFilasDesdeArchivo(f, filas => {
   const lim = (filas || []).filter(r => r && r.some && r.some(x => x != null && String(x).trim() !== ''));
   if (lim.length && esEncabezado(lim[0])) lim.shift();
   lim.forEach(r => todas.push(r));
   resumen.push(original.name + ' (' + lim.length + ')');
   setTimeout(siguiente, 0);   // cede el control entre archivos para que la pantalla siga respondiendo
  }, msg => { texto(''); onError && onError(original.name + ': ' + msg + (archivos.length > 1 ? '\n\nNo se cargó ningún archivo: corrige este y vuelve a subirlos todos.' : '')); }));
 };
 siguiente();
}
function leerFilasDesdeArchivo(file, callback, onError) {
 if (/\.pdf$/i.test(file.name)) {
 if (typeof pdfjsLib === 'undefined') { onError && onError('No se pudo cargar el lector de PDF. Revisa tu conexión a internet.'); return; }
 const rd = new FileReader();
 rd.onload = async e => {
 try {
 const pdf = await pdfjsLib.getDocument({data: e.target.result}).promise;
 const filas = [];
 for (let p = 1; p <= pdf.numPages; p++) {
 const page = await pdf.getPage(p);
 const contenido = await page.getTextContent();
 const lineasPorY = {};
 contenido.items.forEach(it => {
 const y = Math.round(it.transform[5]);
 (lineasPorY[y] = lineasPorY[y] || []).push(it.str);
 });
 Object.keys(lineasPorY).sort((a, b) => b - a).forEach(y => {
 const texto = lineasPorY[y].join(' ').replace(/\s+/g, ' ').trim();
 if (texto) filas.push([texto]);
 });
 }
 callback(filas);
 } catch (err) { onError && onError('No se pudo leer el PDF: ' + err); }
 };
 rd.readAsArrayBuffer(file);
 } else {
 if (!libsOk('XLSX')) return;
 const rd = new FileReader();
 rd.onerror = () => { onError && onError('No se pudo leer el archivo. Si lo tienes abierto en Excel, ciérralo e inténtalo de nuevo.'); };
 rd.onload = e => {
 let filas;
 try {
 const wb = /\.csv$/i.test(file.name) ? leerLibroCSV(e.target.result) : XLSX.read(e.target.result, {type:'array'});
 filas = filasDeLibro(wb);
 } catch (err) { onError && onError('No se pudo leer el archivo (¿está dañado o no es Excel/CSV?): ' + (err && err.message ? err.message : err)); return; }
 callback(filas);
 };
 rd.readAsArrayBuffer(file);
 }
}
/* CSV: respeta los acentos y reconoce si las columnas se separan con coma, punto y coma o tabulador. */
function leerLibroCSV(buffer) {
 const bytes = new Uint8Array(buffer);
 let texto = new TextDecoder('utf-8').decode(bytes);
 if (texto.indexOf('\uFFFD') !== -1) texto = new TextDecoder('windows-1252').decode(bytes);
 texto = texto.replace(/^\uFEFF/, "");
 const l1 = texto.split(/\r?\n/).find(l => l.trim()) || "";
 const cuenta = c => l1.split(c).length - 1;
 const FS = [';', '\t', '|'].reduce((mejor, c) => cuenta(c) > cuenta(mejor) ? c : mejor, ',');
 return XLSX.read(texto, {type:'string', raw:true, FS:FS});
}
/* Primera hoja que tenga datos (sin filas totalmente vacías) */
function filasDeLibro(wb) {
 for (const nombre of wb.SheetNames) {
 const filas = XLSX.utils.sheet_to_json(wb.Sheets[nombre], {header:1, defval:null, blankrows:false});
 if (filas.length) return filas;
 }
 return [];
}
/* Hora de una celda -> "HH:MM". Acepta 7:10, 07:10, 7:10 AM, 1:10 pm, 13.10, 7h10 y la hora tal como la guarda Excel. Devuelve vacío ("") si no es válida. */
function horaDe(v) {
 if (v == null || v === "") return "";
 if (v instanceof Date) return isNaN(v) ? "" : p2(v.getHours()) + ':' + p2(v.getMinutes());
 if (typeof v === 'number') {
 const fr = v - Math.floor(v);
 if (!(fr > 0)) return "";
 const min = Math.round(fr * 1440) % 1440;
 return p2(Math.floor(min / 60)) + ':' + p2(min % 60);
 }
 const t = String(v).trim().toLowerCase().replace(/\s+/g, ' ');
 const m = t.match(/^(\d{1,2})\s*[:.h]\s*(\d{2})(?:\s*:\s*\d{2})?\s*(?:([ap])\.?\s*m\.?)?$/);
 if (!m) return "";
 let h = Number(m[1]); const mi = Number(m[2]);
 if (mi > 59) return "";
 if (m[3]) { if (h < 1 || h > 12) return ""; h = (h % 12) + (m[3] === 'p' ? 12 : 0); }
 else if (h > 23) return "";
 return p2(h) + ':' + p2(mi);
}
const minAHora = m => p2(Math.floor(m / 60)) + ':' + p2(m % 60);
/* ============ ORIENTADORES: alta y consulta ============ */
/* Número desde una celda: acepta 1, "1", "1°", "Primero"... Devuelve 0 si no hay número. */
function numeroDe(v) {
 const t = norm(v == null ? '' : v);
 if (/primer/.test(t)) return 1;
 if (/segund/.test(t)) return 2;
 if (/tercer/.test(t)) return 3;
 const m = t.match(/\d+/);
 return m ? Number(m[0]) : 0;
}
const turnoDe = v => /ambos|ambas|mixto/i.test(String(v)) ? 'Ambos' : /vesp/i.test(String(v)) ? 'Vespertino' : 'Matutino';
/* Una fila del archivo -> {nombre, grado, grupo, turno}.
   Excel/CSV: columnas Nombre | Grado | Grupo | Turno (opcional).
   PDF o una sola columna: "Nombre ... 1 2 Matutino" al final de la línea (el turno es opcional). */
/* Las columnas pueden venir en CUALQUIER orden (Grado | Grupo | Nombre, Nombre | Grado | Grupo, etc.):
   - si el archivo trae encabezados (Grado, Grupo, Turno), se usan para saber cuál es cuál;
   - si no, cada celda se reconoce por lo que contiene: "Matutino/Vespertino/Ambos" es el turno, un número (1, 2°, Primero) es grado o grupo
     (el primer número es el grado y el segundo el grupo) y el texto con letras es el nombre (si viene en varias columnas, se unen en orden). */
const ORI_ES_NUM = t => /^\d{1,2}\s*[°º.]?$/.test(t) || /^(primer[o]?|segund[o]|tercer[o]?)(\s+grado)?$/.test(norm(t));
const ORI_ES_TURNO = t => /^(matutino|vespertino|ambos(\s+turnos)?|ambas|mixto)$/.test(norm(t));
const ORI_CEL = r => (r || []).slice(0, 8).map(x => x == null ? '' : String(x).trim());
function esEncabezadoOri(r) {
 const c = ORI_CEL(r).filter(Boolean);
 return c.some(t => /nombre|orientador|apellido|grado|grupo|turno/.test(norm(t))) && !c.some(t => ORI_ES_NUM(t) || ORI_ES_TURNO(t));
}
function mapaEncabezadoOri(r) {
 const m = {grado: -1, grupo: -1, turno: -1};
 ORI_CEL(r).forEach((x, i) => { const t = norm(x); if (/grado/.test(t) && m.grado < 0) m.grado = i; else if (/grupo/.test(t) && m.grupo < 0) m.grupo = i; else if (/turno/.test(t) && m.turno < 0) m.turno = i; });
 return m;
}
function leerFilaOrientador(r, mapa) {
 const cel = ORI_CEL(r);
 let nombre = cel[0], grado = 0, grupo = 0, turno = '';
 if (cel.filter(Boolean).length > 1) {
  const usadas = new Set(), nums = [], nom = [];
  if (mapa) {
   if (mapa.grado > -1) { grado = numeroDe(cel[mapa.grado]); usadas.add(mapa.grado); }
   if (mapa.grupo > -1) { grupo = numeroDe(cel[mapa.grupo]); usadas.add(mapa.grupo); }
   if (mapa.turno > -1) { if (cel[mapa.turno]) turno = turnoDe(cel[mapa.turno]); usadas.add(mapa.turno); }
  }
  cel.forEach((t, i) => {
   if (!t || usadas.has(i)) return;
   if (ORI_ES_TURNO(t)) { if (!turno) turno = turnoDe(t); }
   else if (ORI_ES_NUM(t)) nums.push(numeroDe(t));
   else nom.push(t);
  });
  if (!grado) grado = nums.shift() || 0;
  if (!grupo) grupo = nums.shift() || 0;
  nombre = nom.join(' ');
 } else {
  nombre = cel.find(Boolean) || '';
  const m = nombre.replace(/\s+/g, ' ').match(/^(.*?)[\s,;|\-]+([1-9])[\s,;|\-°º]*([1-9])(?:[\s,;|\-]+(matutino|vespertino|ambos(?:\s+turnos)?))?\s*$/i);
  if (m) { nombre = m[1].trim(); grado = Number(m[2]); grupo = Number(m[3]); if (m[4]) turno = turnoDe(m[4]); }
 }
 return {nombre: nombre.replace(/\s+/g, ' ').trim(), grado: grado, grupo: grupo, turno: turno};
}
function subirOrientadores() {
 if (!permisoPermite()) return;
 const inp = $('#archivo-orientadores')[0];
 if (!inp.files.length) { alert('Selecciona un archivo con los orientadores (nombre, grado, grupo y turno).'); return; }
 if (!confirm('¿Subir ' + inp.files.length + (inp.files.length === 1 ? ' archivo' : ' archivos') + ' con orientadores?\nSe darán de alta los que falten y se asignarán a sus grupos.')) return;
 let mapaEnc = null;   // columnas según el encabezado del archivo (si lo trae); si no, se reconocen por su contenido, en cualquier orden
 const esEnc = r => { if (!esEncabezadoOri(r)) return false; if (!mapaEnc) mapaEnc = mapaEncabezadoOri(r); return true; };
 leerFilasVarios(inp, ['xlsx', 'xls', 'csv', 'pdf'], esEnc, rows => {
  rows = rows.filter(r => r && r.some(x => x != null && String(x).trim() !== ''));
  if (rows.length && esEnc(rows[0])) rows.shift();
  if (!rows.length) { alert('El archivo no trae orientadores. Pon el nombre, el grado y el grupo en columnas (en cualquier orden).'); return; }
  let nuevos = 0, existentes = 0, asignados = 0, iguales = 0;
  const avisos = [];
  rows.forEach(r => {
   const f = leerFilaOrientador(r, mapaEnc);
   if (!f.nombre) return;
   let o = db.orientadores.find(x => norm(x.nombre) === norm(f.nombre));
   if (o) existentes++; else { o = {id: generarId(), nombre: f.nombre}; db.orientadores.push(o); nuevos++; }
   if (!f.grado && !f.grupo) return;   // solo trae el nombre: queda sin grupo
   if (f.grado < 1 || f.grado > 3 || f.grupo < 1 || f.grupo > 4) { avisos.push(f.nombre + ': grado o grupo no válido (grado 1 a 3, grupo 1 a 4); quedó sin grupo.'); return; }
   const turnos = f.turno === 'Ambos' ? ['Matutino', 'Vespertino'] : [f.turno || turnoActivo];
   turnos.forEach(turno => {
   const clave = claveGrupo(f.grado, f.grupo, turno);
   const etiqueta = f.grado + '° grado, grupo ' + f.grupo + ' (' + turno + ')';
   const h = db.horarios[clave] || {entrada: '', salida: '', orientadorId: ''};
   if (h.orientadorId === o.id) { iguales++; return; }
   if (h.orientadorId) {   // el grupo ya tenía otro orientador: se cambia por este
    const otro = db.orientadores.find(x => x.id === h.orientadorId);
    avisos.push(etiqueta + ': cambió de ' + (otro ? otro.nombre : 'otro orientador(a)') + ' a ' + f.nombre + '.');
   }
   h.orientadorId = o.id;
   db.horarios[clave] = h;   // si el grupo ya tenía horario, se conserva
   asignados++;
   });
  });
  guardarOrientadoresServidor();
  renderListaOrientadores();
  refrescarHorarioForm();
  renderTabla();
  let html = 'Orientadores nuevos: ' + nuevos + '. Ya existían: ' + existentes + '. Asignados a un grupo: ' + asignados + (iguales ? '. Ya estaban en ese grupo: ' + iguales : '') + '.';
  if (avisos.length) html += '<div class="text-danger mt-1"><b>Revisa:</b><br>' + avisos.map(esc).join('<br>') + '</div>';
  $('#resumen-orientadores').html(html);
  $('#archivo-orientadores').val('');
 }, msg => alert(msg));
}
/* Lista desplegable de orientadores dados de alta: ahí se ve a qué grupo está cada uno y se puede eliminar. */
function renderListaOrientadores() {
 const caja = $('#lista-orientadores-actual');
 const abierta = caja.find('details').prop('open');   // si estaba abierta, sigue abierta después de eliminar
 renderListaHorarios();
 if (!db.orientadores.length) { caja.html('<span class="text-muted">Aún no hay orientadores dados de alta.</span>'); return; }
 const delTurno = db.orientadores.filter(o => { const t = calcularTurnosOrientador(o.id); return !t.length || t.includes(turnoActivo); });
 const filas = delTurno.slice().sort((a, b) => a.nombre.localeCompare(b.nombre, 'es')).map(o => {
  const chips = Object.entries(db.horarios).filter(([k, v]) => v.orientadorId === o.id && parseClave(k).turno === turnoActivo).map(([k]) => { const c = parseClave(k);
   return '<span class="badge bg-light text-dark border me-1 mb-1">' + c.grado + '° grado, grupo ' + c.grupo + ' · ' + c.turno +
    ' <a href="#" class="text-danger text-decoration-none ms-1" title="Quitar de este grupo" data-o="' + esc(o.id) + '" data-k="' + esc(k) + '" onclick="quitarGrupoOrientador(this.dataset.o, this.dataset.k); return false;">&times;</a></span>'; });
  return '<div class="ori-item"><div><div class="fw-semibold">' + esc(o.nombre) + '</div>' +
   '<div class="small ' + (chips.length ? '' : 'text-danger') + '">' + (chips.length ? chips.join('') : 'Sin grupo asignado') + '</div></div>' +
   '<div class="d-flex gap-1 flex-shrink-0"><button type="button" data-o="' + esc(o.id) + '" onclick="editarOrientador(this.dataset.o)" class="btn btn-outline-secondary btn-sm" title="Cambiar grados y grupos">Editar</button>' +
   (turnoSesion ? '' : '<button type="button" data-o="' + esc(o.id) + '" onclick="eliminarOrientador(this.dataset.o)" class="btn btn-outline-danger btn-sm" title="Eliminar orientador">Eliminar</button>') + '</div></div>' + (oriEditando && oriEditando.id === o.id ? htmlEditorOrientador(oriEditando) : '');
 }).join('');
 caja.html('<details class="ori-desplegable"' + (abierta ? ' open' : '') + '><summary>Ver orientadores del turno ' + esc(turnoActivo) + ' (' + delTurno.length + ')</summary><div class="ori-lista">' + filas + '</div></details>');
}
/* Lista desplegable de horarios: un renglón por orientador(a) con SUS grupos. Se elige el grupo, se cambia la hora y se guarda ahí mismo. */
let _horSel = {};   // grupo elegido en cada orientador(a) de esta lista
let _horEstado = {};   // último aviso de guardado de cada grupo: {clave: {clase, txt}} (así no desaparece cuando la lista se vuelve a dibujar)
const htmlEstadoHor = k => { const e = _horEstado[k]; return '<span class="hor-estado fw-semibold ' + (e ? e.clase : '') + '" role="status" aria-live="polite">' + (e ? esc(e.txt) : '') + '</span>'; };
/* Avisos con el cuadro normal del navegador ("127.0.0.1 dice ... Aceptar"), como los de dar acceso a una cuenta.
   Mientras se escribe se guarda en silencio; el cuadro sale al terminar de escribir (o con «Guardar ahora»). */
function ponerEstadoHor(it, k, clase, txt, avisar) {
 _horEstado[k] = {clase: '', txt: ''};
 it.find('.hor-estado').text('');
 // El mismo aviso no se repite si se dispara dos veces seguidas (p. ej. dos eventos "change" del mismo campo)
 const ahora = Date.now(), clave = k + '|' + txt;
 if (avisar && (clase === 'text-success' || clase === 'text-danger') && !(window._ultAvisoHor && window._ultAvisoHor.c === clave && ahora - window._ultAvisoHor.t < 1500)) { window._ultAvisoHor = {c: clave, t: ahora}; alert(txt); }
}
function renderListaHorarios() {
 renderGruposCargados();
 const caja = $('#lista-horarios-actual');
 if (!caja.length) return;
 const foco = document.activeElement;
 if (foco && caja[0].contains(foco) && /^(INPUT|SELECT)$/.test(foco.tagName)) return;   // no pisa lo que se está escribiendo
 const abierta = caja.find('details').prop('open');
 const idsOri = new Set(db.orientadores.map(o => o.id));
 // Salen los grupos con horario u orientador asignado Y todos los que ya tienen alumnos (así no hace falta subir ningún archivo para ponerles horario)
 const porClave = {};
 Object.entries(db.horarios).forEach(([k, h]) => { if (h && (h.entrada || h.salida || h.orientadorId)) porClave[k] = h; });
 (db.alumnos || []).forEach(a => { if (a.turno === turnoActivo && a.grado && a.grupo) { const k = claveGrupo(a.grado, a.grupo, a.turno); if (!porClave[k]) porClave[k] = db.horarios[k] || {}; } });
 const grupos = Object.entries(porClave).map(([k, h]) => ({k: k, h: h, c: parseClave(k)}))
  .filter(x => x.c.turno === turnoActivo)
  .sort((a, b) => a.c.grado - b.c.grado || a.c.grupo - b.c.grupo);
 const porOri = db.orientadores.slice().sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'))
  .map(o => ({id: o.id, nombre: o.nombre, gr: grupos.filter(x => x.h.orientadorId === o.id)}));
 porOri.push({id: '', nombre: 'Sin orientador(a)', gr: grupos.filter(x => !x.h.orientadorId || !idsOri.has(x.h.orientadorId))});
 const items = porOri.filter(o => o.gr.length);
 if (!items.length) { caja.html('<span class="text-muted">Aún no hay grupos con alumnos en el turno ' + esc(turnoActivo) + '. Sube la lista de un grupo y aparecerá aquí para ponerle su horario.</span>'); return; }
 const filas = items.map((o, n) => {
  const llaves = o.gr.map(x => x.k), uid = 'hor' + n;
  let sel = _horSel[o.id];
  if (!sel || llaves.indexOf(sel) < 0) sel = o.gr[0].k;
  _horSel[o.id] = sel;
  const hs = db.horarios[sel] || {};
  const opciones = o.gr.map(x => '<option value="' + esc(x.k) + '"' + (x.k === sel ? ' selected' : '') + '>' + x.c.grado + '° grado, grupo ' + x.c.grupo +
   ((x.h.entrada && x.h.salida) ? ' — ' + esc(h12(x.h.entrada)) + ' a ' + esc(h12(x.h.salida)) : ' — sin horario propio') + '</option>').join('');
  return '<div class="ori-item ori-hor" data-o="' + esc(o.id) + '"><div class="w-100">' +
   '<div class="d-flex justify-content-between"><div class="fw-semibold ' + (o.id ? '' : 'text-danger') + '">' + esc(o.nombre) + '</div><div class="small text-muted">' + o.gr.length + (o.gr.length === 1 ? ' grupo' : ' grupos') + '</div></div>' +
   '<div class="row g-2 align-items-end mt-0">' +
   '<div class="col-12 col-xl-4"><label class="small text-muted d-block" for="' + uid + '-grupo">Grupo</label><select id="' + uid + '-grupo" class="form-select form-select-sm" onchange="cargarHorarioInline(this)">' + opciones + '</select></div>' +
   // Los cambios se guardan SOLOS al escribirlos (ver horarioCambiado): ya no hace falta pulsar Guardar ni confirmar
   '<div class="col-6 col-xl-2"><label class="small text-muted d-block" for="' + uid + '-ent">Entrada</label><input type="time" id="' + uid + '-ent" class="form-control form-control-sm hor-ent" value="' + esc(hs.entrada || '') + '" oninput="horarioCambiado(this)" onchange="horarioCambiado(this, true)"></div>' +
   '<div class="col-6 col-xl-2"><label class="small text-muted d-block" for="' + uid + '-sal">Cierre</label><input type="time" id="' + uid + '-sal" class="form-control form-control-sm hor-sal" value="' + esc(hs.salida || '') + '" oninput="horarioCambiado(this)" onchange="horarioCambiado(this, true)"></div>' +
   '<div class="col-6 col-xl-2"><label class="small text-muted d-block" for="' + uid + '-te" title="Minutos después de la hora de entrada en que todavía no es retardo">Tolerancia entrada</label><div class="input-group input-group-sm"><input type="number" inputmode="numeric" min="0" max="180" step="1" id="' + uid + '-te" class="form-control hor-tol-ent" value="' + tolDe(hs, 'tolEntrada', TOL_DEF.entrada) + '" oninput="horarioCambiado(this)" onchange="horarioCambiado(this, true)"><span class="input-group-text">min</span></div></div>' +
   '<div class="col-6 col-xl-2"><label class="small text-muted d-block" for="' + uid + '-ts" title="Minutos después de la hora de cierre en que todavía no es retardo de salida">Tolerancia salida</label><div class="input-group input-group-sm"><input type="number" inputmode="numeric" min="0" max="180" step="1" id="' + uid + '-ts" class="form-control hor-tol-sal" value="' + tolDe(hs, 'tolSalida', TOL_DEF.salida) + '" oninput="horarioCambiado(this)" onchange="horarioCambiado(this, true)"><span class="input-group-text">min</span></div></div>' +
   '<div class="col-12 d-flex flex-wrap gap-2 align-items-center">' +
   '<button type="button" onclick="guardarHorarioInline(this)" class="btn btn-vinotinto btn-sm" title="Guardar la hora de este grupo ahora mismo">Guardar ahora</button>' +
   '<button type="button" onclick="quitarHorarioGrupo(claveInline(this))" class="btn btn-outline-danger btn-sm" title="Borrar solo el horario (entrada, cierre y tolerancias) de este grupo">Quitar horario</button>' +
   htmlEstadoHor(sel) +
   '</div></div></div></div>';
 }).join('');
 caja.html('<details class="ori-desplegable"' + (abierta ? ' open' : '') + '><summary>Ver horarios del turno ' + esc(turnoActivo) + ' por orientador(a) (' + items.length + ')</summary><div class="ori-lista">' + filas + '</div></details>');
}
const claveInline = btn => $(btn).closest('.ori-hor').find('select').val();
/* Al elegir otro grupo del orientador(a), se cargan las horas de ese grupo */
function cargarHorarioInline(sel) {
 const it = $(sel).closest('.ori-hor'), h = db.horarios[sel.value] || {};
 _horSel[it.attr('data-o')] = sel.value;
 it.find('.hor-ent').val(h.entrada || ''); it.find('.hor-sal').val(h.salida || '');
 it.find('.hor-tol-ent').val(tolDe(h, 'tolEntrada', TOL_DEF.entrada)); it.find('.hor-tol-sal').val(tolDe(h, 'tolSalida', TOL_DEF.salida));
 it.find('.hor-tol-ent,.hor-tol-sal').attr('aria-invalid', 'false');
 const e = _horEstado[sel.value]; it.find('.hor-estado').removeClass('text-success text-danger text-muted').addClass(e ? e.clase : '').text(e ? e.txt : '');
}
/*
 * GUARDADO INMEDIATO de horario y tolerancias: en cuanto se cambia una hora o una tolerancia (y es válida) se aplica YA en este equipo,
 * así el siguiente escaneo ya la respeta, y se manda al servidor sin pedir confirmación. Los demás equipos la reciben en su próxima consulta.
 * Si el dato no es válido no se guarda y se explica abajo del renglón (en rojo).
 */
let _horTocado = {};   // por grupo: qué campos del horario ya se llenaron/confirmaron (entrada, salida, tolerancia de entrada y de salida)
let _horTimer = null, _horPend = [];   // _horPend: renglones editados que esperan el guardado (se avisa en todos, no solo en el último)
function leerHorarioInline(it) {
 const num = (v, d) => String(v).trim() === '' ? d : Number(v);   // vacío = valor por defecto
 const e = it.find('.hor-ent').val(), s = it.find('.hor-sal').val();
 const te = num(it.find('.hor-tol-ent').val(), TOL_DEF.entrada), ts = num(it.find('.hor-tol-sal').val(), TOL_DEF.salida);
 let error = '';
 if (![te, ts].every(v => Number.isInteger(v) && v >= 0 && v <= 180)) error = 'La tolerancia debe ser un número entero de minutos, de 0 a 180.';
 else if (!e || !s) error = 'Indica la hora límite de entrada y la hora de cierre.';
 else if (toMin(s) <= toMin(e)) error = 'La hora de cierre debe ser posterior a la hora límite de entrada.';
 it.find('.hor-tol-ent').attr('aria-invalid', !Number.isInteger(te) || te < 0 || te > 180 ? 'true' : 'false');
 it.find('.hor-tol-sal').attr('aria-invalid', !Number.isInteger(ts) || ts < 0 || ts > 180 ? 'true' : 'false');
 return {e: e, s: s, te: te, ts: ts, error: error};
}
function horarioCambiado(input, ya) {
 if (rolActivo !== 'control') return;
 const it = $(input).closest('.ori-hor'), k = it.find('select').val();
 if (!k) return;
 const v = leerHorarioInline(it);
 // El mensaje "Horario guardado" sale hasta que se pusieron los 4 datos: hora de entrada, hora de cierre y las dos tolerancias.
 // Un horario que ya estaba guardado cuenta como completo (si solo se corrige un dato, avisa de inmediato).
 const T = _horTocado[k] = _horTocado[k] || {};
 const previo = db.horarios[k];
 if (previo && previo.entrada && previo.salida && previo.tolEntrada !== undefined && previo.tolSalida !== undefined) T.e = T.s = T.te = T.ts = true;
 if (ya === 'ahora') T.e = T.s = T.te = T.ts = true;   // botón «Guardar ahora»: la persona confirma que ya terminó
 else if (ya) { const $i = $(input); if ($i.hasClass('hor-ent')) T.e = true; else if ($i.hasClass('hor-sal')) T.s = true; else if ($i.hasClass('hor-tol-ent')) T.te = true; else if ($i.hasClass('hor-tol-sal')) T.ts = true; }
 const completo = !!(T.e && T.s && T.te && T.ts);
 if (v.error) {   // mientras se escribe solo se avisa que falta; al terminar (change) se explica el problema en rojo
  // Si solo faltan las horas (se está llenando el renglón paso a paso: tolerancia de entrada, luego salida, etc.) NO se avisa nada:
  // el único mensaje es el final de "Horario guardado", cuando ya está todo completo y se guardó.
  if (ya && (v.e && v.s || v.error.indexOf('tolerancia') > -1)) ponerEstadoHor(it, k, 'text-danger', v.error + ' Todavía no se ha guardado.', true);
  return;
 }
 const h = db.horarios[k] = db.horarios[k] || {entrada: '', salida: '', orientadorId: ''};
 h.entrada = v.e; h.salida = v.s; h.tolEntrada = v.te; h.tolSalida = v.ts;   // ya vale para el siguiente escaneo
 try { localStorage.setItem(LS, JSON.stringify(db)); } catch (x) {}
 const antes = _horPend.find(x => x.k === k);
 _horPend = _horPend.filter(x => x.k !== k).concat([{it: it, k: k, v: v, ya: !!ya || !!(antes && antes.ya), av: (!!ya && completo) || !!(antes && antes.av)}]);
 clearTimeout(_horTimer);
 _horTimer = setTimeout(() => {
  _horTimer = null;
  const lote = _horPend; _horPend = [];
  guardarOrientadoresServidor().then(ok => lote.forEach(x => {
   const c = parseClave(x.k);
   if (ok) {
    ponerEstadoHor(x.it, x.k, 'text-success', 'Horario guardado: ' + c.grado + '° grado, grupo ' + c.grupo + ' (' + c.turno + ').\nTolerancia de entrada ' + x.v.te + ' min y de salida ' + x.v.ts + ' min.', x.av);
    $('#resumen-horario-grupo').text('✔ Horario guardado: ' + c.grado + '° grado, grupo ' + c.grupo + ' (' + c.turno + ') de ' + h12(x.v.e) + ' a ' + h12(x.v.s) + ' · tolerancia de entrada ' + x.v.te + ' min, de salida ' + x.v.ts + ' min.');
   } else ponerEstadoHor(x.it, x.k, 'text-danger', 'No se pudo guardar en el servidor' + (_errorGuardadoOri ? ': ' + _errorGuardadoOri : '') + '. El cambio ya funciona en este equipo; pulsa «Guardar ahora» para reintentar.', true);
  }));
  renderTablaPronto();
 }, ya ? 0 : 600);
}
/* Botón «Guardar ahora»: igual que el guardado automático, pero al momento y sin cuadro de confirmación */
function guardarHorarioInline(btn) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede cambiar horarios.'); return; }
 horarioCambiado($(btn).closest('.ori-hor').find('.hor-ent')[0], 'ahora');
}
/* Borra solo la hora de entrada y de cierre del grupo (el orientador(a) se conserva). */
function quitarHorarioGrupo(k) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede quitar horarios.'); return; }
 const h = db.horarios[k]; if (!h) return;
 const c = parseClave(k);
 if (!confirm('¿Quitar el horario del ' + c.grado + '° grado, grupo ' + c.grupo + ' (' + c.turno + ')? Volverá a usar el horario predeterminado. El orientador(a) no se modifica.')) return;
 h.entrada = ''; h.salida = ''; h.tolEntrada = TOL_DEF.entrada; h.tolSalida = TOL_DEF.salida;
 guardarOrientadoresServidor(); renderListaOrientadores(); refrescarHorarioForm(); renderTabla();
}
/* Quita a un orientador de UN grupo (conserva el horario del grupo y sus demás grupos). */
function quitarGrupoOrientador(id, clave) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede cambiar las asignaciones.'); return; }
 const h = db.horarios[clave]; if (!h || h.orientadorId !== id) return;
 const c = parseClave(clave), o = db.orientadores.find(x => x.id === id);
 if (!confirm('¿Quitar a ' + (o ? o.nombre : 'este orientador(a)') + ' del ' + c.grado + '° grado, grupo ' + c.grupo + ' (' + c.turno + ')? El grupo quedará sin orientador.')) return;
 h.orientadorId = '';
 guardarOrientadoresServidor(); renderListaOrientadores();refrescarHorarioForm(); renderTabla();
}
/* ---- Editar los grados y grupos de un orientador (puede tener varios) ---- */
let oriEditando = null;   // {id, filas:[{turno, grado, grupo}]}
function editarOrientador(id) {
 if (rolActivo !== 'control') { alert('Solo Control Escolar puede editar orientadores.'); return; }
 if (oriEditando && oriEditando.id === id) { oriEditando = null; renderListaOrientadores(); return; }
 const filas = Object.entries(db.horarios).filter(([k, v]) => v.orientadorId === id).map(([k]) => { const c = parseClave(k); return {turno: c.turno, grado: Number(c.grado), grupo: Number(c.grupo)}; });
 oriEditando = {id: id, filas: filas.length ? filas : [{turno: turnoActivo, grado: 1, grupo: 1}]};
 renderListaOrientadores();
}
function htmlEditorOrientador(e) {
 const opt = (vals, sel, txt) => vals.map(v => '<option value="' + v + '"' + (v === sel ? ' selected' : '') + '>' + (txt ? txt(v) : v) + '</option>').join('');
 const filas = e.filas.map((f, i) =>
  '<div class="d-flex gap-2 align-items-center mb-2">' +
  '<select class="form-select form-select-sm" style="max-width:140px" onchange="oriEditando.filas[' + i + '].turno=this.value">' + opt(['Matutino', 'Vespertino'], f.turno) + '</select>' +
  '<select class="form-select form-select-sm" style="max-width:120px" onchange="oriEditando.filas[' + i + '].grado=Number(this.value)">' + opt([1, 2, 3], f.grado, v => v + '° grado') + '</select>' +
  '<select class="form-select form-select-sm" style="max-width:120px" onchange="oriEditando.filas[' + i + '].grupo=Number(this.value)">' + opt([1, 2, 3, 4], f.grupo, v => 'Grupo ' + v) + '</select>' +
  '<button type="button" class="btn btn-outline-danger btn-sm btn-icono" title="Quitar este grupo" aria-label="Quitar este grupo" onclick="oriEditando.filas.splice(' + i + ',1); renderListaOrientadores()">&times;</button></div>').join('');
 return '<div class="p-2 border-bottom" style="background:#fdf3f5"><div class="small fw-semibold mb-2">Grados y grupos de este orientador(a)</div>' +
  (filas || '<div class="small text-muted mb-2">Sin grupos: quedará sin grupo asignado.</div>') +
  '<div class="d-flex gap-2 mt-1"><button type="button" class="btn btn-outline-dark btn-sm" onclick="oriEditando.filas.push({turno:turnoActivo,grado:1,grupo:1}); renderListaOrientadores()">+ Agregar grupo</button>' +
  '<button type="button" class="btn btn-vinotinto btn-sm" onclick="guardarGruposOrientador()">Guardar</button>' +
  '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="oriEditando=null; renderListaOrientadores()">Cancelar</button></div></div>';
}
function guardarGruposOrientador() {
 if (!oriEditando || rolActivo !== 'control') return;
 const id = oriEditando.id, o = db.orientadores.find(x => x.id === id); if (!o) { oriEditando = null; return; }
 const nuevas = [];
 for (const f of oriEditando.filas) { const k = claveGrupo(f.grado, f.grupo, f.turno); if (!nuevas.includes(k)) nuevas.push(k); }
 const quitan = [];
 nuevas.forEach(k => { const h = db.horarios[k]; if (h && h.orientadorId && h.orientadorId !== id) { const otro = db.orientadores.find(x => x.id === h.orientadorId), c = parseClave(k); quitan.push(c.grado + '° grado, grupo ' + c.grupo + ' (' + c.turno + ') — hoy de ' + (otro ? otro.nombre : 'otro orientador(a)')); } });
 if (quitan.length && !confirm('Estos grupos ya tienen otro orientador(a) y pasarán a ' + o.nombre + ':\n' + quitan.join('\n') + '\n¿Continuar?')) return;
 if (!quitan.length && !confirm('¿Guardar los grupos de ' + o.nombre + '?\n' + (nuevas.length ? nuevas.map(k => { const c = parseClave(k); return '- ' + c.grado + '° grado, grupo ' + c.grupo + ' (' + c.turno + ')'; }).join('\n') : 'Quedará sin ningún grupo asignado.'))) return;
 Object.keys(db.horarios).forEach(k => { if (db.horarios[k].orientadorId === id && !nuevas.includes(k) ) db.horarios[k].orientadorId = ''; });
 nuevas.forEach(k => { const h = db.horarios[k] || {entrada: '', salida: '', orientadorId: ''}; h.orientadorId = id; db.horarios[k] = h; });
 oriEditando = null;
 guardarOrientadoresServidor(); renderListaOrientadores();refrescarHorarioForm(); renderTabla();
}
/* Elimina un orientador del servidor y de este navegador. Sus grupos quedan "sin asignar". Solo Control Escolar. */
function eliminarOrientador(id) {
 if (rolActivo !== 'control' || turnoSesion) { alert('Solo el Secretario Escolar puede eliminar orientadores.'); return; }
 const o = db.orientadores.find(x => x.id === id); if (!o) return;
 const grupos = Object.entries(db.horarios).filter(([k, v]) => v.orientadorId === id).map(([k]) => { const c = parseClave(k); return 'Grado ' + c.grado + ' Grupo ' + c.grupo + ' (' + c.turno + ')'; });
 if (!confirm('¿Eliminar a ' + o.nombre + '?' + (grupos.length ? '\nSe quitará de: ' + grupos.join(', ') + ' (quedará sin orientador).' : '') + '\nSe borrará de forma permanente de la base de datos, junto con su contraseña. Esta acción no se puede deshacer.')) return;
 _postSync('eliminar_orientador', {id:o.id, nombre:o.nombre}, 30000)
 .then(r => r.json().catch(() => ({})).then(d => { if (!r.ok || d.ok === false) return Promise.reject(); }))
 .then(() => {
 db.orientadores = db.orientadores.filter(x => x.id !== id);
 if (localStorage.getItem('sica_orientador') === id) localStorage.removeItem('sica_orientador');
 Object.values(db.horarios).forEach(h => { if (h.orientadorId === id) h.orientadorId = ''; });
 localStorage.setItem(LS, JSON.stringify(db));
 renderListaOrientadores();renderTabla();
 }).catch(() => alert('No se pudo eliminar en el servidor. Revisa tu conexión e inténtalo de nuevo.'));
}
/* Grupos que le corresponden a un orientador, según lo que asignó Control Escolar */
function calcularGruposOrientador(orientadorId) {
 return Object.entries(db.horarios)
 .filter(([k, v]) => v.orientadorId === orientadorId)
 .map(([k]) => parseClave(k))
 // Todos sus grupos, del turno Matutino y del Vespertino, sin importar por cuál turno entró: él elige cuál ver en "Grupo(s) que te corresponden"
 .sort((a, b) => (a.turno === b.turno ? 0 : (a.turno === 'Matutino' ? -1 : 1)) || a.grado - b.grado || a.grupo - b.grupo);
}
/* Grupos (todos) que ya tiene cada orientador, para mostrarlo en la lista. Un orientador puede tener varios grupos. */
function gruposDeOrientadores(claveActual) {
 const m = {};
 Object.entries(db.horarios).forEach(([k, v]) => { if (v.orientadorId && k !== claveActual) (m[v.orientadorId] = m[v.orientadorId] || []).push(k); });
 return m;
}
/* ============ NAVEGACIÓN / ROLES ============ */
function pintarTurnoElegido() {
 $('.btn-turno-inicio').each(function () { const on = this.dataset.turno === turnoMarcado; $(this).toggleClass('btn-vinotinto', on).toggleClass('btn-outline-dark bg-white', !on).attr('aria-pressed', on); });
 $('.txt-turno-elegido').text(turnoActivo);
 $('#cct-turno').text(CCT_TURNO[turnoActivo]);
}
/* Secretario Escolar: botones Matutino / Vespertino dentro del sistema para ver (y administrar) lo de cada turno sin cerrar sesión */
function pintarSelectorTurnoSecretario() {
 const visible = rolActivo === 'control' && !turnoSesion;
 $('#selector-turno-secretario').toggleClass('d-none', !visible);
 $('.btn-turno-secretario').each(function () { const on = this.dataset.turno === turnoActivo; $(this).toggleClass('btn-vinotinto', on).toggleClass('btn-outline-dark', !on).attr('aria-pressed', on); });
}
function cambiarTurnoSecretario(t) {
 const dirSub = rolActivo === 'director' || rolActivo === 'subdirector';   // ellos también cambian de turno para ver las gráficas de los dos
 if (!dirSub && (rolActivo !== 'control' || turnoSesion)) return;
 if ((t !== 'Matutino' && t !== 'Vespertino') || t === turnoActivo) return;
 turnoMarcado = turnoActivo = turnoCred = t;
 try { sessionStorage.setItem('sica_turno', t); localStorage.setItem('sica_turno', t); } catch (e) {}
 // Se limpia lo que hubiera quedado seleccionado del otro turno y se vuelve a dibujar todo con los datos del turno elegido
 filtro = null; gradoSeleccionado = null; _horSel = {}; _grpSel = new Set(); _grpHtml = '';
 [1,2,3].forEach(g => $('#sel-grado-' + g).val(''));
 $('#lbl-grupo-lista').val('Selecciona grado y grupo arriba');
 cerrarGrupoCred();
 pintarBotonesTurno();
 renderTabla();
 renderListaHorarios(); renderListaOrientadores(); renderGruposCargados(); renderPersonal();
 pintarSelectorTurnoSecretario();
}
function elegirTurnoInicio(t) {
 try { prepararIntro(); } catch (e) {}
 turnoMarcado = turnoActivo = turnoCred = t;
 try { sessionStorage.setItem('sica_turno', t); localStorage.setItem('sica_turno', t); } catch (e) {}
 // Se limpia lo que hubiera quedado seleccionado del otro turno
 filtro = null; gradoSeleccionado = null; _horSel = {}; _grpSel = new Set(); _grpHtml = '';
 [1,2,3].forEach(g => $('#sel-grado-' + g).val(''));
 $('#lbl-grupo-lista').val('Selecciona grado y grupo arriba');
 $('#select-orientador-login').val('');
 cerrarGrupoCred();
 $('#aviso-elige-turno').addClass('d-none');
 pintarTurnoElegido();
}
/* Video de bienvenida: WebM con fondo transparente (solo el murciélago). Safari/iPhone no soportan esa transparencia: usan el MP4 con fondo blanco. */
function prepararIntro() {
 const vid = document.getElementById('intro-video'), caja = document.getElementById('intro-murcielago');
 if (!vid || !caja || vid.getAttribute('src')) return;
 const ua = navigator.userAgent;
 const safari = /iPad|iPhone|iPod/.test(ua) || (/Safari/.test(ua) && !/Chrome|Chromium|Android|CriOS|FxiOS|Edg/.test(ua));
 vid.src = safari ? vid.dataset.mp4 : vid.dataset.webm;
 caja.style.background = safari ? '#fdfdfd' : 'transparent';
 vid.preload = 'auto'; vid.load();
}
function entrarBienvenida() {
 if (!turnoMarcado) { $('#aviso-elige-turno').removeClass('d-none'); return; }
 const caja = document.getElementById('intro-murcielago'), vid = document.getElementById('intro-video');
 if (!caja || !vid || !caja.classList.contains('d-none')) { if (!caja || !vid) mostrarSeccion('vista-login'); return; }
 if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { mostrarSeccion('vista-login'); return; }
 try { prepararIntro(); } catch (e) {}
 let fin = false, seguro = null;
 const terminar = () => {
  if (fin) return; fin = true; clearTimeout(seguro);
  vid.onended = vid.onerror = caja.onclick = null;
  try { vid.pause(); } catch (e) {}
  caja.classList.add('d-none');
  mostrarSeccion('vista-login');   // ahora sí: elegir rol y llenar los demás campos
 };
 caja.classList.remove('d-none');
 vid.onended = () => setTimeout(terminar, 300); vid.onerror = terminar; caja.onclick = terminar;   // al acabar, una breve pausa y sigue el inicio de sesión;   // si el video falla o se toca la pantalla, se continúa
 seguro = setTimeout(terminar, 9000);   // red de seguridad: nunca se queda atorado en el video
 try { vid.currentTime = 0; } catch (e) {}
 const p = vid.play();
 if (p && p.catch) p.catch(() => { vid.muted = true; const q = vid.play(); if (q && q.catch) q.catch(terminar); });   // si el navegador no permite sonido, va sin sonido
}
/* ¿El orientador(a) atiende el turno elegido? Si todavía no tiene ningún grupo, aparece en los dos turnos. */
function orientadorDelTurno(o) {
 const turnos = Array.isArray(o.turnos) ? o.turnos : calcularTurnosOrientador(o.id);
 return !turnos.length || turnos.includes(turnoActivo);
}
function calcularTurnosOrientador(id) { return Object.entries(db.horarios).filter(([k, v]) => v.orientadorId === id).map(([k]) => parseClave(k).turno); }
let _correoEditado = false;   // la persona ya escribió o borró el correo: las actualizaciones automáticas no se lo vuelven a llenar
function actualizarCredenciales(reiniciarCorreo) {
 const rol = rolElegido();
 if (reiniciarCorreo === true) _correoEditado = false;
 if (!_correoEditado) $('#input-correo').val(correoDeRol(rol));
 const esOrientador = rol === 'orientador';
 $('#campo-orientador-login').toggleClass('d-none', !esOrientador);
 if (esOrientador) {
 const sel = $('#select-orientador-login');
 // Solo se vuelve a dibujar la lista si cambió (así no se cierra el desplegable ni se pierde lo elegido mientras llegan actualizaciones)
 const htmlLista = '<option value="" selected disabled>Selecciona tu nombre...</option>' +
 db.orientadores.filter(orientadorDelTurno).map(o => '<option value="' + esc(o.id) + '">' + esc(o.nombre) + '</option>').join('');
 if (sel.data('lista') !== htmlLista) { const elegido = sel.val(); sel.html(htmlLista).data('lista', htmlLista); if (elegido) sel.val(elegido); }
 $('#aviso-sin-orientadores').toggleClass('d-none', db.orientadores.some(orientadorDelTurno));
 }
}
/* Muestra u oculta lo que se escribe en la contraseña (útil en teléfono y en equipos nuevos) */
function verOcultarClave() {
 const campo = document.getElementById('input-clave');
 const boton = document.getElementById('btn-ver-clave');
 const mostrar = campo.type === 'password';
 campo.type = mostrar ? 'text' : 'password';
 document.getElementById('ojo-abierto').classList.toggle('d-none', mostrar);
 document.getElementById('ojo-cerrado').classList.toggle('d-none', !mostrar);
 const txt = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
 boton.setAttribute('aria-label', txt);
 boton.setAttribute('title', txt);
 boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
 campo.focus();
}
let _entrando = false;
/* Límite de intentos: al llegar a 5 fallos el botón queda bloqueado con una cuenta regresiva (no se pueden gastar más intentos mientras tanto) */
let _esperaLoginHasta = 0, _esperaLoginTimer = null;
function iniciarEsperaLogin(segundos) {
 _esperaLoginHasta = Date.now() + Math.max(1, segundos | 0) * 1000;
 clearInterval(_esperaLoginTimer);
 const btn = $('#btn-ingresar');
 const pintar = () => {
  const falta = Math.ceil((_esperaLoginHasta - Date.now()) / 1000);
  if (falta <= 0) { clearInterval(_esperaLoginTimer); _esperaLoginTimer = null; _esperaLoginHasta = 0; if (!_entrando) btn.prop('disabled', false).text('Ingresar al Sistema'); return; }
  btn.prop('disabled', true).text('Espera ' + falta + ' s para reintentar');
 };
 pintar();
 _esperaLoginTimer = setInterval(pintar, 250);
}
function intentarEntrar(reintento) {
 if (_entrando) return;   // un solo intento a la vez (Enter + clic mandaban dos y el segundo gastaba otro intento)
 if (Date.now() < _esperaLoginHasta) return;   // límite de intentos: todavía no se puede volver a intentar
 const rol = rolElegido();
 const clave = $('#input-clave').val();
 if (!clave) { alert('Escribe tu contraseña.'); return; }
 if (rol === 'orientador') {
 const id = $('#select-orientador-login').val();
 if (!id) { alert('Selecciona tu nombre de la lista para continuar.'); return; }
 orientadorActivo = db.orientadores.find(o => o.id === id) || null;
 if (!orientadorActivo) { alert('No se encontró ese orientador. Intenta de nuevo.'); return; }
 } else {
 orientadorActivo = null;
 }
 // Respuesta inmediata al pulsar: se ve "Entrando..." al instante (revisar la contraseña tarda una fracción de segundo)
 _entrando = true;
 const btnIngresar = $('#btn-ingresar').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Entrando...');
 const listo = () => { _entrando = false; if (Date.now() < _esperaLoginHasta) return; btnIngresar.prop('disabled', false).text('Ingresar al Sistema'); };
 // Cada rol tiene su propia sesión (y su propio código de seguridad): al elegir otro rol se pide el código de ESE rol antes de entrar
 const rolAnterior = ROL_SESION;
 ROL_SESION = rol;
 (rolAnterior === rol ? Promise.resolve() : refrescarCsrf()).then(() => fetchT('/auth/login', {
 method: 'POST',
 headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''},
 body: JSON.stringify({email: ($('#input-correo').val() || '').trim() || correoDeRol(rol), password: clave, orientador: orientadorActivo ? orientadorActivo.nombre : null})
 }, 20000))
 .catch(e => { const x = new Error('sin-red'); x.red = true; throw x; })   // solo un fallo de conexión real llega a ser "sin conexión"
 .then(r => r.json().catch(() => ({})).then(d => ({status: r.status, ...d})))
 .then(d => {
 listo();
 // Error 419: la página llevaba mucho abierta y su código de seguridad venció -> se pide uno nuevo y se reintenta UNA vez, sin que la persona haga nada
 if (d.status === 419 && !reintento) { orientadorActivo = null; return refrescarCsrf().then(() => intentarEntrar(true)); }
 if (d.status === 429 && !d.mensaje) d.mensaje = 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.';
 if (!d.ok) {
 orientadorActivo = null;
 if (d.bloqueada) { $('#input-clave').val(''); abrirModalCuenta('bloqueada', d.mensaje); return; }
 if (d.status === 429) { $('#input-clave').val(''); iniciarEsperaLogin(d.segundos || 30); }   // límite de intentos: botón bloqueado con cuenta regresiva
 alert(d.mensaje || 'No se pudo iniciar sesión.');
 return;
 }
 if (d.csrf) $('meta[name="csrf-token"]').attr('content', d.csrf);
 // El rol real lo dice el SERVIDOR. Si no coincide con el elegido (alguien modificó la página desde las herramientas del navegador), se cierra la sesión.
 if (d.rol !== rol) {
 orientadorActivo = null;
 fetch('/auth/logout', {method:'POST', headers:{'Accept':'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''}})
 .then(r => r.json()).then(x => { if (x && x.csrf) $('meta[name="csrf-token"]').attr('content', x.csrf); }).catch(() => {});
 alert('Esa cuenta no corresponde al rol seleccionado.');
 return;
 }
 // Esta pestaña queda con SU rol: lo que guarda en el navegador va aparte del de los otros roles y la dirección (/?rol=...) hace que F5 vuelva a este rol
 fijarClavesDeRol();
 try { history.replaceState(null, '', '/?rol=' + encodeURIComponent(rol)); } catch (e) {}

 fijarTurnoDeSesion(d.turno);   // el Encargado entra siempre a SU turno, aunque en la pantalla de inicio haya elegido el otro
 aplicarPrecarga(d);   // estado completo + contraseñas (Control Escolar) llegan con el inicio de sesión
 if (orientadorActivo) localStorage.setItem('sica_orientador', orientadorActivo.id);   // para recordar quién eres si recargas la página
 $('#input-clave').val('').attr('type','password');
 $('#ojo-abierto').removeClass('d-none'); $('#ojo-cerrado').addClass('d-none');
 // Se mantiene "Entrando..." hasta que el panel esté 100% listo (datos, plantillas y librerías ya cargadas)
 _entrando = true;
 btnIngresar.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Entrando...');
 entrarAlSistema(false).then(listo, listo);
 })
 .catch(err => {
 listo();
 orientadorActivo = null;
 // Un error del propio código de la página ya no se muestra como "sin conexión" (confundía): se avisa distinto
 if (!err || !err.red) { try { console.error(err); } catch (e) {} alert('Ocurrió un error al entrar. Recarga la página con Ctrl+F5 e inténtalo de nuevo.'); return; }
 // Fallo de conexión: se revisa si el servidor de SICA sigue encendido para decir qué hacer (la página puede abrirse desde la copia guardada aunque el servidor esté apagado)
 fetchT('/pulso.php?t=' + Date.now(), {cache: 'no-store'}, 3000).then(() => true, () => false).then(vivo => {
  alert(vivo
   ? 'El servidor tardó demasiado en responder. Espera unos segundos e inténtalo de nuevo.'
   : 'El servidor de SICA está apagado o se cerró. Abre de nuevo iniciar.bat (deja su ventana negra abierta), recarga esta página con Ctrl+F5 e inténtalo otra vez.');
 });
 });
}
function mostrarSeccion(id) {
 $('#vista-inicio,#vista-login,#vista-sistema').addClass('d-none');
 $('#cuerpo-contenedor').toggleClass('bg-escuela', id !== 'vista-inicio').toggleClass('bg-login', id === 'vista-inicio');
 $('#' + id).removeClass('d-none');
 pintarTurnoElegido();
 if (id === 'vista-login') actualizarCredenciales(true);
 if (id === 'vista-sistema') {
 const rol = rolActivo = rolElegido();
 // Control Escolar: buscador + tabla de registros van en el Lector Fijo (así el Panel de Orientadores no queda tan cargado).
 // Orientador, Director y Subdirector los siguen viendo en el Panel de Orientadores.
 const esControl = rol === 'control';
 $('#lector-registros-control').toggleClass('d-none', !esControl);
 (esControl ? $('#destino-tabla-lector') : $('#panel-orientador')).append($('#bloque-buscador-orientador, #bloque-tabla-orientador'));
 if (!plantillasPedidas && !(ES_MOVIL && rol === 'orientador') && rol !== 'lector') { plantillasPedidas = true; cargarPlantillasDefault(); }   // las plantillas de Word solo se bajan al entrar
 pintarBotonesTurno();
 $('#badge-rol-activo').text('Rol: ' + nombreRolMostrado(rol) + (orientadorActivo ? ' — ' + orientadorActivo.nombre : ''));
 document.title = nombreRolMostrado(rol) + ' | SICA-EPO6';   // con varios roles abiertos, cada pestaña dice cuál es
 indicePanelActual = 0;
 // Lector Fijo: solo el panel del Lector Fijo (igual que en los demás roles: modo Automático/Entrada/Salida y botones de cámara). Sin pestañas ni registros.
 document.body.classList.toggle('modo-lector-fijo', rol === 'lector');
 if (rol === 'lector') {
 modoEscaneo = 'Auto'; setModoEscaneo('Auto');   // siempre Automático
 $('#selector-pestanas-superior').hide();
 $('#btn-regresar-panel').addClass('d-none');
 seleccionarPerfil('lector');
 } else if (rol === 'orientador') {
 gruposDelOrientador = calcularGruposOrientador(orientadorActivo.id);
 $('#selector-pestanas-superior').hide();
 $('#btn-regresar-panel').addClass('d-none');
 seleccionarPerfil('orientador');
 } else {
 $('#selector-pestanas-superior').show();
 $('#btn-regresar-panel').removeClass('d-none');
 const esDirSub = (rol === 'director' || rol === 'subdirector');
 $('#tab-lector').closest('.col-tab-pestana').toggleClass('d-none', esDirSub);
 $('#tab-personal').closest('.col-tab-pestana').toggleClass('d-none', rol !== 'control');   // Personal No Docente: solo Control Escolar (Secretario y Encargados)
 const nPestanas = $('#fila-pestanas .col-tab-pestana').not('.d-none').length;
 $('#fila-pestanas .col-tab-pestana').removeClass('col-md-3 col-md-4 col-md').addClass(nPestanas <= 3 ? 'col-md-4' : (nPestanas === 4 ? 'col-md-3' : 'col-md'));
 seleccionarPerfil(rol === 'control' ? 'control' : 'orientador');
 }
 // En teléfono, el orientador solo ve la cámara de escaneo
 document.body.classList.toggle('modo-movil', ES_MOVIL && rol === 'orientador');
 aplicarPermisos(rol);
 // En teléfono, la cámara (trasera) se enciende sola
 if (ES_MOVIL && rol === 'orientador') setTimeout(activarCamaraOrientador, 400);
 }
}
/*
 * Recarga completa del sistema: borra la copia guardada de la página (así no se queda una versión vieja o trabada),
 * pide al modo sin internet que busque una versión nueva y vuelve a abrir desde el inicio con un código de sesión nuevo.
 * NO borra datos: la sesión del servidor y los registros/escaneos pendientes del equipo se conservan.
 */
let _recargando = false;
function recargarSistema(btn) {
 if (_recargando) return;
 _recargando = true;
 $('.btn-recargar-sistema').prop('disabled', true).css('pointer-events','none');
 $('.btn-recargar-sistema').each(function(){ const t=$(this).find('.txt-recargar'); (t.length?t:$(this)).text('Recargando...'); });
 try { Object.keys(scanners).forEach(detener); } catch (e) {}   // apaga la cámara si estaba encendida
 const limpiar = () => {
  const tareas = [];
  try {
   if (window.caches) tareas.push(caches.keys().then(ks => Promise.all(ks.filter(k => k.indexOf('sica-') === 0 && k.indexOf('-paginas') > -1).map(k => caches.delete(k)))));
   // La búsqueda de una versión nueva usa internet: se lanza SIN esperarla (antes la recarga esperaba hasta 2 s)
   if (navigator.serviceWorker) navigator.serviceWorker.getRegistration().then(r => r && r.update()).catch(() => {});
  } catch (e) {}
  return Promise.all(tareas.map(t => t.catch(() => {})));
 };
 const irAlInicio = () => { location.replace('/?r=' + Date.now() + (ROL_SESION ? '&rol=' + ROL_SESION : '')); };   // el parámetro evita usar una copia vieja del navegador
 // Si la limpieza tarda (justo cuando el sistema está trabado), no se espera más de 0.8 segundos
 Promise.race([limpiar(), new Promise(res => setTimeout(res, 800))]).then(irAlInicio, irAlInicio);
 // Último recurso: si por algo no se movió, se fuerza la recarga normal
 setTimeout(() => location.reload(), 5000);
}
function cerrarSesion() {
 Object.keys(scanners).forEach(detener);
 // El modo sin internet guarda la página de inicio para abrir sin conexión: al cerrar sesión se borra esa copia
 // Solo se borra la copia guardada de ESTE rol (los otros roles abiertos en el navegador siguen intactos)
 try { if (navigator.serviceWorker && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({tipo: 'limpiar-paginas', rol: ROL_SESION}); } catch (e) {}
 if (rolActivo === 'orientador') localStorage.removeItem('sica_orientador');   // el nombre recordado es solo del rol Orientador
 orientadorActivo = null;
 rolActivo = null;
 _etagEstado = null;
 document.body.classList.remove('modo-movil', 'modo-lector-fijo');
 fetch('/auth/logout', {
 method: 'POST',
 headers: {'Accept':'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''}
 }).then(r => r.json())
 .then(d => { if (d && d.csrf) $('meta[name="csrf-token"]').attr('content', d.csrf); })
 .catch(() => {})
 .then(() => cargarOrientadoresLogin());
 // El cierre ya salió con el encabezado de este rol: desde aquí esta pestaña vuelve a ser "sin rol" (pantalla de inicio)
 ROL_SESION = null;
 fijarClavesDeRol();
 try { history.replaceState(null, '', '/'); } catch (e) {}
 try { document.title = TITULO_BASE; } catch (e) {}
 mostrarSeccion('vista-inicio');
}
function seleccionarPerfil(perfil) {
 Object.keys(scanners).forEach(detener);
 gradoSeleccionado = null;
 $('.profile-card').removeClass('active').attr('aria-pressed', 'false'); $('.panel-perfil').addClass('d-none');
 $('#tab-' + perfil).addClass('active').attr('aria-pressed', 'true'); $('#panel-' + perfil).removeClass('d-none');
 if (perfil === 'orientador') { configurarPanelOrientador(); renderTabla(); }
 if (perfil === 'control') renderStats();
 if (perfil === 'personal') abrirPanelPersonal();
 // La cámara del lector fijo ya NO se enciende sola: solo con el botón "Encender / Apagar Cámara". El lector físico funciona sin cámara.
 if (perfil === 'lector') { camFijaManual = true; setTimeout(() => $('#res-cam-fija').removeClass('text-success text-danger').text(''), 0); }
 if (perfil === 'alumno') refrescarPreviewPlantillaOficial(); // vista previa de la plantilla oficial (solo la ve Control Escolar)
 const i = ordenPaneles.indexOf(perfil); if (i !== -1) indicePanelActual = i;
}
function regresarPanel() {
 do {
 indicePanelActual = (indicePanelActual - 1 + ordenPaneles.length) % ordenPaneles.length;
 } while (ordenPaneles[indicePanelActual] === 'lector' && (rolActivo === 'director' || rolActivo === 'subdirector'));
 seleccionarPerfil(ordenPaneles[indicePanelActual]);
}
/* ============ PERMISOS ============ */
function permisoPermite() {
 if (rolActivo === 'control' || rolActivo === 'lector') return true;
 if ((db.permisos[rolActivo] || 'ver') !== 'editar') { alert('No tienes permiso para realizar esta acción. Se requiere autorización del Encargado de Control Escolar.'); return false; }
 return true;
}
function aplicarPermisos(rol) {
 const ok = rol === 'control' || rol === 'lector' || db.permisos[rol] === 'editar';
 $('.btn-accion-restringida').toggleClass('bloqueado-permiso', !ok).attr('title', ok ? null : 'Requiere autorización de Control Escolar');
 $('#aviso-camara-bloqueada').toggleClass('d-none', ok);
 bloquearEdicionCredencial();
 const esSecretario = rol === 'control' && !turnoSesion;   // contraseñas y permisos: solo el Secretario Escolar (el Encargado de turno no los ve)
 $('.btn-descarga-stats, #p-se-descargara').toggleClass('d-none', !(rol === 'control' || rol === 'director' || rol === 'subdirector'));   // Director y Subdirector ven los botones, pero bloqueados hasta que Control Escolar los autorice (Permisos y Roles)
 $('#sel-turno-stats').toggleClass('d-none', !(rol === 'director' || rol === 'subdirector'));   // Director y Subdirector ven las gráficas de ambos turnos
 $('#bloque-permisos-roles').toggleClass('d-none', !esSecretario);
 $('#bloque-claves').toggleClass('d-none', rol !== 'control');   // Encargado: solo Director, Subdirector y orientadores de su turno (el servidor filtra y valida)
 if (rol === 'control') cargarClaves(true);
 $('#bloque-plantilla-oficial').toggleClass('d-none', rol !== 'control'); // solo Control Escolar ve el bloque
 $('#plantilla-ambos-turnos').closest('.form-check').toggleClass('d-none', !!turnoSesion);   // "los dos turnos" solo lo usa el Secretario Escolar
 configurarPanelOrientador();
}
function guardarPermisoRol() {
 const rol = $('#select-rol-permiso').val(), tarea = $('#select-tarea-permiso').val();
 if (!confirm('¿Cambiar el permiso de ' + nombresRoles[rol] + ' a "' + (tarea === 'editar' ? 'Puede editar / realizar acciones (incluye cámara)' : 'Solo visualizar') + '"?')) return;
 db.permisos[rol] = tarea; save();
 $('#resumen-permisos').text('Permiso actualizado: ' + nombresRoles[rol] + ' → ' + (tarea === 'editar' ? 'Puede editar / realizar acciones (incluye cámara)' : 'Solo visualizar'));
 sincronizarConServidor('guardar_permisos', db.permisos);
}
/* ============ CONTRASEÑAS (solo Control Escolar) ============ */
let clavesOrientadores = [];   // [{id, nombre, propia}] que devuelve el servidor
let _clavesPrecargadas = false;   // las contraseñas ya llegaron con el inicio de sesión / la página: la primera carga no pide nada
/* Aplica lo que el servidor manda junto con el inicio de sesión (o dentro de la página): estado completo y contraseñas.
   Así el panel se abre con todo ya cargado, sin esperar otras peticiones. */
function aplicarPrecarga(d) {
 if (!d) return;
 if (d.estado && d.estado.datos) { try { fusionarServidor(d.estado.datos, 0); _etagEstado = d.estado.etag; } catch (e) {} }
 if (d.claves && d.claves.datos && d.claves.datos.ok) {
  clavesOrientadores = d.claves.datos.orientadores || [];
  clavesRoles = d.claves.datos.roles || [];
  _etagClaves = d.claves.etag;
  _clavesPrecargadas = true;
 }
}
let _tickClaves = 0;
function vigilarClaves() {
 // Con el aviso instantáneo (pulso) activo esta consulta es solo un respaldo (cada 6 s); sin él, sigue cada 2 s como antes
 if (!temporizadorClaves) temporizadorClaves = setInterval(() => { if (rolActivo === 'control' && !document.hidden && (!_pulsoVivo() || ++_tickClaves % 3 === 0)) cargarClaves(); }, 2000);
}
function llamarClaves(url, metodo, cuerpo, reintento) {
 return fetch(url, {
  method: metodo,
  headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''},
  body: cuerpo ? JSON.stringify(cuerpo) : undefined
 }).then(r => {
  if (r.status === 419 && !reintento) return refrescarCsrf().then(() => llamarClaves(url, metodo, cuerpo, true));
  if (r.status === 401) { sesionExpirada(); return {ok:false, mensaje:'Tu sesión expiró.'}; }
  return r.json().catch(() => ({})).then(d => {
   // Los errores de datos incorrectos llegan como {message, errors}
   if (!r.ok && !d.mensaje) d.mensaje = (d.errors && Object.values(d.errors)[0][0]) || d.message || 'No se pudo guardar.';
   return {...d, ok: r.ok && d.ok !== false};
  });
 }).catch(() => ({ok:false, mensaje:'Sin conexión con el servidor. Inténtalo de nuevo cuando haya internet.'}));   // sin internet: no se queda un error sin capturar
}
const NOMBRES_CUENTA = {director: 'Director', subdirector: 'Subdirector', orientador: 'Orientadores · contraseña general', control: 'Secretario Escolar (mi cuenta)', lector: 'Lector Fijo'};
let clavesRoles = [];        // [{rol, borrada, bloqueada}]
let cuentaSel = '';          // 'rol:director' | 'rol:control' | 'ori:ID' | '' (ninguna)
let menuOriAbierto = false;  // lista desplegable de orientadores abierta
let claveEntrega = null;     // {para, correo, clave}: solo en memoria, se borra al ocultar la tarjeta
let temporizadorClaves = null;
function etiquetaCuenta(borrada, bloqueada) {
 return bloqueada ? '<span class="etq mal">Bloqueada</span>' : borrada ? '<span class="etq mal">Sin contraseña</span>' : '<span class="etq bien">Activa</span>';
}
/*
 * Control Escolar revisa cada 2 s si alguien pulsó "¿Olvidaste tu contraseña?". Se manda la marca de versión (ETag) a mano para que,
 * si nada cambió, el servidor responda "sin cambios" (304) y no se vuelva a dibujar nada (así se puede revisar seguido sin costo).
 */
let _etagClaves = null, _cargandoClaves = false;
let _versionClaves = 0;     // sube con cada cambio hecho aquí: una consulta que salió antes ya trae datos viejos y se descarta
let _accionesClaves = 0;    // acciones (desbloquear, borrar, guardar...) que siguen en camino al servidor
function cargarClaves(forzar) {
 if (forzar && _clavesPrecargadas) {   // ya llegaron con el inicio de sesión: solo se dibujan (cero esperas)
  _clavesPrecargadas = false;
  vigilarClaves();
  renderClaves();
  return Promise.resolve();
 }
 // Con "forzar" (al abrir el panel) se dibuja YA lo que hay en memoria y se actualiza detrás, sin dejar el panel vacío esperando
 if (forzar && (clavesRoles.length || clavesOrientadores.length)) renderClaves();
 if (!forzar && (_cargandoClaves || _accionesClaves > 0)) return Promise.resolve();   // la revisión periódica no estorba una acción en curso
 _cargandoClaves = true;
 const version = _versionClaves;
 const cab = {'Accept': 'application/json'};
 if (_etagClaves) cab['If-None-Match'] = _etagClaves;
 return fetchT('/api/sica/claves', {headers: cab, cache: 'no-store'}, 10000).then(r => {
  if (r.status === 304) return null;
  if (r.status === 401) { sesionExpirada(); return null; }
  if (!r.ok) return null;
  const et = r.headers.get('ETag');
  return r.json().then(d => { d._etag = et; return d; });
 }).then(d => {
  vigilarClaves();
  if (!d || !d.ok) return;
  if (version !== _versionClaves) return;   // salió antes de un cambio que acabas de hacer: sus datos ya están viejos
  _etagClaves = d._etag;
  clavesOrientadores = d.orientadores || [];
  clavesRoles = d.roles || [];
  renderClaves();
 }).catch(() => {}).then(() => { _cargandoClaves = false; if (_clavesSucias && !_accionesClaves) pedirClavesYa(); });
}
/* Aviso instantáneo de cambio en las contraseñas / "olvidé mi contraseña": se consulta YA; si ahora hay otra consulta o acción en curso, se repite al terminar */
let _clavesSucias = false;
function pedirClavesYa() {
 if (rolActivo !== 'control') return;
 if (_cargandoClaves || _accionesClaves > 0) { _clavesSucias = true; return; }
 _clavesSucias = false;
 cargarClaves();
}
/* Acciones sobre las contraseñas: la pantalla cambia AL INSTANTE (sin esperar al servidor) y la petición va detrás.
   Si el servidor la rechaza, se regresa todo a como estaba y se avisa. */
function copiaClaves() { return JSON.parse(JSON.stringify({r: clavesRoles, o: clavesOrientadores})); }
function restaurarClaves(c) { clavesRoles = c.r; clavesOrientadores = c.o; }
function cambiarLocalClaves(c, cambios) {   // c = datosCuenta(); cambios = campos de la cuenta que cambian de inmediato
 const cta = c.tipo === 'ori' ? clavesOrientadores.find(x => x.id === cuentaSel.slice(4)) : clavesRoles.find(x => x.rol === c.rol);
 if (cta) Object.assign(cta, cambios);
}
function enviarClaves(url, metodo, cuerpo, copia, mensajeError) {
 _accionesClaves++; _versionClaves++;
 return llamarClaves(url, metodo, cuerpo).then(d => {
  _accionesClaves--; _versionClaves++;
  if (_clavesSucias && !_accionesClaves) setTimeout(pedirClavesYa, 0);   // llegó un aviso de cambio mientras esta acción iba en camino
  if (!d.ok) {
   if (copia) { restaurarClaves(copia); renderClaves(); }
   $('#resumen-claves').text('');
   alert(d.mensaje || mensajeError);
  }
  return d;
 });
}
document.addEventListener('visibilitychange', () => { if (!document.hidden && rolActivo === 'control' && temporizadorClaves) cargarClaves(); });
function datosCuenta() {
 if (cuentaSel.startsWith('enc:')) {   // cuenta de un Encargado de turno: solo el Secretario Escolar la cambia
  const t = cuentaSel.slice(4);
  return {nombre: 'Encargado de Control Escolar (' + t + ')', tipo: 'enc', turno: t, borrada: false, bloqueada: false, correo: 'encargado.' + t.toLowerCase() + '@epo6.edu.mx'};
 }
 if (cuentaSel.startsWith('ori:')) {
  const o = clavesOrientadores.find(x => x.id === cuentaSel.slice(4));
  return o ? {nombre: o.nombre, tipo: 'ori', borrada: o.estado === 'borrada', bloqueada: !!o.bloqueada, propia: o.estado === 'propia', correo: correosRoles.orientador || ''} : null;
 }
 if (cuentaSel.startsWith('rol:')) {
  const rol = cuentaSel.slice(4), r = clavesRoles.find(x => x.rol === rol) || {};
  return {nombre: NOMBRES_CUENTA[rol] || rol, tipo: 'rol', rol: rol, control: rol === 'control', borrada: !!r.borrada, bloqueada: !!r.bloqueada, correo: correosRoles[rol] || ''};
 }
 return null;
}
function renderClaves() {
 const alerta = (b, o) => (b || o) ? ' alerta' : '';
 const rolBtn = rol => {
  const r = clavesRoles.find(x => x.rol === rol) || {};
  return '<button type="button" class="btn-cuenta' + (cuentaSel === 'rol:' + rol ? ' activa' : '') + alerta(r.borrada, r.bloqueada) + '" onclick="elegirCuenta(\'rol:' + rol + '\')">' +
   esc(NOMBRES_CUENTA[rol]) + (rol === 'control' ? '' : ' ' + etiquetaCuenta(r.borrada, r.bloqueada)) + '</button>';
 };
 const oSel = cuentaSel.startsWith('ori:') ? clavesOrientadores.find(x => x.id === cuentaSel.slice(4)) : null;
 const pendientesOri = clavesOrientadores.filter(o => o.bloqueada || o.estado === 'borrada').length;
 const items = clavesOrientadores.length ? clavesOrientadores.map(o =>
  '<button type="button" class="dd-item" onclick="elegirCuenta(\'ori:' + esc(o.id) + '\')"><span>' + esc(o.nombre) + '</span>' +
  (o.bloqueada ? '<span class="etq mal">Bloqueada</span>' : o.estado === 'borrada' ? '<span class="etq mal">Sin contraseña</span>' : o.estado === 'propia' ? '<span class="etq bien">Propia</span>' : '<span class="etq">General</span>') + '</button>'
 ).join('') : '<div class="small text-muted p-2">' + (turnoSesion ? 'Aún no hay orientadores con grupo en tu turno.' : 'Aún no hay orientadores dados de alta.') + '</div>';
 const personal = '<div class="dd-ori"><button type="button" class="btn-cuenta' + ((menuOriAbierto || oSel) ? ' activa' : '') + alerta(pendientesOri && !oSel, false) + '" onclick="alternarMenuOrientadores()">' +
  'Orientadores · contraseña personal' + (oSel ? ': ' + esc(oSel.nombre) : (pendientesOri ? ' <span class="etq mal">' + pendientesOri + '</span>' : '')) +
  ' </button>' +
  '<div class="dd-menu' + (menuOriAbierto ? '' : ' d-none') + '">' + items + '</div></div>';
 const encBtn = t => '<button type="button" class="btn-cuenta' + (cuentaSel === 'enc:' + t ? ' activa' : '') + '" onclick="elegirCuenta(\'enc:' + t + '\')">Encargado de Control Escolar (' + t + ')</button>';
 // Encargado de turno: Director, Subdirector y los orientadores de su turno. Secretario Escolar: todo, incluidas las cuentas de los Encargados.
 $('#botones-roles-clave').html(turnoSesion
  ? rolBtn('director') + rolBtn('subdirector') + personal
  : rolBtn('director') + rolBtn('subdirector') + rolBtn('orientador') + personal + rolBtn('lector') + rolBtn('control') + encBtn('Matutino') + encBtn('Vespertino'));
 // Resumen de cuentas que esperan a Control Escolar
 const esperan = [];
 clavesRoles.forEach(r => { if (r.bloqueada || r.borrada) esperan.push(NOMBRES_CUENTA[r.rol] || r.rol); });
 clavesOrientadores.forEach(o => { if (o.bloqueada || o.estado === 'borrada') esperan.push(o.nombre); });
 $('#resumen-bloqueadas').html(esperan.length ? '<span class="badge bg-danger me-1">' + esperan.length + '</span> Esperan una contraseña nueva: <b>' + esperan.map(esc).join(', ') + '</b>' : '<span class="text-success">Ninguna cuenta está esperando contraseña.</span>');
 renderPanelCuenta();
 sincronizarBurbujas();
}
function renderPanelCuenta() {
 const c = datosCuenta();
 $('#panel-cuenta-clave').toggleClass('d-none', !c);
 if (!c) return;
 $('#panel-titulo').text(c.nombre);
 $('#panel-estado').html((c.control || c.tipo === 'enc') ? '' : etiquetaCuenta(c.borrada, c.bloqueada));
 $('#campo-clave-actual').toggleClass('d-none', !c.control);
 $('#btn-generar-guardar').toggleClass('d-none', !!c.control);   // en un clic: genera + guarda (no aplica a la propia de Control, que pide la actual)
 $('#btn-borrar-clave').toggleClass('d-none', !!c.control || c.tipo === 'enc' || c.rol === 'lector' || c.borrada);   // las cuentas de la entrada y de los Encargados no se dejan sin contraseña
 $('#btn-desbloquear-clave').toggleClass('d-none', !c.bloqueada);
 $('#btn-quitar-clave').toggleClass('d-none', !(c.tipo === 'ori' && c.propia));
 $('#panel-ayuda').text(c.control ? 'Para cambiar tu propia contraseña escribe primero la actual.'
  : c.rol === 'lector' ? 'Cuenta de la computadora de la entrada (Lector Fijo). Genera una contraseña nueva y entrégala en persona; la anterior dejará de servir.'
  : c.tipo === 'enc' ? 'Solo el Secretario Escolar puede cambiar la contraseña de un Encargado. Genera una nueva y entrégasela en persona; la anterior dejará de servir y se cerrará su sesión.'
  : c.bloqueada ? 'La persona marcó "¿Olvidaste tu contraseña?" y no puede entrar. Borra la anterior y genera una nueva para darle acceso otra vez.'
  : c.borrada ? 'No tiene contraseña: no puede entrar. Genera una nueva y entrégasela.'
  : c.tipo === 'ori' && !c.propia ? 'Usa la contraseña general del rol Orientador. Genera una propia para que no la comparta.'
  : 'Puedes borrar su contraseña o generarle una nueva directamente.');
}
/* Tocar un botón ya activo lo cierra: el panel y la lista se pliegan y todo lo de abajo sube */
function cerrarCuenta() {
 cuentaSel = ''; menuOriAbierto = false;
 limpiarCamposClave(); ocultarEntrega(); $('#resumen-claves').text('');
 renderClaves();
}
function elegirCuenta(v) {
 if (cuentaSel === v) { cerrarCuenta(); return; }
 if (cuentaSel) { limpiarCamposClave(); ocultarEntrega(); $('#resumen-claves').text(''); }
 cuentaSel = v; menuOriAbierto = false;
 renderClaves();
 setTimeout(() => { const el = document.getElementById('panel-cuenta-clave'); if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'nearest'}); }, 0);
}
function alternarMenuOrientadores() {
 if (menuOriAbierto || cuentaSel.startsWith('ori:')) { cerrarCuenta(); return; }
 if (cuentaSel) { cuentaSel = ''; limpiarCamposClave(); ocultarEntrega(); $('#resumen-claves').text(''); }
 menuOriAbierto = true;
 renderClaves();
}
$(document).on('click', function (e) {
 if (menuOriAbierto && !$(e.target).closest('.dd-ori').length) { menuOriAbierto = false; renderClaves(); }
});
/* Burbujas para Control Escolar: aparecen cuando otra cuenta pulsa "¿Olvidaste tu contraseña?" */
let burbujasVistas = {};
/*
 * ---- Avisos entre pestañas del mismo navegador ----
 * Cuando sale un aviso (como "X solicita su nueva contraseña"), las demás pestañas que siguen en la pantalla de inicio
 * lo reciben y ENTRAN SOLAS al sistema con la sesión que ya está abierta, para que el aviso no se quede sin verse.
 * Usa un canal de comunicación entre pestañas (y, como respaldo en navegadores viejos, lo guardado en el navegador); la sesión sigue siendo la del servidor.
 */
const _canalAvisos = ('BroadcastChannel' in window) ? new BroadcastChannel('sica_avisos') : null;
function avisarOtrasPestanas(msg) {
 try {
  if (_canalAvisos) _canalAvisos.postMessage(msg);
  else localStorage.setItem('sica_aviso', JSON.stringify({m: msg, t: Date.now()}));
 } catch (e) {}
}
/* ---- Sonido del aviso ----
   Dos tonos cortos hechos con el navegador (no hay archivo de audio). Los navegadores solo dejan sonar después de que la persona
   toca o teclea algo en la página, por eso el audio se "desbloquea" con el primer clic o tecla de cada pestaña. */
let _audioCtx = null, _sonidoPendiente = null, _tonosActivos = [];
/* Sin retraso: el audio se pide con la latencia más baja ("interactive") y se "calienta" con un sonido mudo en el mismo toque que lo desbloquea
   (así el primer tono ya no espera a que el navegador encienda la salida de audio). */
function _calentarAudio() {
 try {
  const b = _audioCtx.createBuffer(1, 1, 22050), s = _audioCtx.createBufferSource();
  s.buffer = b; s.connect(_audioCtx.destination); s.start(0);
 } catch (e) {}
}
function desbloquearAudio() {
 try {
  const AC = window.AudioContext || window.webkitAudioContext;
  if (!AC) return;
  if (!_audioCtx) {
   try { _audioCtx = new AC({latencyHint: 'interactive'}); } catch (e) { _audioCtx = new AC(); }
   _calentarAudio();
  }
  // 'suspended' (normal) o 'interrupted' (iPhone tras una llamada o al bloquear la pantalla)
  if (_audioCtx.state !== 'running') _audioCtx.resume().then(() => {
   _calentarAudio();
   // Si el aviso llegó antes de que alguien tocara la página, suena en cuanto se toca
   if (_sonidoPendiente) { const v = _sonidoPendiente; _sonidoPendiente = null; sonarAviso(v); }
  }).catch(() => {});
 } catch (e) {}
}
['pointerdown', 'keydown', 'touchstart'].forEach(ev => document.addEventListener(ev, desbloquearAudio, {passive: true}));
document.addEventListener('visibilitychange', () => { if (!document.hidden && _audioCtx && _audioCtx.state !== 'running') desbloquearAudio(); });
/* ---- Voz del lector: "Bienvenido" al registrar la entrada, "Hasta luego" al registrar la salida y "Ya estás registrado" si pasa la credencial otra vez. Usa la voz en español del propio navegador o teléfono (no hay archivo de audio). ---- */
function fraseDeVoz(modo, fecha) {
 if (modo === 'Entrada') return 'Bienvenido';
 if (modo === 'Salida') return 'Hasta luego';
 return '';
}
function decirVoz(texto) {
 try {
  if (!texto || !('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') return;
  const ss = window.speechSynthesis, u = new SpeechSynthesisUtterance(texto), voces = ss.getVoices ? ss.getVoices() : [];
  const voz = voces.find(v => /^es[-_]MX/i.test(v.lang)) || voces.find(v => /^es/i.test(v.lang));
  if (voz) u.voice = voz;
  u.lang = voz ? voz.lang : 'es-MX'; u.rate = 1; u.volume = 1;
  if (ss.speaking || ss.pending) ss.cancel();   // si se juntaron varias credenciales, el saludo del último alumno suena de inmediato (no espera al anterior)
  ss.speak(u);
 } catch (e) {}
}
try { if ('speechSynthesis' in window) { window.speechSynthesis.getVoices(); window.speechSynthesis.addEventListener('voiceschanged', () => window.speechSynthesis.getVoices()); } } catch (e) {}
/* Tono del lector (pistola USB / teclado): corto y agudo = registrado; dos graves = error. Si el audio aún se estaba despertando, suena en cuanto despierta (antes se perdía). */
function tonoEscaneo(ok) {
 const tocar = () => {
  const t0 = _audioCtx.currentTime;
  (ok ? [[1320, 0, 0.1]] : [[330, 0, 0.12], [330, 0.16, 0.12]]).forEach(([hz, ret, dur]) => {
   const osc = _audioCtx.createOscillator(), vol = _audioCtx.createGain();
   osc.type = 'square'; osc.frequency.value = hz;
   vol.gain.setValueAtTime(0.0001, t0 + ret);
   vol.gain.exponentialRampToValueAtTime(0.15, t0 + ret + 0.004);   // arranque casi instantáneo (antes 10 ms)
   vol.gain.exponentialRampToValueAtTime(0.0001, t0 + ret + dur);
   osc.connect(vol); vol.connect(_audioCtx.destination);
   osc.start(t0 + ret); osc.stop(t0 + ret + dur + 0.05);
  });
 };
 try {
  desbloquearAudio();
  if (!_audioCtx) return;
  if (_audioCtx.state === 'running') tocar();
  else _audioCtx.resume().then(() => { if (_audioCtx.state === 'running') tocar(); }).catch(() => {});
 } catch (e) {}
}
/* veces = cuántas repeticiones del par de tonos (las solicitudes de contraseña suenan 3 veces para que se note) */
function sonarAviso(veces) {
 try {
  desbloquearAudio();
  if (!_audioCtx || _audioCtx.state !== 'running') { _sonidoPendiente = veces || 1; return; }   // aún sin ningún clic en esta pestaña
  const t0 = _audioCtx.currentTime;
  for (let v = 0; v < (veces || 1); v++) {
   [[880, 0], [1175, 0.16]].forEach(([hz, retraso]) => {
    const ini = t0 + v * 0.8 + retraso;
    const osc = _audioCtx.createOscillator(), vol = _audioCtx.createGain();
    osc.type = 'sine'; osc.frequency.value = hz;
    vol.gain.setValueAtTime(0.0001, ini);
    vol.gain.exponentialRampToValueAtTime(0.5, ini + 0.006);   // el aviso empieza a sonar al instante (antes 20 ms de subida)
    vol.gain.exponentialRampToValueAtTime(0.0001, ini + 0.35);
    osc.connect(vol); vol.connect(_audioCtx.destination);
    osc.start(ini); osc.stop(ini + 0.4);
    const par = {osc: osc, vol: vol};
    _tonosActivos.push(par);
    osc.onended = () => { const i = _tonosActivos.indexOf(par); if (i >= 0) _tonosActivos.splice(i, 1); };
   });
  }
 } catch (e) {}
}
/* Corta AL INSTANTE el sonido que esté sonando o programado (antes, al silenciar, terminaba de sonar la tanda que ya estaba en marcha) */
function silenciarSonidoYa() {
 _sonidoPendiente = null;
 const lista = _tonosActivos.splice(0);
 lista.forEach(p => {
  try { p.vol.gain.cancelScheduledValues(0); p.vol.gain.setValueAtTime(0.0001, _audioCtx.currentTime); } catch (e) {}
  try { p.osc.stop(); } catch (e) {}
  try { p.osc.disconnect(); p.vol.disconnect(); } catch (e) {}
 });
}
let _entrandoPorAviso = false;
let _esSecundaria = false;      // true en una pestaña que entró sola por un aviso (la "principal" es la que inició sesión a mano)
let _solicitudPendiente = null; // cuenta cuya burbuja se pulsó en la otra pestaña: se abre en cuanto Control Escolar entre aquí
let _confirmarEnvio = null;
/* Si entrar tarda (internet lento, servidor ocupado), aparece un botón para recargar la pestaña */
function mostrarAvisoLento(mostrar) {
 let el = document.getElementById('aviso-lento');
 if (!mostrar) { if (el) el.remove(); return; }
 if (el) return;
 el = document.createElement('div');
 el.id = 'aviso-lento';
 el.setAttribute('role', 'status');
 el.style.cssText = 'position:fixed;left:50%;bottom:18px;transform:translateX(-50%);z-index:2100;background:#fff;border:1px solid #800020;border-radius:2rem;padding:.5rem .55rem .5rem 1.1rem;box-shadow:0 8px 24px rgba(0,0,0,.25);display:flex;align-items:center;gap:.7rem;font-size:.9rem;max-width:calc(100% - 24px)';
 el.innerHTML = '<span class="spinner-border spinner-border-sm" style="color:#800020" aria-hidden="true"></span><span>Entrando al sistema…</span>' +
  '<button type="button" class="btn btn-vinotinto btn-sm rounded-pill px-3" onclick="location.reload()">Recargar</button>';
 document.body.appendChild(el);
}
function entrarSiHaySesion() {
 if (rolActivo || _entrandoPorAviso) return;
 _entrandoPorAviso = true;
 // La barra "Entrando al sistema… Recargar" SOLO sale si el servidor confirmó que hay una sesión abierta y entrar tarda de verdad.
 // Antes salía con solo esperar la respuesta (servidor lento o sin sesión) y aparecía cada vez que se volvía a la pestaña de inicio.
 let reloj = null;
 const vigila = setInterval(() => { if (rolActivo) { limpiar(); mostrarAvisoLento(false); } }, 300);
 const limpiar = () => { clearTimeout(reloj); clearInterval(vigila); };
 fetchT('/auth/me?estado=1', {headers: {'Accept': 'application/json'}, cache: 'no-store'}, 8000)
  .then(r => r.ok ? r.json() : null)
  .then(d => {
   if (d && d.ok) aplicarPrecarga(d);
   if (!d || !d.ok || rolActivo) { if (!rolActivo) { limpiar(); mostrarAvisoLento(false); } return; }   // sin sesión en el servidor: se queda en el login
   if (d.csrf) $('meta[name="csrf-token"]').attr('content', d.csrf);
   _esSecundaria = true;
   reloj = setTimeout(() => { if (!rolActivo) mostrarAvisoLento(true); }, 2500);   // hay sesión y pasados 2.5 s aún no entra: botón Recargar
   restaurarSesion({rol: d.rol, nombre: d.nombre, email: d.email, turno: d.turno});
   setTimeout(limpiar, 60000);   // la vigilancia termina sola si pasado un minuto aún no entra
  })
  .catch(() => { limpiar(); mostrarAvisoLento(false); })   // sin respuesta del servidor: no hay nada que "entrar", se queda en el login sin avisos
  .then(() => { _entrandoPorAviso = false; });
}
/* Pestaña PRINCIPAL: otra pestaña (la secundaria) pidió atender una solicitud -> aquí se pide iniciar sesión como Control Escolar */
function irAControl(cuenta, silencio) {
 if (!silencio) sonarAviso();
 if (rolActivo === 'control') { abrirSolicitudCuenta(cuenta); return; }
 if (rolActivo) return;
 _solicitudPendiente = cuenta;
 $('#rol-select').val('secretario');
 mostrarSeccion('vista-login');   // ya llena el correo de Control Escolar
 $('#input-clave').trigger('focus');
 try { window.focus(); } catch (e) {}
 // Los navegadores no dejan cambiar de pestaña a la fuerza: se avisa en el título para que se note cuál es
 const titulo = document.title;
 document.title = 'Control Escolar: inicia sesión';
 const volver = () => { if (!document.hidden) { document.title = titulo; document.removeEventListener('visibilitychange', volver); } };
 document.addEventListener('visibilitychange', volver);
 volver();
}
function alRecibirAviso(msg) {
 if (!msg) return;
 if (msg.tipo === 'aviso') entrarSiHaySesion();
 else if (msg.tipo === 'ir-control' && !_esSecundaria) { avisarOtrasPestanas({tipo: 'ack-control'}); irAControl(msg.cuenta); }
 else if (msg.tipo === 'ack-control' && _confirmarEnvio) _confirmarEnvio();
}
if (_canalAvisos) _canalAvisos.onmessage = e => alRecibirAviso(e.data);
window.addEventListener('storage', e => {
 if (e.key !== 'sica_aviso' || !e.newValue) return;
 try { alRecibirAviso(JSON.parse(e.newValue).m); } catch (x) {}
});
// Una pestaña que se quedó en el login (o se "durmió") revisa al volver a verla si ya hay sesión abierta
document.addEventListener('visibilitychange', () => { if (!document.hidden && !rolActivo) entrarSiHaySesion(); });
function sincronizarBurbujas() {
 if (rolActivo !== 'control' || turnoSesion) { if (rolActivo) { $('#burbujas-claves').empty(); _pendientesAviso = []; vigilarRepeticion(); } return; }   // sin sesión las dibuja la consulta pública de abajo
 $('#burbujas-claves .burbuja .btn-dar-acceso').text('Dar acceso');   // las que salieron en la pantalla de inicio
 pintarBurbujas(clavesRoles, clavesOrientadores, true);
}
/* roles / orientadores con la misma forma que /api/sica/claves (bloqueada, olvido_at). avisar = avisar también a las otras pestañas */
function pintarBurbujas(roles, orientadores, avisar) {
 const pend = [];
 roles.forEach(r => { if (r.bloqueada) pend.push({cuenta: 'rol:' + r.rol, nombre: NOMBRES_CUENTA[r.rol] || r.rol, k: 'rol:' + r.rol + '|' + r.olvido_at}); });
 orientadores.forEach(o => { if (o.bloqueada) pend.push({cuenta: 'ori:' + o.id, nombre: 'Orientador ' + o.nombre, k: 'ori:' + o.id + '|' + o.olvido_at}); });
 const claves = pend.map(p => p.k);
 _pendientesAviso = claves;
 $('#burbujas-claves .burbuja').each(function () { if (claves.indexOf($(this).attr('data-k')) === -1) $(this).remove(); });
 let hayNueva = false;
 pend.forEach(p => {
  if (burbujasVistas[p.k]) return;
  burbujasVistas[p.k] = true;
  if (!estaMudo(p.k)) hayNueva = true;   // una alerta que ya se silenció (por ejemplo, antes de recargar la página) no vuelve a sonar
  if (avisar) avisarOtrasPestanas({tipo: 'aviso', k: p.k, nombre: p.nombre});   // las otras pestañas en el login entran y lo ven también
  $('#burbujas-claves').append(
   '<div class="burbuja' + (estaMudo(p.k) ? ' silenciada' : '') + '" role="alert" style="cursor:pointer" onclick="clicBurbuja(this, event)" data-k="' + esc(p.k) + '" data-cuenta="' + esc(p.cuenta) + '">' +
   '<button type="button" class="burbuja-x" aria-label="Cerrar" onclick="cerrarBurbuja(this, event)">&times;</button>' +
   '<div class="fw-bold">' + esc(p.nombre) + ' solicita su nueva contraseña</div>' +
   '<div class="small mt-1">Marcó "¿Olvidaste tu contraseña?". Su cuenta quedó bloqueada y no podrá entrar hasta que le des acceso.</div>' +
   '<div class="burbuja-acciones">' +
   '<button type="button" class="btn btn-sm btn-light fw-semibold btn-dar-acceso" onclick="clicBurbuja(this, event)">' + (rolActivo ? 'Dar acceso' : 'Entrar como Control Escolar') + '</button>' +
   '<button type="button" class="burbuja-mudo" onclick="alternarMudoBurbuja(this, event)"></button>' +
   '</div></div>');
 });
 $('#burbujas-claves .burbuja').each(function () { pintarMudo($(this)); });
 if (hayNueva) sonarAviso(VECES_PRIMER_AVISO);
 vigilarRepeticion();
}
/*
 * ---- Repetir el sonido mientras nadie atienda la alerta, y poder silenciarla ----
 * Mientras haya una burbuja sin atender y sin silenciar, el sonido es CONSTANTE: una tanda detrás de otra (cada REPETIR_AVISO_MS) hasta que la silencien o den acceso.
 * La burbuja se va sola en cuanto Control Escolar le da acceso a esa cuenta (la consulta ya no la trae) y con ella se detiene el sonido.
 * El botón "Silenciar" apaga el sonido de ESA alerta (la burbuja se queda a la vista); se guarda en este navegador,
 * así sigue en silencio aunque se recargue la página o haya otras pestañas abiertas. Si la misma persona vuelve a pulsar
 * "¿Olvidaste tu contraseña?" es una solicitud nueva (otra hora) y vuelve a sonar.
 */
const REPETIR_AVISO_MS = 1600;   // = lo que dura una tanda de VECES_REPETICION: una empieza justo cuando termina la anterior, sin silencios largos
const VECES_PRIMER_AVISO = 2;   // cada vez = par de tonos de 0.8 s
const VECES_REPETICION = 2;     // 2 x 0.8 s = 1.6 s por tanda
const CLAVE_MUDOS = 'sica_avisos_mudos';
let _repiteAviso = null;
let _pendientesAviso = [];   // solicitudes que siguen sin atender (cuenta aún bloqueada), aunque su burbuja ya no esté a la vista
function leerMudos() {
 try {
  const m = JSON.parse(localStorage.getItem(CLAVE_MUDOS) || '{}') || {};
  const hoy = Date.now();
  Object.keys(m).forEach(k => { if (hoy - m[k] > 86400000) delete m[k]; });   // se olvidan los de más de un día
  return m;
 } catch (e) { return {}; }
}
function estaMudo(k) { return !!leerMudos()[k]; }
function fijarMudo(k, mudo) {
 try {
  const m = leerMudos();
  if (mudo) m[k] = Date.now(); else delete m[k];
  localStorage.setItem(CLAVE_MUDOS, JSON.stringify(m));
 } catch (e) {}
}
function pintarMudo(b) {   // b = burbuja: el texto del botón y su aspecto siguen al estado guardado
 const mudo = estaMudo(b.attr('data-k'));
 b.toggleClass('silenciada', mudo);
 b.find('.burbuja-mudo')
  .text(mudo ? 'Activar sonido' : 'Silenciar')
  .attr('title', mudo ? 'Volver a activar el sonido de esta alerta' : 'Silenciar el sonido de esta alerta (la burbuja se queda)');
}
function alternarMudoBurbuja(btn, ev) {
 if (ev) ev.stopPropagation();   // no cuenta como pulsar la burbuja (no abre la solicitud)
 const b = $(btn).closest('.burbuja');
 const k = b.attr('data-k'), alSilenciar = !estaMudo(k);
 fijarMudo(k, alSilenciar);
 pintarMudo(b);
 if (alSilenciar && !_pendientesAviso.some(x => !estaMudo(x))) silenciarSonidoYa();   // no queda ninguna sin silenciar: se calla ya
 vigilarRepeticion();
}
function cerrarBurbuja(btn, ev) {   // la "x" quita la burbuja y también silencia esa alerta
 if (ev) ev.stopPropagation();
 const b = $(btn).closest('.burbuja');
 fijarMudo(b.attr('data-k'), true);
 b.remove();
 if (!_pendientesAviso.some(x => !estaMudo(x))) silenciarSonidoYa();
 vigilarRepeticion();
}
/* Enciende el temporizador solo cuando hay alguna burbuja y lo apaga cuando ya no queda ninguna */
function vigilarRepeticion() {
 const hay = _pendientesAviso.length > 0;
 if (hay && !_repiteAviso) _repiteAviso = setInterval(repetirAviso, REPETIR_AVISO_MS);
 else if (!hay && _repiteAviso) { clearInterval(_repiteAviso); _repiteAviso = null; silenciarSonidoYa(); }   // ya dieron acceso: se calla al momento
}
function repetirAviso() {
 $('#burbujas-claves .burbuja').each(function () { pintarMudo($(this)); });   // por si en otra pestaña la silenciaron
 const suena = _pendientesAviso.some(k => !estaMudo(k));   // suena mientras haya una solicitud sin atender y sin silenciar
 if (suena) sonarAviso(VECES_REPETICION);
 else vigilarRepeticion();
}
/* Pantalla de inicio (sin sesión): consulta cada 2 s quién pidió contraseña nueva y saca la burbuja con sonido para que Control Escolar entre */
let _consultandoOlvidos = false, _etagOlvidos = null;
var _canalOlvidos = ('BroadcastChannel' in window) ? new BroadcastChannel('sica_olvidos') : null;
function avisarOlvido() { try { if (_canalOlvidos) _canalOlvidos.postMessage(Date.now()); } catch (e) {} }
function consultarOlvidosInicio() {
 if (rolActivo || _consultandoOlvidos) return;
 _consultandoOlvidos = true;
 // Se manda la marca de versión (ETag) a mano: si nada cambió, el servidor responde "sin cambios" (304) y sin datos (se consulta cada 1.5 s en cada equipo)
 const cab = {'Accept': 'application/json'};
 if (_etagOlvidos) cab['If-None-Match'] = _etagOlvidos;
 fetchT('/api/sica/olvidos', {headers: cab, cache: 'no-store'}, 6000)
  .then(r => { if (!r.ok) return null; const et = r.headers.get('ETag'); return r.json().then(d => { d._etag = et; return d; }); })
  .then(d => { if (d && d.ok && !rolActivo) { _etagOlvidos = d._etag; pintarBurbujas(d.roles || [], d.orientadores || [], false); } })
  .catch(() => {})
  .then(() => { _consultandoOlvidos = false; if (_olvidosSucios) pedirOlvidosYa(); });
}
/* Aviso instantáneo (pulso) en la pantalla de inicio: se consulta YA; si hay otra consulta en curso, se repite al terminar */
let _olvidosSucios = false, _tickOlvidos = 0;
function pedirOlvidosYa() {
 if (rolActivo || _olvidoEnCurso) return;
 if (_consultandoOlvidos) { _olvidosSucios = true; return; }
 _olvidosSucios = false;
 consultarOlvidosInicio();
}
/* Pulsar la burbuja (o "Dar acceso"). En la pestaña principal abre la solicitud aquí mismo; en una pestaña secundaria
   (la que entró sola por el aviso) manda a la pestaña principal a iniciar sesión como Control Escolar, rápido. */
function clicBurbuja(el, ev) {
 if (ev && $(ev.target).closest('.burbuja-x').length) return;
 if (ev) ev.stopPropagation();
 if (!rolActivo) {   // pantalla de inicio: se pide iniciar sesión como Control Escolar; al entrar se abre esa solicitud
  $(el).closest('.burbuja').find('.small').text('Inicia sesión como Control Escolar para darle acceso.');
  irAControl($(el).closest('.burbuja').attr('data-cuenta'), true);
  return;
 }
 if (!_esSecundaria) { abrirSolicitud(el); return; }
 const b = $(el).closest('.burbuja');
 const cuenta = b.attr('data-cuenta');
 let respondio = false;
 _confirmarEnvio = () => {
  respondio = true; _confirmarEnvio = null;
  b.find('.small').text('Enviado a la pestaña principal: ahí inicia sesión como Control Escolar.');
  b.find('button:not(.burbuja-x)').remove();
  setTimeout(() => b.remove(), 3500);
 };
 avisarOtrasPestanas({tipo: 'ir-control', cuenta: cuenta});
 // Si ninguna otra pestaña contesta (ya se cerró), se atiende aquí mismo
 setTimeout(() => { if (!respondio) { _confirmarEnvio = null; abrirSolicitud(el); } }, 900);
}
function abrirSolicitud(btn) {
 const b = $(btn).closest('.burbuja');
 const v = b.attr('data-cuenta');
 // La burbuja NO se quita aquí: sigue a la vista (con su botón Silenciar) y el sonido se repite hasta que se dé acceso;
 // se va sola cuando la cuenta se desbloquea.
 abrirSolicitudCuenta(v);
}
function abrirSolicitudCuenta(v) {
 try { seleccionarPerfil('control'); } catch (e) {}   // abre el panel de Control Escolar aunque falle la gráfica
 cuentaSel = '';
 elegirCuenta(v);
 generarClave();   // ya queda una contraseña segura escrita: solo falta pulsar Guardar (o usar "Generar y guardar")
 setTimeout(() => { const el = document.getElementById('bloque-claves'); if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'start'}); }, 50);
}
/* Indicaciones en vivo: se marcan en verde las que ya cumple la contraseña escrita */
function revisarRequisitosClave() {
 const n = $('#clave-nueva').val() || '', c = $('#clave-confirmar').val() || '';
 const ok = {
  largo: n.length >= 8 && n.length <= 72,
  mayus: /\p{Lu}/u.test(n) && /\p{Ll}/u.test(n),
  numero: /\d/.test(n),
  espacios: n.length > 0 && !/\s/.test(n),
  especial: n.length > 0 && /^[A-Za-z0-9]+$/.test(n),
  escuela: n.length > 0 && !/prepa0?6|epo0?6/i.test(n),
  igual: n.length > 0 && n === c
 };
 $('#requisitos-clave li').each(function () {
  const cumple = ok[$(this).data('req')];
  $(this).toggleClass('cumple text-success fw-semibold', cumple);
 });
 return Object.values(ok).every(Boolean);
}
function verClavesNuevas() {
 const t = $('#ver-claves').is(':checked') ? 'text' : 'password';
 $('#clave-actual,#clave-nueva,#clave-confirmar').attr('type', t);
}
function limpiarCamposClave() {
 $('#clave-actual,#clave-nueva,#clave-confirmar').val('');
 $('#ver-claves').prop('checked', false); verClavesNuevas(); revisarRequisitosClave();
}
/* Genera una contraseña segura al azar con el generador seguro del navegador (sin letras ni números que se confundan) */
function generarClave() {
 const may = 'ABCDEFGHJKLMNPQRSTUVWXYZ', min = 'abcdefghijkmnpqrstuvwxyz', num = '23456789', todo = may + min + num;
 const al = n => { const b = new Uint32Array(1), lim = Math.floor(0x100000000 / n) * n; let x; do { crypto.getRandomValues(b); x = b[0]; } while (x >= lim); return x % n; };
 let c;
 do {
  const ch = [may[al(may.length)], min[al(min.length)], num[al(num.length)]];
  while (ch.length < 12) ch.push(todo[al(todo.length)]);
  for (let i = ch.length - 1; i > 0; i--) { const j = al(i + 1); [ch[i], ch[j]] = [ch[j], ch[i]]; }
  c = ch.join('');
 } while (/prepa0?6|epo0?6/i.test(c));
 $('#clave-nueva,#clave-confirmar').val(c);
 $('#ver-claves').prop('checked', true); verClavesNuevas(); revisarRequisitosClave();
}
/* Un solo clic: contraseña al azar + guardar. Guardar ya reemplaza la anterior y quita el bloqueo, no hace falta "Borrar" antes. */
function textoConfirmarClave(c) {
 return c.control ? '¿Cambiar la contraseña de Control Escolar? Se usará la nueva la próxima vez que inicies sesión.'
  : '¿Guardar una contraseña nueva para ' + c.nombre + '?' + (c.bloqueada ? '\nSe le dará acceso: se quita el bloqueo y podrá entrar con la contraseña nueva.' : '\nLa contraseña anterior dejará de servir.');
}
function generarYGuardar() {
 const c = datosCuenta();
 if (!c) { alert('Primero elige una cuenta.'); return; }
 if (!confirm(textoConfirmarClave(c).replace('una contraseña nueva', 'una contraseña nueva generada al azar'))) return;
 generarClave();
 guardarClave(true);
}
function guardarClave(yaConfirmado) {
 const c = datosCuenta();
 if (!c) { alert('Primero elige una cuenta.'); return; }
 const nueva = $('#clave-nueva').val(), conf = $('#clave-confirmar').val();
 if (!revisarRequisitosClave()) { alert('La contraseña nueva aún no cumple las indicaciones que aparecen debajo de las casillas.'); return; }
 if (yaConfirmado !== true && !confirm(textoConfirmarClave(c))) return;
 let url, cuerpo;
 if (c.tipo === 'ori') {
  url = '/api/sica/claves/orientador';
  cuerpo = {orientador_id: cuentaSel.slice(4), password: nueva, password_confirmation: conf};
 } else if (c.tipo === 'enc') {
  url = '/api/sica/claves/rol';
  cuerpo = {rol: 'control', turno: c.turno, password: nueva, password_confirmation: conf};
 } else {
  url = '/api/sica/claves/rol';
  cuerpo = {rol: c.rol, password: nueva, password_confirmation: conf, password_actual: $('#clave-actual').val()};
 }
 // Director, Subdirector y Orientadores: la contraseña nueva se muestra AL INSTANTE (ya se generó aquí y cumple las reglas) y la petición va detrás.
 // Si el servidor la rechaza (por ejemplo, ya la usa otra cuenta), se regresa todo a como estaba y sale el aviso.
 if (!c.control) {
  const copia = copiaClaves();
  cambiarLocalClaves(c, c.tipo === 'ori' ? {estado: 'propia', bloqueada: false, olvido_at: null} : {borrada: false, bloqueada: false, olvido_at: null});
  claveEntrega = {para: c.nombre, correo: c.correo, clave: nueva};
  $('#entrega-para').text(c.nombre); $('#entrega-correo').text(c.correo); $('#entrega-clave-texto').text(nueva);
  $('#entrega-clave').removeClass('d-none');
  $('#resumen-claves').text('Contraseña nueva de ' + c.nombre + ' (confirmando en el servidor…)');
  limpiarCamposClave();
  renderClaves();
  enviarClaves(url, 'POST', cuerpo, copia, 'No se pudo guardar la contraseña.').then(d => {
   if (d.ok) $('#resumen-claves').text('Contraseña nueva guardada para ' + c.nombre + '. Ya puede entrar con ella.');
   else { ocultarEntrega(); $('#resumen-claves').text(''); }   // el servidor la rechazó: no se debe entregar
  });
  return;
 }
 // Control Escolar (su propia contraseña): sí espera al servidor, que confirma la contraseña actual
 const btns = $('#panel-cuenta-clave button').prop('disabled', true);
 $('#resumen-claves').text('Guardando...');
 enviarClaves(url, 'POST', cuerpo, null, 'No se pudo guardar la contraseña.').then(d => {
  btns.prop('disabled', false);
  if (!d.ok) return;
  if (c.control) {
   $('#resumen-claves').text('Tu contraseña de Control Escolar se actualizó.');
  } else {
   cambiarLocalClaves(c, c.tipo === 'ori' ? {estado: 'propia', bloqueada: false, olvido_at: null} : {borrada: false, bloqueada: false, olvido_at: null});
   claveEntrega = {para: c.nombre, correo: c.correo, clave: nueva};
   $('#entrega-para').text(c.nombre); $('#entrega-correo').text(c.correo); $('#entrega-clave-texto').text(nueva);
   $('#entrega-clave').removeClass('d-none');
   $('#resumen-claves').text('Contraseña nueva guardada para ' + c.nombre + '. Ya puede entrar con ella.');
  }
  limpiarCamposClave();
  renderClaves();
 }).catch(() => { btns.prop('disabled', false); alert('No se pudo conectar con el servidor. Revisa tu conexión e inténtalo de nuevo.'); });
}
function ocultarEntrega() {
 claveEntrega = null;
 $('#entrega-clave-texto').text(''); $('#entrega-clave').addClass('d-none');
}
function copiarEntrega() {
 if (!claveEntrega) return;
 const t = claveEntrega.clave;
 const aviso = () => $('#resumen-claves').text('Contraseña copiada. Entrégala en persona.');
 if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t).then(aviso).catch(() => {}); return; }
 const ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select();
 try { document.execCommand('copy'); aviso(); } catch (e) {}
 document.body.removeChild(ta);
}
function imprimirEntrega() {
 if (!claveEntrega) return;
 const w = window.open('', '_blank', 'width=640,height=720');
 if (!w) { alert('El navegador bloqueó la ventana de impresión. Permite ventanas emergentes e inténtalo otra vez.'); return; }
 const fecha = new Date().toLocaleDateString('es-MX', {day: '2-digit', month: 'long', year: 'numeric'});
 w.document.write('<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Entrega de contraseña</title>' +
  '<style>body{font-family:Arial,sans-serif;padding:40px;color:#222}h2{color:#800020;margin:0 0 4px}.c{border:2px dashed #800020;border-radius:10px;padding:18px;margin:22px 0}' +
  '.k{font:700 26px monospace;letter-spacing:2px}small{color:#555}</style></head><body>' +
  '<h2>Escuela Preparatoria Oficial Núm. 6</h2><div>SICA-EPO6 · Entrega de contraseña</div>' +
  '<div class="c"><div>Para: <b>' + esc(claveEntrega.para) + '</b></div><div>Correo: <b>' + esc(claveEntrega.correo) + '</b></div>' +
  '<div style="margin-top:14px">Contraseña:</div><div class="k">' + esc(claveEntrega.clave) + '</div></div>' +
  '<small>Fecha: ' + esc(fecha) + '. Entregada por Control Escolar. Guarda esta hoja en un lugar seguro o destrúyela después de memorizar la contraseña. No la compartas con nadie.</small>' +
  '</body></html>');
 w.document.close(); w.focus(); w.print();
}
/* Control Escolar borra la contraseña guardada de la cuenta elegida y después genera una nueva */
function borrarClaveCuenta() {
 const c = datosCuenta();
 if (!c || c.control) return;
 if (!confirm('Se borrará la contraseña guardada de: ' + c.nombre + '.\nNo podrá entrar hasta que generes una nueva aquí mismo. No se borra ningún otro dato. ¿Continuar?')) return;
 const url = c.tipo === 'ori' ? '/api/sica/claves/orientador/' + encodeURIComponent(cuentaSel.slice(4)) + '/borrar' : '/api/sica/claves/rol/' + encodeURIComponent(c.rol);
 const copia = copiaClaves();
 cambiarLocalClaves(c, c.tipo === 'ori' ? {estado: 'borrada'} : {borrada: true});   // se ve al instante
 ocultarEntrega();
 $('#resumen-claves').text('Se borró la contraseña anterior de ' + c.nombre + '. Pulsa Generar, luego Guardar, y entrégasela.');
 renderClaves();
 enviarClaves(url, c.tipo === 'ori' ? 'POST' : 'DELETE', null, copia, 'No se pudo borrar la contraseña.');
}
/* Quita el bloqueo sin cambiar la contraseña (por ejemplo, si alguien lo marcó por error) */
function desbloquearCuenta() {
 const c = datosCuenta();
 if (!c || !c.bloqueada) return;
 if (!confirm('¿Dar acceso a ' + c.nombre + '?\nSe quita el bloqueo y podrá volver a iniciar sesión con su contraseña actual. No se cambia ni se borra ningún dato.')) return;
 const url = c.tipo === 'ori' ? '/api/sica/claves/orientador/' + encodeURIComponent(cuentaSel.slice(4)) + '/desbloquear' : '/api/sica/claves/rol/' + encodeURIComponent(c.rol) + '/desbloquear';
 const copia = copiaClaves();
 cambiarLocalClaves(c, {bloqueada: false, olvido_at: null});   // el bloqueo desaparece al instante (y su burbuja)
 $('#resumen-claves').text('Se quitó el bloqueo de ' + c.nombre + '.');
 renderClaves();
 enviarClaves(url, 'POST', null, copia, 'No se pudo desbloquear.');
}
function quitarClaveOrientador() {
 if (!cuentaSel.startsWith('ori:')) return;
 if (!confirm('Este orientador volverá a entrar con la contraseña general del rol Orientador. ¿Continuar?')) return;
 const c = datosCuenta(), copia = copiaClaves();
 cambiarLocalClaves(c, {estado: 'general', bloqueada: false, olvido_at: null});
 $('#resumen-claves').text('Se quitó la contraseña propia. Ahora usa la general del rol Orientador.');
 renderClaves();
 enviarClaves('/api/sica/claves/orientador/' + encodeURIComponent(cuentaSel.slice(4)), 'DELETE', null, copia, 'No se pudo quitar la contraseña propia.');
}
/* ---- Pantalla de inicio de sesión: ventana central de "¿Olvidaste tu contraseña?" ---- */
function abrirModalCuenta(modo, mensaje) {
 const rol = rolElegido();
 const nombre = rol === 'orientador' ? ($('#select-orientador-login option:selected').text() || 'Orientador') : ($('#rol-select option:selected').text() || nombresRoles[rol] || rol);
 const btn = (txt, cls, fn) => '<button type="button" class="btn ' + cls + ' px-4" onclick="' + fn + '">' + txt + '</button>';
 let titulo, texto, botones;
 if (modo === 'confirmar') {
  titulo = '¿Olvidaste tu contraseña?';
  texto = 'Avisa a Control Escolar. Tu cuenta (<b>' + esc(nombre) + '</b>) quedará bloqueada automáticamente y no podrás entrar hasta que Control Escolar borre tu contraseña anterior, genere una nueva y te dé acceso otra vez.';
  botones = btn('Avisar a Control Escolar', 'btn-vinotinto', 'confirmarOlvido()') +
   '<div class="w-100 text-center mt-2"><a href="#" class="small text-muted text-decoration-underline" onclick="cerrarModalCuenta(); return false;">Cancelar</a></div>';   // texto discreto debajo, como "Recargar sistema"
 } else if (modo === 'info') {
  titulo = 'Control Escolar';
  texto = mensaje;
  botones = btn('Entendido', 'btn-vinotinto', 'cerrarModalCuenta()');
 } else {
  titulo = 'Cuenta bloqueada';
  texto = mensaje || 'Avisa a Control Escolar. Mientras tanto no podrás entrar.';
  botones = btn('Entendido', 'btn-vinotinto', 'cerrarModalCuenta()');
 }
 $('#modal-cuenta-titulo').text(titulo);
 $('#modal-cuenta-texto').html(modo === 'confirmar' ? texto : esc(texto));
 $('#modal-cuenta-botones').html(botones);
 $('#modal-cuenta').removeClass('d-none');
}
function cerrarModalCuenta() { $('#modal-cuenta').addClass('d-none'); }
/* La ventana también se cierra tocando fuera de ella o con la tecla Esc (sin dejar al usuario atrapado) */
$(document).on('click', '#modal-cuenta', function (e) { if (e.target === this && !_olvidoEnCurso) cerrarModalCuenta(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('#modal-cuenta').hasClass('d-none') && !_olvidoEnCurso) cerrarModalCuenta(); });
function olvideContrasena() {
 const rol = rolElegido();
 if (rol === 'orientador' && !$('#select-orientador-login').val()) { alert('Primero selecciona tu nombre de la lista.'); return; }
 abrirModalCuenta('confirmar');
}
const MENSAJE_OLVIDO_LOCAL = '¿Olvidaste tu contraseña? Avisa a Control Escolar. Ellos borrarán tu contraseña anterior y generarán una nueva. Mientras tanto tu cuenta está bloqueada y no podrás entrar.';
let _olvidoEnCurso = false;   // evita que el aviso se mande (y el mensaje salga) dos veces
function confirmarOlvido(reintento) {
 if (_olvidoEnCurso && !reintento) return;
 _olvidoEnCurso = true;
 const rol = rolElegido();
 const o = rol === 'orientador' ? db.orientadores.find(x => x.id === $('#select-orientador-login').val()) : null;
 // El correo se toma del ROL elegido (no del campo de texto): en computadora el navegador puede dejar ese campo vacío,
 // con otro rol o autocompletado con un correo guardado, y entonces el servidor rechazaba la petición sin avisar.
 const email = correoDeRol(rol) || $('#input-correo').val();
 $('#input-correo').val(email);
 // Respuesta inmediata al tocar el botón: se ve "Enviando..." al instante y no se puede pulsar dos veces
 // Respuesta al instante: para Director, Subdirector y Orientador el resultado ya se conoce (la cuenta queda bloqueada), así que se muestra
 // el aviso de "Cuenta bloqueada" en el acto y la petición va detrás. Si el servidor responde otra cosa o falla, ese mensaje lo reemplaza.
 // (Control Escolar no se bloquea desde aquí: ahí sí se espera la respuesta del servidor.)
 const optimista = true;   // todos los roles: el aviso sale en el acto
 // Control Escolar no se bloquea desde aquí y el servidor siempre responde lo mismo: el mensaje sale YA, sin esperar la petición
 if (rol === 'control') { _olvidoEnCurso = false; abrirModalCuenta('info', 'La cuenta de Control Escolar no se bloquea desde aquí. Avisa a quien administra el sistema: debe ejecutar en el servidor php artisan sica:restablecer-claves para asignar una contraseña nueva. No se pierde ningún dato.'); return; }
 if (optimista && !reintento) abrirModalCuenta('bloqueada', MENSAJE_OLVIDO_LOCAL);
 const btn = optimista ? $() : $('#modal-cuenta-botones button').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Enviando...');
 fetchT('/auth/olvide', {
  method: 'POST',
  credentials: 'same-origin',
  headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''},
  body: JSON.stringify({email: email, orientador: o ? o.nombre : null})
 }, 10000).then(r => r.json().catch(() => ({})).then(d => ({status: r.status, ...d})))
 .then(d => {
  // Error 419: la página llevaba mucho tiempo abierta y su código de seguridad venció (pasa en computadoras) -> se pide uno nuevo y se reintenta UNA vez
  if (d.status === 419 && !reintento) return refrescarCsrf().then(() => confirmarOlvido(true));
  _olvidoEnCurso = false;
  btn.prop('disabled', false);   // (la ventana siguiente reemplaza los botones)
  $('#input-clave').val('');
  if (d.ok === false || !d.mensaje) {
   let msg = d.mensaje;
   if (!msg) {
    if (d.status === 429) msg = 'Demasiados intentos. Espera un minuto.';
    else if (d.status === 419) msg = 'La página estuvo abierta demasiado tiempo. Recárgala (F5) e inténtalo de nuevo.';
    else if (d.status === 422) msg = 'No se pudo identificar tu cuenta. Recarga la página (F5), elige tu rol y vuelve a intentarlo.';
    else if (d.status >= 500) {
     // Error interno del servidor. Con APP_DEBUG=true (modo local) llega la causa real en d.message; en el sitio publicado solo dice "Server Error".
     msg = 'Error del servidor (' + d.status + ')' + (d.message && d.message !== 'Server Error' ? ': ' + String(d.message).slice(0, 300) : '. Revisa el registro del servidor (storage/logs/laravel.log).');
    }
    else msg = 'No se pudo completar (error ' + d.status + '). Inténtalo de nuevo.';
   }
   abrirModalCuenta('info', msg); return;
  }
  if (d.bloqueada) { avisarOlvido(); consultarOlvidosInicio(); }   // las demás pestañas de este equipo sacan la burbuja al instante
  // Si el mensaje de "Cuenta bloqueada" ya salió al instante y el servidor lo confirma, NO se vuelve a abrir (salía dos veces)
  if (optimista && d.bloqueada) return;
  abrirModalCuenta(d.bloqueada ? 'bloqueada' : 'info', d.mensaje);
 })
 .catch(() => { _olvidoEnCurso = false; btn.prop('disabled', false); abrirModalCuenta('info', 'No se pudo avisar a Control Escolar: no hay conexión con el servidor. Tu cuenta NO se bloqueó. Revisa tu conexión e inténtalo de nuevo.'); });
}
/* ============ COLA DE ESCANEOS (funciona sin internet) ============
 Cada escaneo se guarda primero en este equipo y se envía al servidor en cuanto hay conexión.
 Un escaneo solo sale de la cola cuando el servidor confirma que lo guardó: si no hay internet
 se queda esperando (aunque se cierre la página o el navegador) y se reintenta solo. */
let LS_COLA = 'sica_epo6_cola_v1' + SUF_ROL;
let colaEscaneos = [];
try { colaEscaneos = JSON.parse(localStorage.getItem(LS_COLA) || '[]'); } catch (e) { colaEscaneos = []; }
if (!Array.isArray(colaEscaneos)) colaEscaneos = [];
/* Pasa lo que guarda esta pestaña (datos, pendientes, cola de escaneos) a los nombres del rol activo (o a los base si no hay rol) SIN recargar la página:
   así iniciar sesión es una sola carga, como antes de las sesiones por rol. */
function fijarClavesDeRol() {
 SUF_ROL = ROL_SESION ? '_' + ROL_SESION : '';
 LS = 'sica_epo6_v4' + SUF_ROL; PEND_TODO = 'sica_epo6_pend_todo' + SUF_ROL; LS_COLA = 'sica_epo6_cola_v1' + SUF_ROL;
 try { colaEscaneos = JSON.parse(localStorage.getItem(LS_COLA) || '[]'); } catch (e) { colaEscaneos = []; }
 if (!Array.isArray(colaEscaneos)) colaEscaneos = [];
}
let _vaciandoCola = false;
let _errCola = '';   // por qué no se están enviando los escaneos pendientes (se muestra en la barra de abajo)
function guardarCola() {
 try { localStorage.setItem(LS_COLA, JSON.stringify(colaEscaneos)); } catch (e) {}
 pintarIndicadorCola();
}
/* Barra de escaneos pendientes: NO aparece en un envío normal. Solo se muestra si el escaneo más antiguo lleva más de
   ESPERA_AVISO_COLA ms sin llegar al servidor, y dice el motivo. Desaparece sola cuando se envía. */
const ESPERA_AVISO_COLA = 20000;
function pintarIndicadorCola() {
 let el = document.getElementById('indicador-cola');
 const n = colaEscaneos.length, atorado = n > 0 && (Date.now() - (colaEscaneos[0].ts || 0)) > ESPERA_AVISO_COLA;
 if (!atorado) { if (el) el.style.display = 'none'; return; }
 if (!el) {
  if (!document.body) return;
  el = document.createElement('div'); el.id = 'indicador-cola';
  el.style.cssText = 'position:fixed;left:50%;bottom:12px;transform:translateX(-50%);z-index:2000;max-width:92vw;text-align:center;padding:6px 14px;border-radius:20px;font-size:.8rem;font-weight:600;color:#fff;box-shadow:0 2px 8px rgba(0,0,0,.3);display:none;pointer-events:none';
  document.body.appendChild(el);
 }
 const sinRed = navigator.onLine === false;
 el.style.background = sinRed ? '#b45309' : '#800020';
 el.textContent = (sinRed ? 'Sin conexión' : 'Enviando') + ' · ' + n + (n === 1 ? ' escaneo pendiente' : ' escaneos pendientes') + (_errCola && !sinRed ? ' · ' + _errCola : '');
 el.style.display = 'block';
}
setInterval(pintarIndicadorCola, 5000);   // revisa si algún escaneo ya lleva demasiado esperando
function encolarEscaneo(curp, modo, fecha, hora) {
 colaEscaneos.push({id: generarId(), curp: curp, modo: modo, fecha: fecha, hora: hora, ts: Date.now(), diferido: false});
 guardarCola();
 vaciarCola();
}
let _demoraCola = 1500;   // si un envío falla, se reintenta pronto (1.5 s, luego 3, 6 y hasta 10 s) en vez de esperar al chequeo de cada 15 s
function reintentarColaPronto() { setTimeout(vaciarCola, _demoraCola); _demoraCola = Math.min(_demoraCola * 2, 10000); }
const LOTE_COLA = 100;   // escaneos que se mandan juntos en una sola petición
function vaciarCola() {
 if (_vaciandoCola || !colaEscaneos.length) return;
 _vaciandoCola = true;
 const terminar = huboExito => {
  _vaciandoCola = false;
  guardarCola();
  if (huboExito) cargarDesdeServidor();   // trae lo que escanearon los demás dispositivos
 };
 const enviar = (reintentoCsrf, huboExito) => {
  const lote = colaEscaneos.slice(0, LOTE_COLA);
  if (!lote.length) return terminar(huboExito);
  // Si el escaneo ya esperó (sin internet o en cola), el servidor usa la hora en que se escaneó de verdad
  const items = lote.map(it => ({curp: it.curp, modo: it.modo, fecha: it.fecha, hora: it.hora, diferido: !!it.diferido || (Date.now() - (it.ts || 0) > 60000)}));
  fetchT('/api/sica/sync', {
   method: 'POST',
   headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '' },
   body: JSON.stringify({ accion: 'registrar_asistencias', datos: {items: items} })
  }, 30000).then(r => {
   if (r.status === 419 && !reintentoCsrf) return refrescarCsrf().then(() => enviar(true, huboExito));
   if (r.status === 401) { terminar(huboExito); sesionExpirada(); return; }   // la cola se conserva hasta volver a iniciar sesión
   if (r.ok) {
    return r.json().catch(() => ({})).then(d => {
     const res = (d && d.resultados) || [];
     if (res.length !== lote.length) { lote.forEach(it => { it.diferido = true; }); _errCola = 'respuesta incompleta del servidor, reintentando'; terminar(huboExito); return reintentarColaPronto(); }
     // Cada escaneo sale de la cola cuando el servidor lo atendió; los que el servidor rechazó de forma definitiva (errores 403/404/409/422) se descartan para no detener la cola
     const ids = new Set(lote.map(it => it.id));
     colaEscaneos = colaEscaneos.filter(it => !ids.has(it.id));
     _errCola = ''; _demoraCola = 1500;
     guardarCola(); acelerarSync(); avisarEstado();
     res.forEach((x, i) => { if (x.status >= 400) avisoPermiso('Un escaneo pendiente (' + lote[i].curp + ') fue rechazado por el servidor: ' + (x.mensaje || 'error ' + x.status)); });
     return enviar(false, true);
    });
   }
   if (r.status >= 500 || r.status === 429) { lote.forEach(it => { it.diferido = true; }); _errCola = 'el servidor respondió con error ' + r.status + ', reintentando'; terminar(huboExito); return reintentarColaPronto(); }
   // Error 403 / 404 / 422 en toda la petición: se descarta el lote para no detener la cola
   const ids = new Set(lote.map(it => it.id));
   colaEscaneos = colaEscaneos.filter(it => !ids.has(it.id)); guardarCola();
   return r.json().catch(() => ({})).then(d => {
    avisoPermiso('Escaneos pendientes rechazados por el servidor: ' + ((d && d.mensaje) || 'error ' + r.status));
    return enviar(false, huboExito);
   });
  }).catch(() => { lote.forEach(it => { it.diferido = true; }); _errCola = 'sin respuesta del servidor, reintentando'; terminar(huboExito); reintentarColaPronto(); });   // sin conexión: se quedan en la cola
 };
 enviar(false, false);
}
window.addEventListener('online', () => { pintarIndicadorCola(); if (rolActivo) vaciarCola(); });
window.addEventListener('offline', pintarIndicadorCola);
const etiquetaGrupo = x => (x && x.grado ? x.grado + '° grado, grupo ' + x.grupo + ' (' + x.turno + ')' : 'grupo sin asignar');
/* Aviso en ROJO cuando el escaneo ya pasó la tolerancia del grupo: "Retardo de entrada" o "Retardo de salida", con los minutos y (si se sabe) la hora límite.
   Devuelve '' si llegó a tiempo o dentro de la tolerancia. */
function avisoRetardo(modo, minutos, limiteMin) {
 if (!(minutos > 0)) return '';
 const hh = limiteMin == null ? '' : ' (límite ' + h12(p2(Math.floor(limiteMin / 60)) + ':' + p2(limiteMin % 60)) + ', ya con la tolerancia)';
 return 'Retardo de ' + (modo === 'Salida' ? 'salida' : 'entrada') + ': ' + durMin(minutos) + ' tarde' + hh;
}
/* Mensaje al escanear: nombre, grado en letras, grupo en número romano, turno, CURP y hora (y el retardo de entrada o de salida, si lo hubo) */
const parRetardo = (modo, minutos) => minutos > 0 ? ' (Retardo de ' + (modo === 'Salida' ? 'salida' : 'entrada') + ': ' + durMin(minutos) + ')' : '';
/* El aviso de tolerancia/retardo sale SOLO al final, cuando el alumno ya tiene entrada y salida: al registrar la entrada no se avisa nada.
   Con la salida se avisa el retardo de entrada y el de salida (los que haya) en un solo mensaje. */
function textoRetardoFinal(minEnt, minSal) {
 const p = [];
 if (minEnt > 0) p.push('Retardo de entrada: ' + durMin(minEnt));
 if (minSal > 0) p.push('Retardo de salida: ' + durMin(minSal));
 return p.join(' · ');
}
const parRetardoFinal = (minEnt, minSal) => { const t = textoRetardoFinal(minEnt, minSal); return t ? ' (' + t + ')' : ''; };
function detalleRegistro(tipo, a, hora, extra) {
 if (a && a.personal) return tipo + ' registrada: ' + a.nombre + ' · Personal no docente · ' + (a.turno || '') + ' · CURP: ' + (a.curp || '') + ' · ' + h12(hora) + (extra ? ' · ' + extra : '');
 // A qué grupo y orientador(a) se mandó el registro (el alumno siempre va a SU grupo, aunque lo escanee otro orientador)
 let ori = '';
 try { const h = db.horarios[claveGrupo(a.grado, a.grupo, a.turno)], o = h && h.orientadorId ? db.orientadores.find(x => x.id === h.orientadorId) : null; ori = o ? o.nombre : ''; } catch (e) {}
 return tipo + ' registrada: ' + a.nombre + ' · ' + (nomGrado[a.grado] || a.grado) + ' grado · Grupo ' + (ROMANOS[a.grupo] || a.grupo) +
  ' · ' + a.turno + (ori ? ' · Orientador(a): ' + ori : '') + ' · CURP: ' + (a.curp || '') + ' · ' + h12(hora) + (extra ? ' · ' + extra : '');
}
/* ============ ESCÁNER QR (cámara) ============ */
function iniciarScanner(el, modoFn) {
 if (scanners[el]) return;
 if (typeof Html5Qrcode === 'undefined') {
  window.SICA_LIBS_LISTAS.then(() => { if (typeof Html5Qrcode === 'undefined') alert('No se cargó la librería del escáner. Revisa tu conexión a internet.'); else iniciarScanner(el, modoFn); });
  return;
 }
 const s = new Html5Qrcode(el, {formatsToSupport: [0], experimentalFeatures: {useBarCodeDetectorIfSupported: true}, verbose: false}); scanners[el] = s;   // 0 = solo códigos QR
 $('#' + el).siblings('.cam-ph').hide();
 // Teléfono: cámara trasera ('environment'). Computadora: la que haya ('user').
 // Sin recuadro: se analiza TODA la imagen, así el QR se lee de cerca o de lejos y en cualquier parte de la pantalla
 const cfg = {fps:30, disableFlip:true};
 const alLeer = txt => procesarQR(claveDeLectura(txt), modoFn(), el);
 const fallo = e => {
 delete scanners[el]; $('#' + el).siblings('.cam-ph').show();
 if (el === 'cam-fija') { camFijaError = Date.now(); $('#res-cam-fija').removeClass('text-success').addClass('text-danger').text('No se pudo abrir la cámara. Permite el acceso a la cámara en el navegador (requiere https o localhost).'); return; }
 alert('No se pudo abrir la cámara (requiere permiso y https o localhost): ' + e);
 };
 // Enfoque automático continuo (si la cámara lo permite) y resolución según cómo se lee el QR:
 //  - Con el lector del propio navegador (BarcodeDetector: Chrome en Android, Mac...) se usa 1080p: lo lee el sistema operativo, es rápido y alcanza de más lejos.
 //  - Con el lector propio del sistema (iPhone, Windows, la mayoría de computadoras) 1080p tarda más del doble por cuadro que 720p (medido: ~75 ms contra ~33 ms),
 //    así que se pide 720p: lee el QR en menos tiempo cuando se acerca la credencial a la cámara.
 const nativo = typeof window.BarcodeDetector !== 'undefined';
 const resolucion = nativo ? {width:{ideal:1920}, height:{ideal:1080}} : {width:{ideal:1280}, height:{ideal:720}};
 const mejorarImagen = () => { try { s.applyVideoConstraints(Object.assign({advanced:[{focusMode:'continuous'}]}, resolucion)).catch(() => {}); } catch (e) {} setTimeout(precalentarIndiceQr, 0); };
 const probar = (intentos, i) => s.start(intentos[i], cfg, alLeer).then(() => { mejorarImagen(); iniciarLectorMultiple(el, s, alLeer); mensajePrevioEscaneo(el, 'Cámara lista: acerca el código QR de la credencial.'); }).catch(e => (i + 1 < intentos.length) ? probar(intentos, i + 1) : fallo(e));
 if (!ES_MOVIL) { probar([{facingMode:'user'}], 0); return; } // Computadora: cámara frontal
 // Teléfono/tablet: SIEMPRE trasera. Se busca en la lista real de cámaras la que se llame back/rear/trasera...
 const reTrasera = /back|rear|trasera|posterior|traseira|environment|arri[eè]re/i, reExtra = /ultra|wide|tele|macro|depth|front|frontal|delantera/i;
 Html5Qrcode.getCameras().then(devs => {
 const traseras = devs.filter(d => reTrasera.test(d.label || ''));
 const elegida = traseras.find(d => !reExtra.test(d.label)) || traseras[0] || (devs.length > 1 ? devs[devs.length - 1] : null);
 return elegida ? [elegida.id] : [];
 }).catch(() => []).then(ids => {
 const intentos = ids.concat([{facingMode:{exact:'environment'}}, {facingMode:'environment'}]); // nunca se cae a la frontal
 return probar(intentos, 0);
 });
}
/* VARIAS CREDENCIALES A LA VEZ: el lector de la cámara (html5-qrcode) entrega UN solo código por imagen, siempre el mismo si hay dos a la vista;
   el segundo nunca llegaba hasta quitar el primero. Con el lector del propio navegador (BarcodeDetector: Chrome en Android, Mac, Edge...) se revisa
   además cada imagen buscando TODOS los QR que se vean y cada uno se registra por separado (misma ruta y misma protección contra lecturas repetidas).
   Donde el navegador no trae ese lector (iPhone, Firefox) sigue como antes: una credencial por imagen, que a 30 imágenes por segundo permite pasarlas una tras otra. */
function iniciarLectorMultiple(el, s, alLeer) {
 if (typeof window.BarcodeDetector === 'undefined') return;
 let det; try { det = new window.BarcodeDetector({formats: ['qr_code']}); } catch (e) { return; }
 let ocupado = false;
 const lazo = () => {
  if (scanners[el] !== s) return;   // la cámara se apagó (o se abrió otra): este lazo termina solo
  const video = document.querySelector('#' + el + ' video');
  if (!video || video.readyState < 2 || ocupado || document.hidden) { setTimeout(lazo, 150); return; }
  ocupado = true;
  det.detect(video).then(codigos => { (codigos || []).forEach(c => { if (c && c.rawValue) alLeer(c.rawValue); }); })
   .catch(() => {})
   .then(() => { ocupado = false; setTimeout(lazo, 90); });
 };
 setTimeout(lazo, 400);
}
/* CAMBIO: el orientador elige si la cámara registra Entrada o Salida. Funciona con cualquier alumno,
 sin importar si es de su grupo (el registro busca por CURP en toda la base). */
let modoOrient = 'Auto';
/* Texto y color del modo: Automático (verde) o forzado a mano (rojo), con la indicación de cómo volver */
function pintarModo(m, idTxt) {
 const el = $('#' + idTxt);
 if (m === 'Auto') el.css('color', '#0b6b3a').text('Modo AUTOMÁTICO: el sistema detecta el grupo del alumno y registra solo si es entrada o salida según su horario.');
 else el.css('color', '#b00020').text('Modo MANUAL: todo escaneo se registra como ' + m.toUpperCase() + '. Vuelve a pulsar «' + m + '» para regresar al modo automático.');
}
function setModoOrient(m) {
 modoOrient = (modoOrient === m) ? 'Auto' : m;   // pulsar otra vez el mismo botón = volver a Automático
 $('#btn-orient-entrada').toggleClass('btn-success', modoOrient === 'Entrada').toggleClass('btn-outline-dark bg-white', modoOrient !== 'Entrada');
 $('#btn-orient-salida').toggleClass('btn-vinotinto', modoOrient === 'Salida').toggleClass('btn-outline-dark bg-white', modoOrient !== 'Salida');
 $('#btn-orient-entrada').attr('aria-pressed', modoOrient === 'Entrada'); $('#btn-orient-salida').attr('aria-pressed', modoOrient === 'Salida');
 pintarModo(modoOrient, 'txt-modo-orient');
}
function activarCamaraOrientador() { if (!permisoPermite()) return; iniciarScanner('cam-orient', () => modoOrient); }
function detener(el) {
 const s = scanners[el]; if (!s) return; delete scanners[el];
 s.stop().then(() => s.clear()).catch(() => {}); $('#' + el).siblings('.cam-ph').show();
}
/* El QR de la credencial es un texto de la escuela que termina en "SICA<código>". Se reconoce aunque el lector cambie algún signo
   porque solo se usan letras y números del final. Los QR viejos con la CURP sola se siguen aceptando. */
const reQr = /SICA([0-9A-F]{16,20})$/;   // 16 = código actual; hasta 20 = versión anterior del QR
function claveDeLectura(txt) {
 const s = String(txt).toUpperCase().replace(/[^A-Z0-9]/g, ''), m = s.match(reQr);
 return m ? 'SICA' + m[1].slice(0, 16) : String(txt).trim().toUpperCase();
}
const esClaveQr = c => /^SICA[0-9A-F]{16}$/.test(c);
/* Mensaje previo al escaneo (neutro, ni verde ni rojo): la cámara está lista o se está buscando al alumno */
function mensajePrevioEscaneo(el, txt) {
 $('#res-' + el).removeClass('text-success text-danger').text(txt);
}
/* Cada lectura es una tarjeta propia en la lista de resultados (la más reciente arriba): se pueden pasar varias credenciales seguidas
   sin esperar y ninguna se pisa. Devuelve una promesa con el resultado (o null si era la misma credencial leída otra vez). */
const MAX_RESULTADOS = 30;   // al pasar muchas credenciales seguidas (o varias juntas) ninguna se pierde de la lista; la más reciente va arriba
function nuevaTarjetaResultado(el, txt) {
 const caja = $('#res-' + el).removeClass('text-success text-danger');   // el color va en cada tarjeta
 caja.contents().filter(function () { return this.nodeType === 3; }).remove();   // quita el mensaje de "Cámara lista"
 const it = $('<div class="res-item res-pend">').text(txt);
 caja.prepend(it);
 caja.children('.res-item').slice(MAX_RESULTADOS).remove();
 return it;
}
function pintarTarjetaResultado(it, r) {
 // Verde = registrado. Rojo = error o, ya con entrada y salida, retardo (los minutos van dentro del mismo mensaje).
 it.removeClass('res-pend res-ok res-ret res-err res-ya').addClass(!r.ok ? 'res-err' : (r.yaRegistrado ? 'res-ya' : (r.retardo ? 'res-ret' : 'res-ok'))).text(r.msg);
 if (r.ok && r.modo) decirVoz(r.yaRegistrado ? 'Ya estás registrado' : fraseDeVoz(r.modo));   // "Bienvenido" (entrada) / "Hasta luego" (salida) / "Ya estás registrado" (pasó la credencial otra vez)
 if (navigator.vibrate) navigator.vibrate(r.ok ? (r.retardo ? [120,70,120] : 150) : [100,60,100]);
}
const ultimosQR = new Map();   // credencial -> hora de la última lectura (cada credencial se vigila por separado: A, B, A no se confunden)
function procesarQR(curp, modo, el, fisico) {
 const t = Date.now(), previo = ultimosQR.get(curp);
 if (previo && t - previo < (fisico ? 1200 : 4000)) return Promise.resolve(null);   // lector físico: solo se ignora un rebote de 1.2 s; la cámara ve la misma tarjeta muchos cuadros seguidos   // misma credencial leída otra vez (la cámara la ve muchos cuadros seguidos)
 ultimosQR.set(curp, t);
 if (ultimosQR.size > 200) ultimosQR.forEach((v, k) => { if (t - v > 4000) ultimosQR.delete(k); });
 let r;
 try { r = registrarPorCurp(curp, modo); } catch (e) { r = {ok:false, msg:'No se pudo registrar: ' + e.message}; }
 if (r && typeof r.then === 'function') {   // alumno que este equipo aún no tiene: lo busca el servidor (varios a la vez, cada uno en su tarjeta)
  const it = nuevaTarjetaResultado(el, 'Buscando alumno…');
  return r.then(x => { pintarTarjetaResultado(it, x); return x; });
 }
 const it = nuevaTarjetaResultado(el, '');   // el alumno ya está en este equipo: resultado al instante, sin espera artificial
 pintarTarjetaResultado(it, r);
 return Promise.resolve(r);
}
let _guardarPend = null;
/* Varios escaneos seguidos se juntan: como máximo cada 80 ms se guarda una copia local y se repinta la tabla.
   NO se manda toda la base al servidor en cada escaneo (eso era lo lento): cada escaneo ya viaja por la cola de envío, en lotes. */
function guardarYPintarLuego() {
 if (_guardarPend) return;
 _guardarPend = setTimeout(() => { _guardarPend = null; try { localStorage.setItem(LS, JSON.stringify(db)); } catch (e) {} renderTabla(); }, 80);
}
/* ---- Modo AUTOMÁTICO: Entrada o Salida según el horario del grupo del alumno (misma lógica que App\Support\MovimientoAutomatico en el servidor) ----
   1. Ya tiene entrada y salida hoy -> no se registra nada más.
   2. Ya tiene entrada y no salida  -> Salida (también salidas anticipadas con permiso).
   3. Sin entrada y la hora ya está en el bloque de salida del grupo (30 min antes de su hora de salida) -> Salida.
   4. Sin entrada en cualquier otro momento (antes del turno, a tiempo o con retardo) -> Entrada. */
const MOV_AUTO = {salidaAntes: 30, defecto: {Matutino: [430, 840], Vespertino: [790, 1200]}};
function horarioAuto(a) {
 const h = db.horarios[claveGrupo(a.grado, a.grupo, a.turno)] || {}, ok = v => /^\d{1,2}:\d{2}/.test(v || '');
 const e = ok(h.entrada) ? toMin(h.entrada) : null, s = ok(h.salida) ? toMin(h.salida) : null;
 if (e === null || s === null || s <= e) return MOV_AUTO.defecto[a.turno] || MOV_AUTO.defecto.Matutino;
 return [e, s];
}
/* Alguien que vuelve a pasar su credencial ya registrada NO es un error: se le da el mismo saludo ("Bienvenido" / "Hasta mañana")
   y se le dice que ya quedó registrado, para que no la pase otra vez. No se guarda nada nuevo. tipo: 'Entrada', 'Salida' o 'Completo' (ya tiene las dos). */
function resultadoYaRegistrado(nombre, tipo, hora, horaSalida) {
 const modo = tipo === 'Entrada' ? 'Entrada' : 'Salida', saludo = fraseDeVoz(modo);
 const cola = tipo === 'Completo' ? 'tu entrada (' + h12(hora) + ') y tu salida (' + h12(horaSalida) + ') de hoy ya están registradas. No necesitas registrar nada más.'
  : 'ya registraste tu ' + tipo.toLowerCase() + ' hoy (' + h12(hora) + '). No necesitas volver a registrarla.';
 return {ok:true, yaRegistrado:true, modo: modo, msg: saludo + ' ' + nombre + ' · ' + cola};
}
function resolverMovimiento(a, r) {
 const [e, s] = horarioAuto(a), ahora = toMin(horaAhora());
 if (r.entrada && r.salida) return {ya: resultadoYaRegistrado(a.nombre, 'Completo', r.entrada, r.salida)};
 if (r.entrada) {
  if (ahora < Math.max(s - MOV_AUTO.salidaAntes, Math.floor((e + s) / 2))) return {ya: resultadoYaRegistrado(a.nombre, 'Entrada', r.entrada)};
  return {modo: 'Salida'};
 }
 // Sin entrada: es ENTRADA hasta que llegue la hora de salida del grupo (aunque ya pasaron la hora de entrada y su tolerancia: solo lleva retardo); desde la hora de salida es SALIDA
 return {modo: ahora >= s ? 'Salida' : 'Entrada'};
}
function aplicarRegistro(a, modo, sinEntradaOk) {
 if (!a) return {ok:false, msg:'Alumno no encontrado'};
 const f = hoy(), r = a.reg[f] = a.reg[f] || {};
 let auto = false;
 if (modo === 'Auto') {
  const d = resolverMovimiento(a, r);
  if (d.ya) return d.ya;
  modo = d.modo; auto = true;
 }
 if (modo === 'Entrada') {
 if (r.entrada) return resultadoYaRegistrado(a.nombre, 'Entrada', r.entrada);
 r.entrada = horaAhora();
 } else {
 if (!r.entrada && !auto && !sinEntradaOk) return {ok:false, msg:a.nombre + ': no tiene entrada registrada hoy'};   // en automático sí se permite (salió sin haber escaneado la entrada)
 if (r.salida) return resultadoYaRegistrado(a.nombre, 'Salida', r.salida);
 r.salida = horaAhora();
 }
 // Cada escaneo entra a la cola: se envía al servidor ya (o en cuanto vuelva el internet) y aparece en todos los equipos
 if (a.curp) encolarEscaneo(a.curp, modo, f, horaAhora());
 guardarYPintarLuego();   // lo pesado (guardar y repintar la tabla) va después de mostrar el resultado en pantalla
 // El alumno se registra en SU grupo (el de la lista), sea o no del orientador que escanea
 // Retardo = pasó la hora límite del grupo MÁS su tolerancia: de entrada al entrar, de salida al salir (aunque no tenga entrada registrada)
 // El retardo se avisa solo cuando ya hay entrada y salida (al escanear la salida); en la entrada no se muestra.
 let minEnt = 0, minSal = 0;
 if (modo === 'Salida') {
  const lim = limiteDe(a);
  minSal = Math.max(0, toMin(r.salida) - lim.fin);
  if (r.entrada) minEnt = Math.max(0, toMin(r.entrada) - lim.retardo);
 }
 return {ok:true, modo: modo, retardo: textoRetardoFinal(minEnt, minSal), msg:detalleRegistro(modo, a, horaAhora(), '') + parRetardoFinal(minEnt, minSal) +
  (navigator.onLine === false ? ' · guardada sin internet, se enviará al reconectar' : '')};
}
/*
 * Índice código-del-QR -> alumno. Antes, cada lectura calculaba el código de los alumnos uno por uno hasta dar con el correcto;
 * ahora se arma una sola vez (al encender la cámara) y cada lectura es una búsqueda directa.
 */
let _idxQr = {lista: null, n: -1, clave: null, mapa: new Map()};
function construirIndiceQr() {
 const m = new Map();
 (db.alumnos || []).forEach(a => { if (a.curp) { const c = qrCodigo(a.curp); if (c) m.set(c.toUpperCase(), a); } });
 _idxQr = {lista: db.alumnos, n: (db.alumnos || []).length, clave: db.qrClave, mapa: m};
 return m;
}
function precalentarIndiceQr() { try { if (db && db.qrClave && !(_idxQr.lista === db.alumnos && _idxQr.n === (db.alumnos || []).length && _idxQr.clave === db.qrClave)) construirIndiceQr(); } catch (e) {} }
function alumnoPorCodigoQr(cod) {
 const vigente = _idxQr.lista === db.alumnos && _idxQr.n === db.alumnos.length && _idxQr.clave === db.qrClave;
 let a = (vigente ? _idxQr.mapa : construirIndiceQr()).get(cod);
 if (a && a.curp && qrCodigo(a.curp).toUpperCase() === cod) return a;   // sigue siendo el mismo alumno
 return construirIndiceQr().get(cod) || null;                            // no estaba (o cambió algo): se rehace una vez, como antes
}
function registrarPorCurp(curp, modo) {
 const a = esClaveQr(curp)
  ? alumnoPorCodigoQr(curp.slice(4))
  : db.alumnos.find(x => x.curp && x.curp === curp);
 if (!a) return registrarDesconocido(curp, modo);
 return aplicarRegistro(a, modo);
}
/* El QR no está en la lista de este equipo (p. ej. Control Escolar lo dio de alta hace un momento):
   se le pregunta al servidor, que busca al alumno por CURP en TODOS los grupos y lo registra en el suyo. */
function registrarDesconocido(curp, modo) {
 if (navigator.onLine === false) return {ok:false, msg:'QR no reconocido: ' + curp + ' (sin internet: no está en la lista de este equipo)'};
 return fetch('/api/sica/sync', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '' },
  body: JSON.stringify({ accion: 'registrar_asistencia', datos: esClaveQr(curp) ? {qr: curp.slice(4), modo: modo} : {curp: curp, modo: modo} })
 }).then(r => r.json().catch(() => ({})).then(d => {
  if (r.ok && d && d.ok) {
   cargarDesdeServidor();   // este equipo descarga al alumno nuevo
   const al = d.alumno || {};
   // El servidor avisa si ya pasó la tolerancia del grupo (de entrada o de salida)
   // El servidor solo manda retardo cuando es la salida (ya con entrada y salida): retardo_entrada + retardo
   const mEnt = d.retardo_entrada ? Number(d.retardo_entrada.minutos) || 0 : 0, mSal = d.retardo ? Number(d.retardo.minutos) || 0 : 0;
   const esP = !!al.personal, tarde = esP && d.estatus === 'Retardo';   // personal no docente: el servidor avisa el retardo de entrada al escanear
   return {ok:true, modo: d.modo || modo, retardo: esP ? (tarde ? 'Retardo' : null) : textoRetardoFinal(mEnt, mSal), msg:detalleRegistro(d.modo || modo, al, d.hora || horaAhora(), tarde ? 'Retardo de entrada' : '') + (esP ? '' : parRetardoFinal(mEnt, mSal))};
  }
  if (r.status === 404) return {ok:false, msg:'QR no reconocido: ' + curp};
  if (r.status === 409) {   // el servidor avisa que ya estaba registrado: se muestra igual que en este equipo (saludo + "ya registrado")
   const t = String((d && d.mensaje) || ''), hh = x => /^\d{1,2}:\d{2}$/.test(x) ? h12(x) : x;
   let m = t.match(/^(.*): la (entrada|salida) ya estaba registrada \((.+)\)$/), c = t.match(/^(.*): ya tiene entrada \((.+)\) y salida \((.+)\) de hoy$/);
   if (m) return resultadoYaRegistrado(m[1], m[2] === 'entrada' ? 'Entrada' : 'Salida', m[3]);
   if (c) return resultadoYaRegistrado(c[1], 'Completo', c[2], c[3]);
   return {ok:false, msg: t || 'Ya estaba registrado.'};
  }
  if (r.status === 401) { sesionExpirada(); return {ok:false, msg:'Tu sesión expiró. Inicia sesión de nuevo.'}; }
  if (r.status === 403) return {ok:false, msg:(d && d.mensaje) || 'No tienes permiso para registrar.'};
  if (r.status === 419) { refrescarCsrf(); return {ok:false, msg:'Escanea de nuevo (se renovó la sesión).'}; }
  return {ok:false, msg:'No se pudo registrar (error ' + r.status + '). Escanea de nuevo.'};
 })).catch(() => ({ok:false, msg:'QR no reconocido: ' + curp + ' (sin conexión con el servidor)'}));
}
function registrarPorId(id, modo, sinEntradaOk) { const a = db.alumnos.find(x => x.id === id); return aplicarRegistro(a, modo, sinEntradaOk); }
/* ============ LECTOR FIJO ============ */
// Modo Automático (por defecto): Entrada o Salida según el horario del grupo. Entrada/Salida fuerzan el modo a mano; pulsar el mismo botón otra vez regresa a Automático.
function setModoEscaneo(m) {
 modoEscaneo = (modoEscaneo === m) ? 'Auto' : m;   // pulsar otra vez el mismo botón = volver a Automático
 $('#btn-modo-entrada').toggleClass('btn-success', modoEscaneo === 'Entrada').toggleClass('btn-outline-dark bg-white', modoEscaneo !== 'Entrada');
 $('#btn-modo-salida').toggleClass('btn-vinotinto', modoEscaneo === 'Salida').toggleClass('btn-outline-dark bg-white', modoEscaneo !== 'Salida');
 $('#btn-modo-entrada').attr('aria-pressed', modoEscaneo === 'Entrada'); $('#btn-modo-salida').attr('aria-pressed', modoEscaneo === 'Salida');
 $('#lbl-modo').text(modoEscaneo === 'Auto' ? 'Automático' : modoEscaneo);
 pintarModo(modoEscaneo, 'txt-modo-lector');
}
let camFijaManual = true, camFijaError = 0;   // la cámara solo se enciende cuando alguien pulsa el botón
function toggleCamaraFija() {
 if (scanners['cam-fija']) { camFijaManual = true; detener('cam-fija'); $('#res-cam-fija').removeClass('text-success text-danger').text(''); }
 else {
  if ($('#vista-sistema').hasClass('d-none') || $('#panel-lector').hasClass('d-none') || !rolActivo) return;
  camFijaManual = false; camFijaError = 0;
  iniciarScanner('cam-fija', () => modoEscaneo);
 }
}
function activarCamaraFija() { if (!scanners['cam-fija']) toggleCamaraFija(); }
function apagarCamaraFija() { if (scanners['cam-fija']) toggleCamaraFija(); }
/*
 * ---- Lector físico (pistola USB, receptor 2.4G o Bluetooth) ----
 * Estos lectores funcionan como un teclado: "teclean" el texto del QR (la CURP) y terminan con Enter.
 * Funciona en el Lector Fijo (Control Escolar) y en la Cámara de Escaneo del panel de Orientadores (orientador, director y
 * subdirector, con el mismo permiso que pide la cámara). Se ignora lo que se escribe a mano en cualquier campo, salvo el
 * buscador de alumnos: ahí, una ráfaga rápida de teclas seguida de Enter se toma como lectura y se borra del buscador.
 * Si el lector está configurado "sin terminador", la lectura se da por terminada tras una breve pausa.
 */
(function () {
 let buf = '', ultimaTecla = 0, pausa = null, campo = null, ignorarEnterHasta = 0;
 const lecturaCompleta = b => { const c = String(b).toUpperCase().replace(/[^A-Z0-9]/g, ''); return /SICA[0-9A-F]{16}$/.test(c) || /^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/.test(c); };
 // A dónde va la lectura según el panel que se está viendo (null = ninguno)
 function destino() {
  if (!rolActivo || $('#vista-sistema').hasClass('d-none')) return null;
  if (!$('#panel-lector').hasClass('d-none')) return {modo: modoEscaneo, el: 'cam-fija', permitido: true};
  if (!$('#panel-orientador').hasClass('d-none') && $('#bloque-camara-orientador').is(':visible'))
   return {modo: modoOrient, el: 'cam-orient', permitido: rolActivo === 'control' || (db.permisos[rolActivo] || 'ver') === 'editar'};
  return null;
 }
 // Un campo oculto (de otro panel) que quedó con el foco no cuenta: no se está escribiendo en él
 // Solo cuentan los campos donde de verdad se escribe texto: un menú (Grado/Grupo), casilla o botón con el foco NO debe bloquear al lector
 const enCampo = el => !!el && ((el.tagName === 'TEXTAREA') || (el.tagName === 'INPUT' && !/^(checkbox|radio|button|submit|reset|file|range|color|image)$/i.test(el.type)) || el.isContentEditable) && el.offsetParent !== null;
 function tono(ok) { tonoEscaneo(ok); }   // el sonido vive arriba (tonoEscaneo), junto al del aviso
 function terminar() {
  clearTimeout(pausa); pausa = null;
  const crudo = buf, cb = campo; buf = ''; campo = null;
  if (cb) {   // la ráfaga se escribió en el buscador: se quita de ahí y se actualiza la lista
   cb.value = cb.value.slice(0, Math.max(0, cb.value.length - crudo.length));
   $(cb).trigger('input');
  }
  const curp = claveDeLectura(crudo).replace(/[^A-Z0-9]/g, '');
  const d = destino();
  if (!d || curp.length < 10) return;                 // ruido o tecleo normal: se ignora
  const el = $('#res-' + d.el);
  if (!d.permitido) {
   el.removeClass('text-success').addClass('text-danger').text('No tienes permiso para registrar. Se requiere autorización de Control Escolar.');
   tono(false); return;
  }
  // Cada lectura suena según SU propio resultado (pueden llegar varias seguidas)
  procesarQR(curp, d.modo, d.el, true).then(r => { if (r) tono(!!r.ok); });
 }
 document.addEventListener('keydown', e => {
  if (!destino() || e.ctrlKey || e.altKey || e.metaKey) return;
  const buscador = e.target && e.target.id === 'buscador-alumno';
  if (enCampo(e.target) && !buscador) return;
  const ahora = Date.now();
  if (e.key === 'Enter') {
   if (ahora < ignorarEnterHasta) { e.preventDefault(); return; }   // el Enter del lector llegó justo después de una lectura que ya se procesó
   if (buf.length >= 10) { e.preventDefault(); terminar(); }   // evita que el Enter "pulse" el botón que tenga el foco
   else { buf = ''; campo = null; }
   return;
  }
  if (e.key.length !== 1) return;                       // Shift, CapsLock, etc.
  // En el buscador solo cuenta una ráfaga muy rápida (lector); fuera de él se tolera un lector inalámbrico más lento
  if (ahora - ultimaTecla > (buscador ? 60 : 400)) buf = '';
  ultimaTecla = ahora;
  buf += e.key;
  campo = buscador ? e.target : null;
  if (!buscador) e.preventDefault();                    // en el buscador se deja escribir para no estorbar a quien teclea
  clearTimeout(pausa);
  // Credencial completa (código SICA o CURP): se registra en ese instante, sin esperar el Enter ni una pausa
  if (lecturaCompleta(buf)) { ignorarEnterHasta = ahora + 300; terminar(); return; }
  pausa = setTimeout(() => { if (buf.length >= 10 && !buscador) terminar(); else { buf = ''; campo = null; } }, 150);   // lector sin terminador: 150 ms sin teclas = lectura terminada
 }, true);
})();
/* Indicador del lector USB, junto al modo: "Automático (lector USB listo)". Las lecturas solo llegan si esta ventana está al frente y no hay un campo de texto con el foco */
(function () {
 function revisar() {
  const caja = document.getElementById('lbl-lector-usb');
  if (!caja) return;
  const visible = rolActivo && !$('#vista-sistema').hasClass('d-none') && !$('#panel-lector').hasClass('d-none');
  if (!visible) return;
  const a = document.activeElement;
  const enTexto = !!a && ((a.tagName === 'TEXTAREA') || (a.tagName === 'INPUT' && !/^(checkbox|radio|button|submit|reset|file|range|color|image)$/i.test(a.type)) || a.isContentEditable) && a.offsetParent !== null;
  let txt = ' (lector USB listo)';
  if (!document.hasFocus()) txt = ' (lector USB en pausa: haz clic en esta ventana)';
  else if (enTexto) txt = ' (lector USB en pausa: haz clic en un espacio vacío)';
  if (caja.textContent !== txt) caja.textContent = txt;
 }
 setInterval(revisar, 1000);
 window.addEventListener('focus', revisar); window.addEventListener('blur', revisar);
})();
/* ============ PANEL DE ORIENTADORES ============ */
/* Las instrucciones de los archivos y el título del bloque cambian según el turno elegido (Matutino / Vespertino) */
function actualizarTextosTurno() {
 const t = turnoActivo;
 $('.txt-turno-activo').text(t);
 if (typeof renderPersonal === 'function') renderPersonal();
 $('#lbl-archivo-orientadores').text('Archivo del turno ' + t + ' (.xlsx/.xls/.csv/.pdf): Nombre completo, Grado, Grupo y Turno, en cualquier orden (el turno es opcional; si no lo pones se usa ' + t + ')');
 $('#lbl-archivo-lista').text('Archivo del turno ' + t + ' (.xlsx/.xls/.csv/.pdf): CURP y nombre');
}
function pintarBotonesTurno() {
 actualizarTextosTurno();
 pintarTurnoElegido();
 $('#titulo-tabla-orientador').text('Turno ' + turnoActivo);
 sincronizarFiltroLector();
}
/* Etiqueta del grupo seleccionado (para subir la lista) y lista de horarios del turno activo */
function refrescarHorarioForm() {
 if (filtro) $('#lbl-grupo-lista').val(filtro.grado + '° grado - Grupo ' + filtro.grupo + ' (' + turnoActivo + ')');
 renderListaHorarios();
}
function configurarPanelOrientador() {
 pintarSelectorTurnoSecretario();
 const c = rolActivo === 'control';
 const o = rolActivo === 'orientador';
 $('#bloque-camara-orientador').toggleClass('d-none', c);
 $('#bloque-orientadores-control').toggleClass('d-none', !c);
 if (c) cargarPersonal();
 $('#bloque-listas-orientador').toggleClass('d-none', !c);
 $('#bloque-grupos-cargados').toggleClass('d-none', !c);
 $('#bloque-mantenimiento').toggleClass('d-none', !c);
 if (c) renderGruposCargados();
 $('#bloque-horario-control').toggleClass('d-none', !c);
 $('#bloque-visualizar-grupo').toggleClass('d-none', o);
 $('#bloque-comparativas').toggleClass('d-none', !o);   // solo el Orientador ve aquí las gráficas de SUS grupos; Director y Subdirector las ven en la pestaña Control Escolar (ambos turnos)
 $('#bloque-mi-grupo-orientador').toggleClass('d-none', !o);
 if (c) { renderListaOrientadores();}
 if (o) configurarMiGrupoOrientador();
}
function configurarMiGrupoOrientador() {
 const tieneGrupos = gruposDelOrientador.length > 0;
 $('#sin-grupo-orientador').toggleClass('d-none', tieneGrupos);
 $('#con-grupo-orientador').toggleClass('d-none', !tieneGrupos);
 if (!tieneGrupos) { filtro = null; return; }
 $('#sel-mi-grupo').html(gruposDelOrientador.map(g =>
 '<option value="' + claveGrupo(g.grado, g.grupo, g.turno) + '">' + nomGrado[g.grado] + ' grado - Grupo ' + g.grupo + ' (' + g.turno + ')</option>').join(''));
 const g0 = gruposDelOrientador.find(g => g.turno === turnoActivo) || gruposDelOrientador[0];   // al entrar, empieza en un grupo del turno por el que entró
 const primero = claveGrupo(g0.grado, g0.grupo, g0.turno);
 $('#sel-mi-grupo').val(primero);
 elegirMiGrupo(primero);
}
function elegirMiGrupo(valor) {
 const c = parseClave(valor);
 filtro = {grado:c.grado, grupo:c.grupo};
 turnoActivo = c.turno;
 pintarBotonesTurno();
 renderTabla();
}
function elegirGrupo(grado, grupo) {
 [1,2,3].filter(g => g !== grado).forEach(g => $('#sel-grado-' + g).val(''));
 filtro = {grado:grado, grupo:Number(grupo)};
 sincronizarFiltroLector();
 refrescarHorarioForm();
 renderTabla();
}
/* Lector Fijo (Control Escolar): mismo filtro de turno y grupo que el Panel de Orientadores, siempre sincronizados */
function elegirGrupoLector(v) {
 if (!v) { filtro = null; [1,2,3].forEach(g => $('#sel-grado-' + g).val('')); $('#lbl-grupo-lista').val('Selecciona grado y grupo arriba'); }
 else {
  const p = v.split('-').map(Number);
  [1,2,3].forEach(g => $('#sel-grado-' + g).val(g === p[0] ? String(p[1]) : ''));
  filtro = {grado:p[0], grupo:p[1]};
 }
 refrescarHorarioForm();
 renderTabla();
}
function sincronizarFiltroLector() {
 $('#sel-grupo-lector').val(filtro ? filtro.grado + '-' + filtro.grupo : '');
}
/* Orden de las listas: alfabético en español (sin importar mayúsculas ni acentos) sobre el nombre guardado, que queda como
   "Apellido paterno, Apellido materno, Nombre(s)" gracias al selector "Orden de los nombres en el archivo" al subir la lista. */
const _cmpNombre = new Intl.Collator('es', {sensitivity: 'base', numeric: true});
const porApellidos = (a, b) => _cmpNombre.compare(String(a.nombre || '').trim(), String(b.nombre || '').trim());
function filtrados() {
 return db.alumnos.filter(a => a.turno === turnoActivo && (!filtro || (a.grado === filtro.grado && a.grupo === filtro.grupo))).sort(porApellidos);
}
/* Orientador(a) del grupo del alumno: sale solo de la asignación del grupo, así aparece apenas se sube la lista. */
function nombreOrientadorDe(a) {
 const h = db.horarios[claveGrupo(a.grado, a.grupo, a.turno)];
 const o = h && h.orientadorId ? db.orientadores.find(x => x.id === h.orientadorId) : null;
 return o ? esc(o.nombre) : '<span class="text-danger">Sin asignar</span>';
}
function renderTabla() {
 const f = $('#calendario-orientador').val() || hoy(), q = norm($('#buscador-alumno').val());
 const rows = filtrados().filter(a => norm(a.nombre).includes(q)).map(a => {
 const r = a.reg[f] || {}, e = estatusDe(a, r, f), rt = celdasRetardo(a, r, f), dis = (r.salida || f !== hoy()) ? 'disabled' : '';
 return `<tr${e === 'Sin registro' ? ' class="fila-sin-reg"' : ''}><td>${a.curp ? '<code>'+esc(a.curp)+'</code>' : '<span class="badge bg-secondary">Sin CURP</span>'}</td><td>${esc(a.nombre)}</td><td>${a.grado}</td><td>${a.grupo}</td><td${rt.lateEnt ? ' class="txt-ret-ent"' : ''}>${r.entrada ? h12(r.entrada) : '—'}</td><td${rt.lateSal ? ' class="txt-ret-sal"' : ''}>${r.salida ? h12(r.salida) : 'Pendiente'}</td><td>${rt.ent}</td><td>${rt.sal}</td><td>${badgesEstatus(e)}</td><td>${nombreOrientadorDe(a)}</td><td class="text-center"><button data-c="${esc(a.id)}" onclick="registroRapido(this.dataset.c)" class="btn ${r.entrada ? 'btn-outline-dark' : 'btn-vinotinto'} btn-sm btn-rapido btn-accion-restringida" ${dis}>${r.salida ? 'Completo' : (r.entrada ? 'Registrar salida' : 'Registrar entrada')}</button></td></tr>`;
 }).join('') || '<tr><td colspan="11" class="text-center text-muted py-3">Sin alumnos. Control Escolar debe subir la lista de este grupo.</td></tr>';
 $('#tabla-cuerpo-orientador').html(rows);
 if (rolActivo) aplicarPermisosSolo();
 if (!$('#panel-control').hasClass('d-none')) renderStats();
 if (!$('#panel-orientador').hasClass('d-none')) renderComparativas();   // comparativas de solo lectura (Orientador, Director, Subdirector)   // las estadísticas solo se redibujan si se están viendo (al abrir ese panel se dibujan)
}
let _temporizadorTabla = null;
function renderTablaPronto() { clearTimeout(_temporizadorTabla); _temporizadorTabla = setTimeout(renderTabla, 150); }
function aplicarPermisosSolo() {
 const ok = rolActivo === 'control' || rolActivo === 'lector' || db.permisos[rolActivo] === 'editar';
 $('.btn-accion-restringida').toggleClass('bloqueado-permiso', !ok);
 bloquearEdicionCredencial();
 $('#aviso-camara-bloqueada').toggleClass('d-none', ok);
}
/* Registro rápido: UN solo toque, sin confirmación. Sin entrada hoy -> registra la entrada; con entrada -> registra la salida.
   Avisa con una burbuja y, si ya pasó la tolerancia del grupo, con el retardo en rojo. */
function registroRapido(id) {
 if (!permisoPermite()) return;
 const al = db.alumnos.find(x => x.id === id); if (!al) return;
 const r0 = al.reg[hoy()] || {};
 const r = registrarPorId(id, r0.entrada ? 'Salida' : 'Entrada', true);
 if (!r.ok) alert(r.msg);
 else if (r.retardo) alert(r.msg);   // sin retardo no estorba: la fila se actualiza sola
}
function marcarSalida(id) { if (!permisoPermite()) return; const al = db.alumnos.find(x => x.id === id); if (al && !confirm('¿Registrar la salida de ' + al.nombre + ' ahora (' + h12(horaAhora()) + ')?')) return; const r = registrarPorId(id, 'Salida', true); if (!r.ok) alert(r.msg); }
function subirLista() {
 if (!permisoPermite()) return;
 if (!filtro) { alert('Primero selecciona el grado y el grupo arriba (Visualizar Grupo).'); return; }
 const inp = $('#archivo-lista')[0];
 if (!inp.files.length) { alert('Selecciona un archivo para la lista.'); return; }
 if (!confirm('¿Cargar ' + inp.files.length + (inp.files.length === 1 ? ' archivo' : ' archivos') + ' en el ' + filtro.grado + '° grado, grupo ' + filtro.grupo + ' (' + turnoActivo + ')?\nSe agregan los alumnos nuevos y se actualizan los que ya existan.')) return;
 const modo = $('#orden-nombre-lista').val() || 'auto';   // auto = no hace falta elegir el orden: se respeta el del archivo y, si trae CURP, se acomoda solo
 const RX_CURP = /^[A-Z]{4}\d{6}[HMX][A-Z]{5}[A-Z0-9]\d$/i;
 // Encabezado: alguna de las primeras celdas dice CURP / Nombre / Apellido... (y la fila no trae ya una CURP real)
 const esEncabezado = r => !!r && !r.slice(0, 8).some(x => RX_CURP.test(String(x == null ? '' : x).trim())) && r.slice(0, 8).some(x => /curp|matr|nombre|apellido|paterno|materno/i.test(String(x == null ? '' : x)));
 leerFilasVarios(inp, ['xlsx', 'xls', 'csv', 'pdf'], esEncabezado, rows => {
 rows = rows.filter(r => r && r.some(x => x != null && String(x).trim() !== ''));
 if (rows.length && esEncabezado(rows[0])) rows.shift();
 if (!rows.length) { alert('El archivo no trae alumnos. Pon el nombre y la CURP en columnas (en cualquier orden: CURP y nombre, o nombre y CURP).'); return; }
 let nuevos = 0, actualizados = 0;
 const curpsInvalidas = [];
 rows.forEach(r => {
 let curp = '', fila = r, desde = 0;
 const cel = r.slice(0, 8).map(x => String(x == null ? '' : x).trim());
 if (!cel.some(Boolean)) return;
 const k = cel.findIndex(c => RX_CURP.test(c));   // la CURP puede estar en cualquier columna: antes o después del nombre
 if (k > -1) {
 curp = cel[k].toUpperCase();
 const antes = cel.slice(0, k);
 while (antes.length && (/^\d{1,4}$/.test(antes[0]) || ORI_ES_NUM(antes[0]) || ORI_ES_TURNO(antes[0]))) antes.shift();   // columnas de No. de lista, grado, grupo o turno antes del nombre
 const hayNombreAntes = antes.some(c => c.length > 1 && /[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/.test(c));
 if (hayNombreAntes) { fila = antes; desde = 0; }   // Excel: Nombre y luego CURP
 else { fila = r; desde = k + 1; while (desde < 8 && cel[desde] && (ORI_ES_NUM(cel[desde]) || ORI_ES_TURNO(cel[desde]))) desde++; }   // Excel: CURP y luego Nombre (se saltan columnas de grado/grupo)
 } else {
 const m = cel[0].match(/^([A-Za-z]{4}\d{6}[HMXhmx][A-Za-z]{5}[A-Za-z0-9]\d)\s+(.+)$/), m2 = cel[0].match(/^(.+?)\s+([A-Za-z]{4}\d{6}[HMXhmx][A-Za-z]{5}[A-Za-z0-9]\d)$/);
 if (m) { curp = m[1].toUpperCase(); fila = [m[2]]; }          // PDF: "CURP Nombre"
 else if (m2) { curp = m2[2].toUpperCase(); fila = [m2[1]]; }   // PDF: "Nombre CURP"
 else {
 const mala = cel.find(c => /^[A-Za-z0-9]{10,25}$/.test(c) && /\d/.test(c) && /[A-Za-z]/.test(c));   // parece CURP pero no es válida: se omite la fila
 if (mala) { curpsInvalidas.push(mala + ' (' + (mala.length === CURP_LARGO ? 'formato no válido' : curpDiferencia(mala).toLowerCase()) + ')'); return; }
 }
 }
 let nombre = armarNombre(fila, desde, modo);
 if (!nombre) return;
 if (curp && modo !== 'tal-cual') nombre = acomodarConCurp(nombre, curp);   // en automático o reordenar: con la CURP se sabe cuál es paterno, materno y nombre (si ya está bien no se mueve; si no cuadra, queda como viene). Con "no cambiar" el nombre queda tal cual viene
 let a = curp ? db.alumnos.find(x => x.curp === curp) : null;
 if (!a) a = db.alumnos.find(x => x.grado === filtro.grado && x.grupo === filtro.grupo && x.turno === turnoActivo && (!curp ? true : !x.curp) && norm(x.nombre) === norm(nombre));
 if (a) { if (curp) a.curp = curp; a.nombre = nombre; a.grado = filtro.grado; a.grupo = filtro.grupo; a.turno = turnoActivo; actualizados++; }
 else { db.alumnos.push({id:generarId(), curp:curp, nombre:nombre, grado:filtro.grado, grupo:filtro.grupo, turno:turnoActivo, reg:{}}); nuevos++; }
 });
 // Sin importar cómo venga el archivo (en desorden), la lista queda acomodada por apellido paterno, materno y nombre(s), en orden alfabético
 db.alumnos.sort((a, b) => (a.turno === b.turno ? 0 : a.turno === 'Matutino' ? -1 : 1) || a.grado - b.grado || a.grupo - b.grupo || porApellidos(a, b));
 save(); guardarYa(); renderTabla(); if (credSel) selCred(credSel.grado, credSel.grupo);   // la lista ya va al servidor mientras se lee el aviso
 const hg = db.horarios[claveGrupo(filtro.grado, filtro.grupo, turnoActivo)], og = hg && hg.orientadorId ? db.orientadores.find(x => x.id === hg.orientadorId) : null;
 const sinCurp = db.alumnos.filter(x => x.grado === filtro.grado && x.grupo === filtro.grupo && x.turno === turnoActivo && !x.curp).length;
 const _msgLista = ('Lista cargada en ' + filtro.grado + '° grado, grupo ' + filtro.grupo + ' (' + turnoActivo + '): ' + nuevos + ' alumno(s) nuevo(s), ' + actualizados + ' actualizado(s).\nOrientador(a) del grupo: ' + (og ? og.nombre : 'sin asignar todavía') + '.' + (sinCurp ? '\nOjo: ' + sinCurp + ' alumno(s) quedaron sin CURP (el archivo no lo traía).' : '\nTodos tienen CURP: su credencial ya está lista en el Portal del Alumno.') + (curpsInvalidas.length ? '\n\nSe omitieron ' + curpsInvalidas.length + ' fila(s) con CURP no válida (debe tener 18 caracteres): ' + curpsInvalidas.slice(0, 8).join(', ') + (curpsInvalidas.length > 8 ? '…' : '') + '. Corrígelas en el archivo y súbelo otra vez.' : ''));
 if (sinCurp || curpsInvalidas.length) alert(_msgLista); else avisoRapido(_msgLista);   // lo importante (faltan CURP / filas omitidas) sigue como alerta; si todo salió bien, no bloquea la pantalla
 $('#archivo-lista').val('');
 }, msg => alert(msg));
}
/* Borra de la base de datos a TODOS los alumnos (y sus asistencias) del grupo y turno elegidos arriba. Solo Control Escolar. */
function borrarListaGrupo() {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede borrar listas.'); return; }
 if (!filtro) { alert('Primero selecciona el grado y el grupo arriba (Visualizar Grupo).'); return; }
 const g = filtro.grado, n = filtro.grupo, t = turnoActivo;
 const lista = db.alumnos.filter(a => a.grado === g && a.grupo === n && a.turno === t);
 if (!lista.length) { alert('El ' + g + '° grado, grupo ' + n + ' (' + t + ') no tiene alumnos cargados.'); return; }
 if (!confirm('¿Borrar la lista completa del ' + g + '° grado, grupo ' + n + ' (' + t + ')?\n' + lista.length + ' alumno(s) y todos sus registros de asistencia se eliminarán de forma permanente. Esta acción no se puede deshacer.')) return;
 // La lista desaparece de la pantalla al instante; si el servidor no pudo borrarla, vuelve a aparecer con un aviso
 const ids = new Set(lista.map(a => a.id));
 db.alumnos = db.alumnos.filter(a => !ids.has(a.id));
 localStorage.setItem(LS, JSON.stringify(db));
 $('#archivo-lista').val('');
 renderTabla(); renderListaHorarios();
 if (credSel) selCred(credSel.grado, credSel.grupo);
 _postSync('eliminar_lista_grupo', {grado: g, grupo: n, turno: t}, 30000).then(r => {
  if (!r.ok) return Promise.reject();
  ids.forEach(id => _firmasGuardadas.delete(id));
  avisoRapido('Lista borrada: ' + lista.length + ' alumno(s) eliminados del ' + g + '° grado, grupo ' + n + ' (' + t + ').');
 }).catch(() => {
  const hay = new Set(db.alumnos.map(a => a.id));
  lista.forEach(a => { if (!hay.has(a.id)) db.alumnos.push(a); });
  localStorage.setItem(LS, JSON.stringify(db));
  renderTabla(); renderListaHorarios();
  if (credSel) selCred(credSel.grado, credSel.grupo);
  alert('No se pudo borrar en el servidor. Revisa tu conexión e inténtalo de nuevo.');
 });
}
/* ---- Grupos cargados: ver todos y borrar varios (o todos) de una vez. Solo Control Escolar. ---- */
let _grpSel = new Set(), _grpHtml = '';
function gruposCargados() {
 const m = new Map();
 (db.alumnos || []).forEach(a => {
  const k = claveGrupo(a.grado, a.grupo, a.turno);
  if (!m.has(k)) m.set(k, {k: k, grado: Number(a.grado), grupo: Number(a.grupo), turno: a.turno, n: 0});
  m.get(k).n++;
 });
 // Grupos que solo tienen horario u orientador (sin alumnos) también se pueden limpiar
 Object.entries(db.horarios || {}).forEach(([k, h]) => {
  if (m.has(k) || !h || !(h.entrada || h.salida || h.orientadorId)) return;
  const c = parseClave(k); m.set(k, {k: k, grado: Number(c.grado), grupo: Number(c.grupo), turno: c.turno, n: 0});
 });
 return Array.from(m.values()).filter(g => g.turno === turnoActivo).sort((a, b) => (a.turno === b.turno ? 0 : a.turno === 'Matutino' ? -1 : 1) || a.grado - b.grado || a.grupo - b.grupo);
}
function renderGruposCargados() {
 const caja = $('#lista-grupos-cargados');
 if (!caja.length || rolActivo !== 'control') return;
 const lista = gruposCargados();
 const vivos = new Set(lista.map(g => g.k));
 _grpSel.forEach(k => { if (!vivos.has(k)) _grpSel.delete(k); });
 const abierta = caja.find('details').prop('open');   // si estaba abierta, sigue abierta al marcar o borrar
 const filas = lista.map(g => {
  const h = db.horarios[g.k], o = h && h.orientadorId ? db.orientadores.find(x => x.id === h.orientadorId) : null;
  return '<label class="ori-item" style="cursor:pointer"><span class="d-flex align-items-start gap-2">' +
   '<input type="checkbox" class="form-check-input mt-1" ' + (_grpSel.has(g.k) ? 'checked ' : '') + 'onchange="grpMarcar(\'' + esc(g.k) + '\',this.checked)">' +
   '<span><span class="fw-semibold">' + g.grado + '° grado, grupo ' + g.grupo + '</span> <span class="text-muted">(' + esc(g.turno) + ')</span><br>' +
   '<span class="small text-muted">' + g.n + (g.n === 1 ? ' alumno' : ' alumnos') + ' · ' + (o ? esc(o.nombre) : 'sin orientador(a)') + '</span></span></span></label>';
 }).join('');
 const html = !lista.length ? '<span class="text-muted">Aún no hay grupos con alumnos.</span>' :
  '<summary>Ver grupos cargados (' + lista.length + ')</summary><div class="ori-lista">' + filas + '</div>';
 if (html !== _grpHtml) { _grpHtml = html; caja.html(lista.length ? '<details class="ori-desplegable"' + (abierta ? ' open' : '') + '>' + html + '</details>' : html); }
 renderCiclo();
 $('#btn-grp-borrar-sel').prop('disabled', !_grpSel.size).text(_grpSel.size ? 'Borrar seleccionados (' + _grpSel.size + ')' : 'Borrar seleccionados');
}
function grpMarcar(k, on) { if (on) _grpSel.add(k); else _grpSel.delete(k); renderGruposCargados(); }
function grpSeleccionarTodos(on) { _grpSel = new Set(on ? gruposCargados().map(g => g.k) : []); _grpHtml = ''; renderGruposCargados(); }
/* Después de borrar grupos todo se vuelve a dibujar solo: tabla, estadísticas, horarios, orientadores, credenciales, lista de grupos
   cargados y filtros del Lector Fijo; y se avisa a los demás equipos/pestañas para que lo vean enseguida. */
function refrescarTrasBorrar() {
 _grpHtml = '';
 renderTabla();   // también redibuja las estadísticas y la gráfica
 renderListaHorarios(); renderListaOrientadores(); renderGruposCargados();
 if (credSel) selCred(credSel.grado, credSel.grupo);
 sincronizarFiltroLector();
 try { acelerarSync(); avisarEstado(); } catch (e) {}
}
function borrarGruposCargados(todos) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede borrar grupos.'); return; }
 const todosLos = gruposCargados();
 const elegidos = todos ? todosLos : todosLos.filter(g => _grpSel.has(g.k));
 if (!elegidos.length) { alert('Primero selecciona al menos un grupo.'); return; }
 const config = $('#grp-borrar-config').prop('checked');
 const nAlum = elegidos.reduce((t, g) => t + g.n, 0);
 const detalle = elegidos.length <= 8 ? '\n' + elegidos.map(g => '- ' + g.grado + '° grado, grupo ' + g.grupo + ' (' + g.turno + '): ' + g.n + ' alumno(s)').join('\n') : '';
 if (!confirm((todos ? '¿Borrar TODOS los grupos del turno ' + turnoActivo + '?' : '¿Borrar los ' + elegidos.length + ' grupo(s) seleccionado(s)?') + detalle +
  '\n\nSe eliminarán ' + nAlum + ' alumno(s) y todos sus registros de asistencia de forma permanente' + (config ? ', y también el horario y el orientador(a) de esos grupos' : '') + '. Esta acción no se puede deshacer.')) return;
 if (todos && !confirm('Última confirmación: se borrará TODO el alumnado de los ' + elegidos.length + ' grupos del turno ' + turnoActivo + '. ¿Continuar?')) return;
 // Desaparecen de la pantalla al instante; si el servidor no pudo borrarlos, vuelven a aparecer con un aviso
 const claves = new Set(elegidos.map(g => g.k));
 const quitados = db.alumnos.filter(a => claves.has(claveGrupo(a.grado, a.grupo, a.turno)));
 const horariosAntes = {};
 if (config) claves.forEach(k => { if (db.horarios[k]) { horariosAntes[k] = db.horarios[k]; delete db.horarios[k]; } });
 const ids = new Set(quitados.map(a => a.id));
 db.alumnos = db.alumnos.filter(a => !ids.has(a.id));
 localStorage.setItem(LS, JSON.stringify(db));
 _grpSel = new Set(); _grpHtml = '';
 refrescarTrasBorrar();
 _postSync('eliminar_listas_grupos', {grupos: elegidos.map(g => ({grado: g.grado, grupo: g.grupo, turno: g.turno})), configuracion: config}, 60000).then(r => {
  if (!r.ok) return Promise.reject();
  ids.forEach(id => _firmasGuardadas.delete(id));
  refrescarTrasBorrar();   // sin aviso: ya desapareció de la pantalla y el servidor lo confirmó; los demás equipos lo ven solos
 }).catch(() => {
  const hay = new Set(db.alumnos.map(a => a.id));
  quitados.forEach(a => { if (!hay.has(a.id)) db.alumnos.push(a); });
  Object.assign(db.horarios, horariosAntes);
  localStorage.setItem(LS, JSON.stringify(db));
  _grpHtml = '';
  refrescarTrasBorrar();
  alert('No se pudieron borrar los grupos en el servidor. Revisa tu conexión e inténtalo de nuevo.');
 });
}
/* ---- Respaldos y fin de ciclo (solo Control Escolar) ---- */
let _cicloSel = null, _cicloHtml = '', _cicloRespaldoDescargado = false;
const fmtPeso = n => n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB';
function cargarEstadoRespaldo() {
 if (rolActivo !== 'control') return;
 fetch('/api/sica/respaldo/estado', {headers: {'Accept': 'application/json'}}).then(r => r.ok ? r.json() : null).then(d => {
  if (!d) return;
  const u = d.ultimo || {}, caja = $('#resp-estado');
  const t = u.ok && u.fecha ? 'Último respaldo descargado: ' + fechaCorta(u.fecha) + ' · ' + fmtPeso(u.bytes || 0) : 'Todavía no se ha descargado ningún respaldo desde este sistema.';
  caja.removeClass('text-muted text-success text-danger').addClass('text-muted').text(t);
 }).catch(() => {});
}
function descargarRespaldo() {
 if (rolActivo !== 'control') return;
 const caja = $('#resp-estado');
 caja.removeClass('text-success text-danger').addClass('text-muted').text('Preparando el respaldo…');
 fetchT('/api/sica/respaldo/descargar', {headers: {'Accept': 'application/gzip'}}, 240000).then(r => {
  if (!r.ok) return r.json().catch(() => ({})).then(d => Promise.reject(d.mensaje || d.message || ('error ' + r.status)));
  const cd = r.headers.get('Content-Disposition') || '', m = /filename="?([^";]+)"?/.exec(cd);
  return r.blob().then(b => ({b: b, nombre: m ? m[1] : 'sica-respaldo.json.gz'}));
 }).then(x => {
  const a = document.createElement('a'); a.href = URL.createObjectURL(x.b); a.download = x.nombre;
  document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 4000);
  _cicloRespaldoDescargado = true; $('#ciclo-respaldo-ok').removeClass('d-none');
  caja.removeClass('text-muted text-danger').addClass('text-success').text('✓ Respaldo descargado (' + x.nombre + ', ' + fmtPeso(x.b.size) + '). Guárdalo en un lugar seguro.');
  cargarEstadoRespaldo(); renderCiclo();
 }).catch(e => {
  const t = typeof e === 'string' ? e : 'No hubo conexión con el servidor o tardó demasiado.';
  caja.removeClass('text-muted text-success').addClass('text-danger').text('No se pudo descargar el respaldo: ' + t);
 });
}
function gruposEgresados() {
 const m = new Map();
 (db.alumnos || []).filter(a => Number(a.grado) === 3).forEach(a => {
  const k = claveGrupo(a.grado, a.grupo, a.turno);
  if (!m.has(k)) m.set(k, {k: k, grado: 3, grupo: Number(a.grupo), turno: a.turno, n: 0});
  m.get(k).n++;
 });
 return Array.from(m.values()).sort((a, b) => (a.turno === b.turno ? 0 : a.turno === 'Matutino' ? -1 : 1) || a.grupo - b.grupo);
}
function cicloMarcar(k, on) { if (!_cicloSel) _cicloSel = new Set(); if (on) _cicloSel.add(k); else _cicloSel.delete(k); renderCiclo(); }
function renderCiclo() {
 const caja = $('#ciclo-lista');
 if (!caja.length || rolActivo !== 'control') return;
 const lista = gruposEgresados();
 if (_cicloSel === null) _cicloSel = new Set(lista.map(g => g.k));   // al empezar, todos los de 3.er grado vienen marcados
 const vivos = new Set(lista.map(g => g.k));
 _cicloSel.forEach(k => { if (!vivos.has(k)) _cicloSel.delete(k); });
 const html = !lista.length ? '<span class="text-muted">No hay alumnos de 3.er grado cargados.</span>' :
  lista.map(g => '<label class="d-flex align-items-center gap-2 mb-1" style="cursor:pointer"><input type="checkbox" class="form-check-input mt-0" data-k="' + esc(g.k) + '" ' + (_cicloSel.has(g.k) ? 'checked ' : '') + 'onchange="cicloMarcar(this.dataset.k,this.checked)">' +
   '<span><b>3.° grado, grupo ' + g.grupo + '</b> <span class="text-muted">(' + esc(g.turno) + ')</span> · ' + g.n + (g.n === 1 ? ' alumno' : ' alumnos') + '</span></label>').join('');
 if (html !== _cicloHtml) { _cicloHtml = html; caja.html(html); }
 const frase = String($('#ciclo-frase').val() || '').trim().toUpperCase() === 'BORRAR EGRESADOS';
 $('#btn-ciclo-borrar').prop('disabled', !(_cicloSel.size && frase));
 $('#ciclo-respaldo-ok').toggleClass('d-none', !_cicloRespaldoDescargado);
}
function cerrarCicloEscolar() {
 if (rolActivo !== 'control') { alert('Solo Control Escolar puede cerrar el ciclo.'); return; }
 const lista = gruposEgresados().filter(g => _cicloSel && _cicloSel.has(g.k));
 const frase = String($('#ciclo-frase').val() || '').trim().toUpperCase(), msg = $('#ciclo-msg');
 if (!lista.length) { alert('Marca al menos un grupo.'); return; }
 if (frase !== 'BORRAR EGRESADOS') { alert('Escribe exactamente BORRAR EGRESADOS para confirmar.'); return; }
 const nAlum = lista.reduce((t, g) => t + g.n, 0), config = $('#ciclo-config').prop('checked');
 if (!confirm('Se borrarán DEFINITIVAMENTE ' + nAlum + ' alumno(s) de ' + lista.length + ' grupo(s) de 3.er grado y todas sus asistencias.\n\nSus QR dejarán de funcionar. Esta acción no se puede deshacer (solo se podrá recuperar con el respaldo).\n\n¿Continuar?')) return;
 const btn = $('#btn-ciclo-borrar').prop('disabled', true).text('Respaldando y borrando…');
 msg.removeClass('text-danger text-success').addClass('text-muted').text('Haciendo el respaldo y borrando… no cierres esta página.');
 const cab = {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''};
 fetchT('/api/sica/ciclo/cerrar', {method: 'POST', headers: cab, body: JSON.stringify({
  grupos: lista.map(g => ({grado: g.grado, grupo: g.grupo, turno: g.turno})), configuracion: config, confirmacion: frase, respaldoDescargado: _cicloRespaldoDescargado
 })}, 300000)
  .then(r => r.json().catch(() => ({})).then(d => ({ok: r.ok && d.ok === true, d: d})))
  .catch(() => ({ok: false, d: {mensaje: 'No hubo respuesta del servidor. No se sabe si se borró: revisa la lista de grupos antes de repetirlo.'}}))
  .then(res => {
   btn.text('Borrar egresados definitivamente');
   if (!res.ok) { msg.removeClass('text-muted text-success').addClass('text-danger').text(res.d.mensaje || res.d.message || 'No se pudo borrar.'); renderCiclo(); return; }
   const claves = new Set(lista.map(g => g.k)), ids = new Set();
   db.alumnos = db.alumnos.filter(a => { const x = claves.has(claveGrupo(a.grado, a.grupo, a.turno)); if (x) ids.add(a.id); return !x; });
   if (config) claves.forEach(k => { delete db.horarios[k]; });
   localStorage.setItem(LS, JSON.stringify(db));
   ids.forEach(id => _firmasGuardadas.delete(id));
   _cicloSel = null; _cicloHtml = ''; _cicloRespaldoDescargado = false; $('#ciclo-frase').val('');
   refrescarTrasBorrar();
   const rp = res.d.respaldo || {};
   msg.removeClass('text-muted text-danger').addClass('text-success').text('Listo: se borraron ' + (res.d.borrados || 0) + ' alumno(s) y sus asistencias. Respaldo previo: ' + (rp.nombre || '') + ' (el que descargaste).');
   cargarEstadoRespaldo();
  });
}
/* Descargas de archivos reales (Excel y PDF) */
/* Colores de las listas descargadas: retardo en rojo, sin registro en ámbar */
const COLOR_DESCARGA = {
 sinRegistro: {fondo: 'FFFFF3CD', texto: 'FF664D03', rgbFondo: [255,243,205], rgbTexto: [102,77,3]},
 retardo: {fondo: 'FFF8D7DA', texto: 'FFB02A37', rgbFondo: [248,215,218], rgbTexto: [176,42,55]}
};
function colorDeCelda(o, k) {
 const est = String(o.Estatus || '');
 if (est === 'Sin registro') return COLOR_DESCARGA.sinRegistro;
 if (k === 'Retardo entrada' && /\d/.test(String(o[k]))) return COLOR_DESCARGA.retardo;
 if (k === 'Retardo salida' && /\d/.test(String(o[k]))) return COLOR_DESCARGA.retardo;
 if (k === 'Estatus' && /^Retardo/.test(est)) return COLOR_DESCARGA.retardo;
 return null;
}
/* titulo: texto o lista de líneas (1.ª = título del reporte; las demás = turno y período). Se escriben arriba de la tabla en Excel y en PDF */
async function descargar(nombre, filas, formato, titulo) {
 if (!filas.length) { alert('No hay datos para descargar.'); return; }
 if (!libsOk(formato === 'Excel' ? 'ExcelJS' : 'jspdf')) return;
 const k = Object.keys(filas[0]);
 const lineas = Array.isArray(titulo) ? titulo : [titulo];
 if (formato === 'Excel') {
  const wb = new ExcelJS.Workbook(), ws = wb.addWorksheet('Reporte');
  lineas.forEach((t, i) => {
   const fr = ws.addRow([t]);
   ws.mergeCells(fr.number, 1, fr.number, k.length);
   fr.getCell(1).font = {bold:true, size: i === 0 ? 15 : 12, color:{argb:'FF800020'}};
   fr.getCell(1).alignment = {horizontal:'left'};
  });
  ws.addRow([]);
  const enc = ws.addRow(k);
  enc.eachCell(c => { c.font = {bold:true, color:{argb:'FFFFFFFF'}}; c.fill = {type:'pattern', pattern:'solid', fgColor:{argb:'FF800020'}}; c.alignment = {horizontal:'center'}; });
  filas.forEach(o => {
   const fila = ws.addRow(k.map(x => o[x]));
   k.forEach((x, i) => { const c = colorDeCelda(o, x); if (c) { const cel = fila.getCell(i + 1); cel.fill = {type:'pattern', pattern:'solid', fgColor:{argb:c.fondo}}; cel.font = {color:{argb:c.texto}, bold:true}; } });
  });
  k.forEach((x, i) => { ws.getColumn(i + 1).width = Math.min(Math.max(Math.max(String(x).length, ...filas.map(o => String(o[x] == null ? '' : o[x]).length)) + 3, 12), 40); });
  ws.views = [{state:'frozen', ySplit: enc.number}];
  const buf = await wb.xlsx.writeBuffer();
  const blob = new Blob([buf], {type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nombre + '.xlsx';
  document.body.appendChild(a); a.click();
  setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
 } else {
  const d = new window.jspdf.jsPDF({orientation:'landscape'});
  lineas.forEach((t, i) => { d.setFontSize(i === 0 ? 15 : 11); d.setFont(undefined, i === 0 ? 'bold' : 'normal'); d.text(t, 14, 14 + i * 7); });
  d.setFont(undefined, 'normal');
  d.autoTable({head:[k], body:filas.map(o => k.map(x => o[x])), startY: 14 + (lineas.length - 1) * 7 + 6, styles:{fontSize:8}, headStyles:{fillColor:[128,0,32]},
   didParseCell: data => {
    if (data.section !== 'body') return;
    const c = colorDeCelda(filas[data.row.index], k[data.column.index]);
    if (c) { data.cell.styles.fillColor = c.rgbFondo; data.cell.styles.textColor = c.rgbTexto; data.cell.styles.fontStyle = 'bold'; }
   }});
  d.save(nombre + '.pdf');
 }
}
function descargarReporte(formato) {
 if (!permisoPermite()) return;
 const periodo = $('#sel-periodo-reporte').val() || 'semana';
 const ref = $('#calendario-orientador').val() || hoy();
 const dias = diasDePeriodo(periodo, ref);
 const dma = f => f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4);   // 2026-11-18 -> 18/11/2026 (día, mes y año)
 const ini = dias[0], fin = dias[dias.length - 1];
 let tp, tag;
 if (periodo === 'mes') {
  const mes = new Date(ref + 'T12:00:00').toLocaleDateString('es-MX', {month:'long', year:'numeric'});
  tp = 'Mes de ' + mes + ' (del ' + dma(ini) + ' al ' + dma(fin) + ')'; tag = 'Mes_' + dma(ini).replace(/\//g, '-') + '_al_' + dma(fin).replace(/\//g, '-');
 } else if (periodo === 'semana') {
  tp = 'Semana del ' + dma(ini) + ' al ' + dma(fin); tag = 'Semana_' + dma(ini).replace(/\//g, '-') + '_al_' + dma(fin).replace(/\//g, '-');
 } else {
  tp = 'Día: ' + dma(ini); tag = 'Dia_' + dma(ini).replace(/\//g, '-');
 }
 const filas = [];
 const grupoCompleto = filtrados(), hoyF = hoy();
 // Si hay alguien escrito en el Buscador de Alumno, el reporte es SOLO de esa(s) persona(s) (lo mismo que se ve en la tabla)
 const buscado = ($('#buscador-alumno').val() || '').trim(), q = norm(buscado);
 const lista = q ? grupoCompleto.filter(a => norm(a.nombre).includes(q)) : grupoCompleto;
 if (q && !lista.length) { alert('No hay ningún alumno que coincida con "' + buscado + '". Borra el buscador para descargar el grupo completo.'); return; }
 let nombreArchivo = 'Reporte_asistencia_' + turnoActivo + '_' + tag;
 const lineasTitulo = ['Reporte de asistencia', 'Turno ' + turnoActivo, tp];
 if (q) {
  // Un solo alumno: su nombre va en el título y en el archivo. Si la búsqueda coincide con varios, se indica la búsqueda.
  lineasTitulo.splice(1, 0, lista.length === 1 ? 'Alumno: ' + lista[0].nombre : 'Búsqueda: "' + buscado + '" (' + lista.length + ' alumnos)');
  const quitaAcentos = t => String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
  nombreArchivo = 'Historial_' + quitaAcentos(lista.length === 1 ? lista[0].nombre : buscado) + '_' + tag;
 }
 // Los alumnos sin registro también salen en la lista (en otro color), pero solo en días de clases que ya pasaron y en los que alguien del GRUPO sí vino
 // (se revisa el grupo completo, no solo al alumno buscado: así sus faltas también aparecen como "Sin registro")
 const diaConClase = {};
 dias.forEach(f => { const d = new Date(f + 'T12:00:00').getDay(); diaConClase[f] = f <= hoyF && d !== 0 && d !== 6 && grupoCompleto.some(a => a.reg[f] && (a.reg[f].entrada || a.reg[f].salida)); });
 // Primero por fecha y, dentro de cada fecha, el orden de la lista de alumnos
 dias.forEach(f => lista.forEach(a => {
  const r = a.reg[f], base = {Fecha:dma(f), CURP:a.curp, Alumno:a.nombre, Grado:a.grado, Grupo:a.grupo, Turno:a.turno};
  if (r && (r.entrada || r.salida)) filas.push(Object.assign(base, {Entrada:r.entrada ? h12(r.entrada) : '—', Salida:r.salida ? h12(r.salida) : 'Pendiente', 'Retardo entrada':textoRetardo(a, r, f).ent, 'Retardo salida':textoRetardo(a, r, f).sal, Estatus:estatusDe(a, r, f)}));
  else if (diaConClase[f]) filas.push(Object.assign(base, {Entrada:'—', Salida:'—', 'Retardo entrada':'—', 'Retardo salida':'—', Estatus:'Sin registro'}));
 }));
 descargar(nombreArchivo, filas, formato, lineasTitulo);
}
/* ============ CONTROL ESCOLAR: ESTADÍSTICAS Y GRÁFICA ============ */
function refStats() { return $('#calendario-stats').val() || hoy(); }
/* Días del periodo en los que hubo clase para esa lista de alumnos: no fin de semana, no futuro y con al menos un escaneo.
   Solo esos días forman la base del porcentaje (así un sábado o un día sin clases no baja la asistencia). */
function diasConClase(alumnos, dias) {
 const hoyF = hoy();
 return dias.filter(f => { const d = new Date(f + 'T12:00:00').getDay(); return f <= hoyF && d !== 0 && d !== 6 && alumnos.some(a => a.reg && a.reg[f] && (a.reg[f].entrada || a.reg[f].salida)); });
}
const pct1 = (n, base) => base ? Math.round(n * 100 / base) : 0;   // porcentaje redondeado al entero (sin decimales)
function statsGrados(periodo) {
 periodo = periodo || 'hoy';
 const dias = diasDePeriodo(periodo, refStats());
 return [1,2,3].map(g => {
  const l = db.alumnos.filter(a => a.grado === g && a.turno === turnoActivo), clase = diasConClase(l, dias);
  let as = 0, re = 0, rs = 0;
  l.forEach(a => clase.forEach(f => { const x = conteoDe(a, f); as += x.as; re += x.re; rs += x.rs; }));
  const base = l.length * clase.length;
  return {Grado:g + '° grado', gradoNum:g, Alumnos:l.length, Base:base, Asistencias:as, '% Asistencias':pct1(as, base), 'Retardo entrada':re, '% Retardo entrada':pct1(re, base), 'Retardo salida':rs, '% Retardo salida':pct1(rs, base)};
 });
}
/* Datos de UN grupo (en conteos y en porcentaje) para los días indicados. Lo usan Control Escolar, Orientador, Director y Subdirector. */
function statsGrupo(turno, grado, grupo, dias) {
 const l = db.alumnos.filter(a => a.turno === turno && a.grado === grado && a.grupo === grupo), clase = diasConClase(l, dias);
 let as = 0, re = 0, rs = 0;
 l.forEach(a => clase.forEach(f => { const x = conteoDe(a, f); as += x.as; re += x.re; rs += x.rs; }));
 const base = l.length * clase.length;
 const h = db.horarios[claveGrupo(grado, grupo, turno)] || {};
 const o = h.orientadorId ? (db.orientadores.find(x => x.id === h.orientadorId) || {}).nombre : '';
 return {turno:turno, grado:grado, grupo:grupo, alumnos:l.length, dias:clase.length, base:base,
  asistencias:as, retardosEntrada:re, retardosSalida:rs, pAs:pct1(as, base), pRe:pct1(re, base), pRs:pct1(rs, base), orientador:o || 'Sin asignar'};
}
/* Comparativa por grupo de un grado, solo del turno elegido (en el vespertino solo salen los grupos con alumnos). */
function statsPorGrupo(grado, periodo) {
 periodo = periodo || 'hoy';
 const dias = diasDePeriodo(periodo, refStats()), res = [];
 [1,2,3,4].forEach(grupo => {
  const g = statsGrupo(turnoActivo, grado, grupo, dias);
  if (!g.alumnos && turnoActivo === 'Vespertino') return;
  res.push(g);
 });
 return res;
}
/* Director y Subdirector: cambian entre las gráficas del turno Matutino y del Vespertino sin volver a la pantalla de inicio */
function cambiarTurnoStats(t) {
 if (t !== 'Matutino' && t !== 'Vespertino') return;
 cambiarTurnoSecretario(t);
 pintarTurnoElegido();
 renderStats();
}
function renderStats() {
 $('#sel-turno-stats').val(turnoActivo);
 const periodo = $('#sel-periodo-stats').val() || 'hoy';
 $('#subtitulo-periodo-stats').text('Estadísticas de asistencia - Turno ' + turnoActivo + ' - ' + tituloPeriodo(periodo, refStats()));
 const s = statsGrados(periodo), sum = k => s.reduce((t, x) => t + x[k], 0), tot = sum('Alumnos'), base = sum('Base');
 $('#st-total').text(tot);
 $('#st-asis').text(sum('Asistencias') + ' (' + pct1(sum('Asistencias'), base) + '%)');
 $('#st-ret').text((sum('Retardo entrada') + sum('Retardo salida')) + ' (' + pct1(sum('Retardo entrada') + sum('Retardo salida'), base) + '%)');
 $('#stats-grados').html(s.map(x => `<div class="col-md-4"><button id="btn-grado-${x.gradoNum}" onclick="seleccionarGrado(${x.gradoNum})" class="btn tarjeta-grado p-3 border rounded-3 bg-light w-100 text-center" title="Elige este grado para ver su comparativa por grupo (y descargarla con Excel o PDF si tienes autorización)">
 <span class="fw-bold small d-block text-secondary">${x.Grado}</span>
 <span class="text-success fw-bold d-block">Asistencias: ${x['% Asistencias']}% (${x.Asistencias} de ${x.Base})</span>
 <span class="fw-bold d-block" style="color:#dc3545">Retardo entrada: ${x['% Retardo entrada']}% (${x['Retardo entrada']} de ${x.Base})</span>
 <span class="fw-bold d-block" style="color:#a71d2a">Retardo salida: ${x['% Retardo salida']}% (${x['Retardo salida']} de ${x.Base})</span>
 </button></div>`).join(''));
 actualizarBotonesGrado();
 dibujarGraficaAsistencias(s);
}
function seleccionarGrado(grado) { gradoSeleccionado = (gradoSeleccionado === grado) ? null : grado; actualizarBotonesGrado(); }
function actualizarBotonesGrado() {
 [1,2,3].forEach(g => {
 const sel = gradoSeleccionado === g;
 const desactivado = gradoSeleccionado !== null && !sel;
 $('#btn-grado-' + g).toggleClass('seleccionada', sel).toggleClass('grado-desactivado', desactivado);
 });
 $('#lbl-descarga-seleccion').text(gradoSeleccionado ? ('Comparativa de ' + nomGrado[gradoSeleccionado] + ' grado (por grupo, con orientador)') : 'Estadísticas generales (todos los grados)');
 renderComparativaGrado();
}
/* Comparativa por grupo del grado elegido (porcentajes de asistencia, retardo de entrada y de salida), en pantalla para quien la consulte */
let chartCmpGrado = null;
function renderComparativaGrado() {
 const caja = $('#bloque-cmp-grado'), cv = document.getElementById('grafica-cmp-grado');
 if (chartCmpGrado) { try { chartCmpGrado.destroy(); } catch (e) {} chartCmpGrado = null; }
 if (!gradoSeleccionado || !cv || !window.Chart) { caja.addClass('d-none'); return; }
 const periodo = $('#sel-periodo-stats').val() || 'hoy', lista = statsPorGrupo(gradoSeleccionado, periodo);   // los 4 grupos del grado (en el vespertino solo los que tienen alumnos)
 if (!lista.length) { caja.removeClass('d-none'); $('#detalle-cmp-grado').text('Todavía no hay listas de alumnos de ' + nomGrado[gradoSeleccionado] + ' grado en el turno ' + turnoActivo + '.'); return; }
 const titulo = 'Comparativa de ' + nomGrado[gradoSeleccionado] + ' grado por grupo (%) - Turno ' + turnoActivo + ' - ' + tituloPeriodo(periodo, refStats());
 caja.removeClass('d-none');
 $('#detalle-cmp-grado').html(lista.map(g => 'Grupo ' + g.grupo + ': ' + (g.alumnos ? g.alumnos + ' alumnos' : 'sin lista de alumnos todavía') + ' · Orientador(a): ' + esc(g.orientador)).join('<br>'));
 chartCmpGrado = new Chart(cv, {type:'bar', plugins:[pluginEtiquetasPct], data:{labels: lista.map(g => 'Grupo ' + g.grupo), datasets:[
  {label:'Asistencia (%)', data: lista.map(g => g.pAs), backgroundColor:COLORES_PCT[0]},
  {label:'Retardo entrada (%)', data: lista.map(g => g.pRe), backgroundColor:COLORES_PCT[1]},
  {label:'Retardo salida (%)', data: lista.map(g => g.pRs), backgroundColor:COLORES_PCT[2]}]}, options: opcionesPct(titulo, 13)});
}
/* Etiquetas "93.3%" sobre cada barra (también salen en las imágenes del Excel y del PDF) */
const pluginEtiquetasPct = {id:'etiquetasPct', afterDatasetsDraw: chart => {
 const c = chart.ctx; c.save(); c.font = 'bold 11px sans-serif'; c.fillStyle = '#333'; c.textAlign = 'center';
 chart.data.datasets.forEach((ds, i) => { const m = chart.getDatasetMeta(i); if (m.hidden) return; m.data.forEach((bar, j) => { if (ds.data[j] != null) c.fillText(ds.data[j] + '%', bar.x, bar.y - 4); }); });
 c.restore();
}};
/* Opciones comunes de todas las gráficas en porcentaje (eje de 0 a 100 %) */
function opcionesPct(titulo, tam, leyenda) {
 return {responsive:true, maintainAspectRatio:true, animation:false, layout:{padding:{top:18}},
  plugins:{legend:{display:leyenda !== false, position:'bottom'}, title:{display:true, text:titulo, font:{size:tam || 13, weight:'bold'}, color:'#800020', padding:{bottom:10}},
   tooltip:{callbacks:{label: c => (c.dataset.label ? c.dataset.label + ': ' : '') + c.parsed.y + '%'}}},
  scales:{y:{beginAtZero:true, min:0, max:100, ticks:{callback: v => v + '%'}, title:{display:true, text:'Porcentaje'}}}};
}
const COLORES_PCT = ['#198754', '#dc3545', '#a71d2a'];
function dibujarGraficaAsistencias(s) {
 const ctx = document.getElementById('grafica-asistencias');
 if (!ctx || typeof Chart === 'undefined') return;
 const data = { labels: s.map(x => x.Grado), datasets: [
  {label:'Asistencia (%)', data: s.map(x => x['% Asistencias']), backgroundColor:COLORES_PCT[0]},
  {label:'Retardo entrada (%)', data: s.map(x => x['% Retardo entrada']), backgroundColor:COLORES_PCT[1]},
  {label:'Retardo salida (%)', data: s.map(x => x['% Retardo salida']), backgroundColor:COLORES_PCT[2]}
 ]};
 const titulo = 'Estadísticas de asistencia (%) - Turno ' + turnoActivo + ' - ' + tituloPeriodo($('#sel-periodo-stats').val() || 'hoy', refStats());
 if (!libsOk('Chart')) return;
 if (chartAsistencias) { chartAsistencias.data = data; chartAsistencias.options.plugins.title.text = titulo; chartAsistencias.update(); return; }
 chartAsistencias = new Chart(ctx, { type: 'bar', data: data, plugins:[pluginEtiquetasPct], options: opcionesPct(titulo) });
}
/* ---- Gráficas como imagen (fondo blanco) para meterlas dentro del Excel y del PDF ---- */
function imagenDeGrafica(cfg, ancho, alto) {
 const cont = document.getElementById('canvas-temporal');
 const canvas = document.createElement('canvas'); canvas.width = ancho; canvas.height = alto; cont.appendChild(canvas);
 const fondo = {id:'fondoBlanco', beforeDraw: c => { const x = c.ctx; x.save(); x.globalCompositeOperation = 'destination-over'; x.fillStyle = '#ffffff'; x.fillRect(0, 0, c.width, c.height); x.restore(); }};
 cfg.plugins = (cfg.plugins || []).concat([fondo]);
 cfg.options = Object.assign({}, cfg.options || {}, {responsive:false, animation:false, devicePixelRatio:2});   // tamaño fijo del lienzo, aunque la opción de pantalla diga responsive
 const ch = new Chart(canvas.getContext('2d'), cfg);
 ch.update();
 const img = canvas.toDataURL('image/png', 1.0);
 ch.destroy(); cont.removeChild(canvas);
 return {img: img, ancho: ancho, alto: alto};
}
function cfgGraficaGeneral(s, titulo) {
 return {type:'bar', plugins:[pluginEtiquetasPct],
  data:{labels: s.map(x => x.Grado), datasets:[
   {label:'Asistencia (%)', data: s.map(x => x['% Asistencias']), backgroundColor:COLORES_PCT[0]},
   {label:'Retardo entrada (%)', data: s.map(x => x['% Retardo entrada']), backgroundColor:COLORES_PCT[1]},
   {label:'Retardo salida (%)', data: s.map(x => x['% Retardo salida']), backgroundColor:COLORES_PCT[2]}]},
  options: opcionesPct(titulo, 15)};
}
/* Una gráfica de UN grupo: tres barras en porcentaje. dias = días con clase tomados en cuenta. */
function cfgGraficaGrupo(grado, g) {
 const titulo = [nomGrado[grado] + ' ' + g.grupo + ' (' + g.turno + ') — Orientador(a): ' + g.orientador,
  g.alumnos + ' alumnos · ' + g.dias + (g.dias === 1 ? ' día' : ' días') + ' con registros'];
 return {type:'bar', plugins:[pluginEtiquetasPct],
  data:{ labels:['Asistencia','Retardo entrada','Retardo salida'], datasets:[{ data:[g.pAs, g.pRe, g.pRs], backgroundColor:COLORES_PCT }] },
  options: opcionesPct(titulo, 14, false)};
}
/* Todos los grupos de un turno en una sola gráfica (Director y Subdirector) */
function cfgGraficaGruposTurno(lista, titulo) {
 return {type:'bar', plugins:[pluginEtiquetasPct],
  data:{ labels: lista.map(g => g.grado + '° ' + 'Grupo ' + g.grupo), datasets:[
   {label:'Asistencia (%)', data: lista.map(g => g.pAs), backgroundColor:COLORES_PCT[0]},
   {label:'Retardo entrada (%)', data: lista.map(g => g.pRe), backgroundColor:COLORES_PCT[1]},
   {label:'Retardo salida (%)', data: lista.map(g => g.pRs), backgroundColor:COLORES_PCT[2]}]},
  options: opcionesPct(titulo, 14)};
}
/* ============ COMPARATIVAS DE SOLO LECTURA (Orientador, Director y Subdirector) ============
   Orientador: una gráfica por cada grupo que le corresponde (asistencia, retardo entrada y retardo salida, en %).
   Director y Subdirector: comparativa general de todos los grupos, una gráfica por turno.
   No tienen botones de descarga: solo Control Escolar descarga (Excel y PDF). */
let chartsCmp = [], _firmaCmp = '';
function renderComparativas() {
 const bloque = $('#bloque-comparativas');
 if (bloque.hasClass('d-none') || !window.Chart || !rolActivo || rolActivo === 'control') return;
 const periodo = $('#sel-periodo-cmp').val() || 'hoy', ref = $('#fecha-cmp').val() || hoy(), dias = diasDePeriodo(periodo, ref), tp = tituloPeriodo(periodo, ref);
 const items = [];   // {col, cfg}
 if (rolActivo === 'orientador') {
  const mios = !orientadorActivo ? [] : Object.entries(db.horarios).filter(([k, v]) => v.orientadorId === orientadorActivo.id).map(([k]) => parseClave(k))
   .sort((a, b) => (a.turno === b.turno ? 0 : (a.turno === 'Matutino' ? -1 : 1)) || a.grado - b.grado || a.grupo - b.grupo);
  $('#titulo-comparativas').text('Comparativa de mis grupos (porcentajes)');
  mios.forEach(c => items.push({col:'col-md-6', cfg: cfgGraficaGrupo(c.grado, statsGrupo(c.turno, c.grado, c.grupo, dias))}));
  $('#subtitulo-comparativas').text(mios.length ? 'Solo visualización · ' + tp : 'Aún no tienes un grupo asignado. Solicita a Control Escolar que te asigne uno.');
 } else {
  $('#titulo-comparativas').text('Comparativa general de todos los grupos (porcentajes)');
  ['Matutino', 'Vespertino'].forEach(turno => {
   const lista = [];
   [1,2,3].forEach(gr => [1,2,3,4].forEach(gp => { const g = statsGrupo(turno, gr, gp, dias); if (g.alumnos) lista.push(g); }));
   if (lista.length) items.push({col:'col-12', cfg: cfgGraficaGruposTurno(lista, 'Todos los grupos (%) - Turno ' + turno + ' - ' + tp)});
  });
  $('#subtitulo-comparativas').text(items.length ? 'Solo visualización · ' + tp : 'Todavía no hay listas de alumnos cargadas.');
 }
 // Si nada cambió desde la última vez no se vuelve a dibujar (esta función corre en cada actualización de datos)
 const firma = JSON.stringify([rolActivo, items.map(i => [i.cfg.data, i.cfg.options.plugins.title.text])]);
 if (firma === _firmaCmp && chartsCmp.length === items.length) return;
 _firmaCmp = firma;
 chartsCmp.forEach(c => { try { c.destroy(); } catch (e) {} }); chartsCmp = [];
 $('#contenedor-comparativas').html(items.map((it, i) => '<div class="' + it.col + '"><div class="border rounded-3 p-2 bg-white"><canvas id="cmp-' + i + '"></canvas></div></div>').join(''));
 items.forEach((it, i) => { const cv = document.getElementById('cmp-' + i); if (cv) chartsCmp.push(new Chart(cv, it.cfg)); });
}
/* Excel con la tabla Y las gráficas (imágenes) debajo. imagenes = lista de {img, ancho, alto} */
async function descargarExcelConGraficas(nombre, titulo, filas, imagenes) {
 if (!filas.length) { alert('No hay datos para descargar.'); return; }
 if (!libsOk('ExcelJS')) return;
 const wb = new ExcelJS.Workbook();
 const ws = wb.addWorksheet('Reporte');
 const claves = Object.keys(filas[0]);
 ws.addRow([titulo]);
 ws.getRow(1).font = {bold:true, size:14, color:{argb:'FF800020'}};
 ws.addRow([]);
 const enc = ws.addRow(claves);
 enc.eachCell(c => { c.font = {bold:true, color:{argb:'FFFFFFFF'}}; c.fill = {type:'pattern', pattern:'solid', fgColor:{argb:'FF800020'}}; c.alignment = {horizontal:'center'}; });
 filas.forEach(o => ws.addRow(claves.map(k => o[k])));
 claves.forEach((k, i) => {
 const largo = Math.max(String(k).length, ...filas.map(o => String(o[k] == null ? '' : o[k]).length));
 ws.getColumn(i + 1).width = Math.min(Math.max(largo + 3, 12), 40);
 });
 let fila = ws.rowCount + 1;   // fila (la primera es la 0) donde empieza la primera gráfica, con una fila en blanco de separación
 imagenes.forEach(im => {
 const idImg = wb.addImage({base64: im.img, extension: 'png'});
 const W = 640, H = Math.round(W * im.alto / im.ancho);
 ws.addImage(idImg, {tl: {col: 0, row: fila}, ext: {width: W, height: H}});
 fila += Math.ceil(H / 20) + 1;
 });
 const buf = await wb.xlsx.writeBuffer();
 const blob = new Blob([buf], {type:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'});
 const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nombre + '.xlsx';
 document.body.appendChild(a); a.click();
 setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
}
async function descargarGraficas(formato) {
 if (!['control', 'director', 'subdirector'].includes(rolActivo)) return;   // Control Escolar descarga siempre; Director y Subdirector solo si Control Escolar les dio autorización (permisoPermite)
 if (!permisoPermite()) return;
 try {
 if (gradoSeleccionado) { if (formato === 'PDF') descargarComparativaGradoPDF(gradoSeleccionado); else await descargarComparativaGradoExcel(gradoSeleccionado); return; }
 const periodo = $('#sel-periodo-stats').val() || 'hoy';
 const s = statsGrados(periodo);
 const tp = 'Turno ' + turnoActivo + ' - ' + tituloPeriodo(periodo, refStats());
 if (formato === 'Excel') {
 if (!libsOk('Chart')) return;
 const filas = s.map(x => ({Grado:x.Grado, Alumnos:x.Alumnos, Asistencias:x.Asistencias, '% Asistencias':x['% Asistencias'], 'Retardo entrada':x['Retardo entrada'], '% Retardo entrada':x['% Retardo entrada'], 'Retardo salida':x['Retardo salida'], '% Retardo salida':x['% Retardo salida']}));
 const im = imagenDeGrafica(cfgGraficaGeneral(s, 'Estadísticas de asistencia (%) - ' + tp), 800, 420);
 await descargarExcelConGraficas('estadisticas_' + hoy(), 'Estadísticas de asistencia (%) - ' + tp, filas, [im]);
 return;
 }
 if (!libsOk('jspdf')) return;
 const d = new window.jspdf.jsPDF();
 d.setFontSize(14); d.text('Estadísticas de asistencia - ' + tp, 14, 15);
 let startY = 22;
 const canvas = document.getElementById('grafica-asistencias');
 if (canvas && chartAsistencias && canvas.width > 0 && canvas.height > 0) {
 const img = canvas.toDataURL('image/png', 1.0);
 const ratio = canvas.height / canvas.width, imgW = 180, imgH = Math.round(imgW * ratio);
 d.addImage(img, 'PNG', 14, 22, imgW, imgH);
 startY = 22 + imgH + 8;
 }
 const k = ['Grado','Alumnos','Asistencias','% Asistencias','Retardo entrada','% Retardo entrada','Retardo salida','% Retardo salida'];
 d.autoTable({head:[k], body: s.map(o => k.map(x => o[x])), startY: startY, styles:{fontSize:8}, headStyles:{fillColor:[128,0,32]}});
 d.save('estadisticas_' + hoy() + '.pdf');
 } catch (e) { console.error(e); alert('No se pudo generar el archivo: ' + (e && e.message ? e.message : e)); }
}
/* Tabla de la comparativa de un grado (las mismas columnas en el Excel y en el PDF) */
function filasComparativaGrado(grado, datos) {
 return datos.map(g => ({Grupo: nomGrado[grado] + ' ' + g.grupo, Turno: g.turno, 'Orientador(a)': g.orientador, Alumnos: g.alumnos, Asistencias: g.asistencias, '% Asistencias': g.pAs, 'Retardo entrada': g.retardosEntrada, '% Retardo entrada': g.pRe, 'Retardo salida': g.retardosSalida, '% Retardo salida': g.pRs}));
}
function descargarComparativaGradoPDF(grado) {
 if (!libsOk('Chart')) return;
 const periodo = $('#sel-periodo-stats').val() || 'hoy';
 const datos = statsPorGrupo(grado, periodo);
 const tp = 'Turno ' + turnoActivo + ' - ' + tituloPeriodo(periodo, refStats());
 if (!libsOk('jspdf')) return;
 const d = new window.jspdf.jsPDF();
 d.setFontSize(14); d.text('Comparativa de asistencia - ' + nomGrado[grado] + ' grado - ' + tp, 14, 15);
 // 1) La misma tabla que lleva el Excel
 const filas = filasComparativaGrado(grado, datos), k = Object.keys(filas[0] || {});
 d.autoTable({head:[k], body: filas.map(o => k.map(x => o[x])), startY: 20, styles:{fontSize:8}, headStyles:{fillColor:[128,0,32]}});
 // 2) Una gráfica por grupo, debajo de la tabla (salta de hoja cuando ya no caben)
 let y = d.lastAutoTable.finalY + 8;
 datos.forEach(g => {
 const im = imagenDeGrafica(cfgGraficaGrupo(grado, g), 700, 380);
 const imgW = 180, imgH = Math.round(imgW * im.alto / im.ancho);
 if (y + imgH > 285) { d.addPage(); y = 15; }
 d.addImage(im.img, 'PNG', 14, y, imgW, imgH);
 y += imgH + 8;
 });
 d.save('comparativa_' + nomGrado[grado] + '_grado_' + hoy() + '.pdf');
}
async function descargarComparativaGradoExcel(grado) {
 if (!libsOk('Chart')) return;
 const periodo = $('#sel-periodo-stats').val() || 'hoy';
 const tp = 'Turno ' + turnoActivo + ' - ' + tituloPeriodo(periodo, refStats());
 const datos = statsPorGrupo(grado, periodo);
 const filas = filasComparativaGrado(grado, datos);
 const imagenes = datos.map(g => imagenDeGrafica(cfgGraficaGrupo(grado, g), 700, 380));
 await descargarExcelConGraficas('comparativa_' + nomGrado[grado] + '_grado_' + hoy(), 'Comparativa - ' + nomGrado[grado] + ' grado - ' + tp, filas, imagenes);
}
/* ============ PLANTILLAS OFICIALES EN WORD (frente y reverso, por turno) ============
 Las plantillas son archivos de Word (.docx) o PDF. El sistema los lee (public/vendor/sica-docx.js), los acomoda
 y escribe encima nombre, CURP, grado, grupo, turno y el QR de cada alumno, todo con la misma letra y tamaño.
 Cada plantilla se busca en este orden:
   1) la que Control Escolar subió desde el bloque "Plantilla Oficial de Credenciales" (queda en la base de datos)
   2) el archivo original de public/plantillas (FrenteMatutino.docx, FrenteVespertino.docx, Reverso.docx) */
const ARCHIVOS_PLANTILLA = {
 Matutino:   {frente: 'FrenteMatutino.docx',   reverso: 'Reverso.docx'},
 Vespertino: {frente: 'FrenteVespertino.docx', reverso: 'Reverso.docx'}
};
const BASE_PLANTILLAS = "{{ asset('plantillas') }}/";
let plantillasPedidas = false;
const errorPlantilla = {};   // 'Matutino-frente' -> texto del problema, si lo hay
const origenPlantilla = {};  // 'Matutino-frente' -> 'servidor' (la que subió Control Escolar) | 'original' (el Word de public/plantillas)
const existeOriginal = {};   // 'FrenteMatutino.docx' -> true/false (false = ya se eliminó para siempre)
try { localStorage.removeItem('sica_epo6_plantilla_oficial'); } catch (e) {}   // ya no se guardan imágenes de plantilla en el navegador
/* Lee y analiza un Word/PDF de plantilla UNA sola vez (por cada dirección url). Se usa al iniciar y también por adelantado en la pantalla de inicio de sesión. */
const _plantillasLeidas = {};
const _plantillasFirma = {};   // url -> {firma, modelo}: si el archivo no cambió, no se vuelve a analizar (analizar un Word es lo más lento)
function firmaBuffer(buf) {
 const u = new Uint8Array(buf); let h = 2166136261;
 for (let i = 0; i < u.length; i++) { h ^= u[i]; h = Math.imul(h, 16777619); }
 return u.length + ':' + (h >>> 0);
}
function leerPlantilla(url, forzar) {
 if (!forzar && _plantillasLeidas[url]) return _plantillasLeidas[url];
 return _plantillasLeidas[url] = fetch(url, {credentials: 'same-origin', cache: 'no-cache'})   // no-cache: revisa si hay cambios (304) en vez de bajar el archivo otra vez
  .then(r => r.ok ? r.arrayBuffer() : Promise.reject('no-esta'))
  .then(buf => {
   const firma = firmaBuffer(buf), previa = _plantillasFirma[url];
   if (previa && previa.firma === firma) return previa.modelo;   // mismo archivo: se reutiliza lo ya analizado (y su dibujo)
   const esPdf = new Uint8Array(buf, 0, 5).join() === '37,80,68,70,45';   // "%PDF-": el lector de PDF puede tardar en cargar
   return (esPdf ? (window.SICA_LIBS_LISTAS || Promise.resolve()) : Promise.resolve()).then(() => SicaDocx.cargar(buf))
    .then(m => { _plantillasFirma[url] = {firma: firma, modelo: m}; return m; });
  }).catch(e => { delete _plantillasLeidas[url]; delete _plantillasFirma[url]; throw e; });
}
/* Deja listos (ya leídos) los Word originales mientras la persona escribe su contraseña: al entrar, las plantillas aparecen al instante. */
let _tsPrecalentado = 0;   // cuándo se leyeron por adelantado (si pasó mucho rato se vuelven a revisar al entrar)
function precalentarPlantillas() {
 if (!window.SICA_DOCX_LISTO) return;
 window.SICA_DOCX_LISTO.then(() => {
  if (!window.SicaDocx) return;
  _tsPrecalentado = Date.now();
  const urls = {};
  // Las que subió Control Escolar (servidor, ruta pública) y los Word originales: al iniciar sesión ya están leídas
  Object.keys(ARCHIVOS_PLANTILLA).forEach(t => ['frente', 'reverso'].forEach(l => {
   urls['/plantilla-oficial/' + t + '/' + l] = 1;
   urls[BASE_PLANTILLAS + ARCHIVOS_PLANTILLA[t][l]] = 1;
  }));
  Object.keys(urls).forEach(u => leerPlantilla(u, true).catch(() => {}));
 });
}
function cargarPlantillasDefault(revalidar) {
 revisarOriginales();
 cargarListaPlantillas();
 const hecho = (turno, lado, modelo, error, origen) => {
  plantillasDefault[turno][lado] = modelo;
  if (modelo && origen) origenPlantilla[turno + '-' + lado] = origen; else delete origenPlantilla[turno + '-' + lado];
  if (error) errorPlantilla[turno + '-' + lado] = error; else delete errorPlantilla[turno + '-' + lado];
  refrescarPreviewPlantillaOficial();
  if (idEditando) actualizarVistaPreviaCredencial();
 };
 // Se esperan solo las librerías de Word (no Excel/PDF/gráficas). El mismo archivo (p. ej. Reverso.docx, igual en los dos turnos) se lee UNA sola vez.
 const leer = leerPlantilla;
 return (window.SICA_DOCX_LISTO || window.SICA_LIBS_LISTAS || Promise.resolve()).then(() => {
  if (!window.SicaDocx) { Object.keys(plantillasDefault).forEach(t => ['frente','reverso'].forEach(l => hecho(t, l, null, 'No se pudo cargar el lector de plantillas. Revisa tu internet y recarga la página.'))); return; }
  // el turno que se está viendo primero
  const turnos = Object.keys(ARCHIVOS_PLANTILLA).sort((a, b) => (b === turnoCred) - (a === turnoCred));
  return Promise.all(turnos.reduce((acc, turno) => acc.concat(['frente','reverso'].map(lado => {
   const urlServidor = '/plantilla-oficial/' + turno + '/' + lado, urlOriginal = BASE_PLANTILLAS + ARCHIVOS_PLANTILLA[turno][lado];
   // Se piden las dos a la vez (antes la del servidor fallaba con 404 y apenas entonces se pedía la original)
   // Si ya se leyó por adelantado hace menos de 1 minuto se usa esa lectura (instantáneo); si no, se vuelve a revisar con el servidor
   const pServ = leer(urlServidor, revalidar || !_tsPrecalentado || Date.now() - _tsPrecalentado > 60000).then(m => ({m}), e => ({e}));
   const pOrig = leer(urlOriginal).then(m => ({m}), e => ({e}));
   pServ.then(rs => rs.m ? hecho(turno, lado, rs.m, null, 'servidor') : pOrig.then(ro => {
    if (ro.m) return hecho(turno, lado, ro.m, null, 'original');
    const malo = [rs.e, ro.e].find(e => e && e !== 'no-esta');
    hecho(turno, lado, null, malo ? 'No se pudo leer el archivo de la plantilla: ' + (malo.message || malo) : 'Todavía no hay plantilla para este turno. Elige tu archivo (Word o PDF) y pulsa "Actualizar".');
   }));
  })), []));
 });
}
/* Devuelve la plantilla (ya leída) del turno y lado indicados, o null si aún no carga. */
function plantillaDe(turno, lado) {
 const t = plantillasDefault[turno || 'Matutino'];
 return (t && t[lado]) || null;
}
/* Falta algo en la plantilla del frente? (cuadro QR o etiquetas) -> lista de textos */
function problemasFrente(m) {
 const faltan = [];
 if (!m.qr) faltan.push('el cuadro con el texto "QR"');
 ['nombre','curp','grado','grupo','turno'].forEach(k => { if (!m.campos[k]) faltan.push('la etiqueta ' + (k === 'nombre' ? 'NOMBRE DEL ESTUDIANTE:' : k.toUpperCase() + ':')); });
 return faltan;
}
/* Copia de la vista previa de cada plantilla (imagen chica) guardada en este equipo: al entrar se pinta AL INSTANTE, sin esperar a
   bajar y leer el Word; cuando la plantilla real termina de leerse se redibuja encima (y la copia se actualiza si cambió). */
const clavePrevCache = (t, l) => 'sica_prev_' + t + '_' + l;
function leerPrevCache(t, l) { try { return localStorage.getItem(clavePrevCache(t, l)); } catch (e) { return null; } }
function guardarPrevCache(cv, t, l) {
 try { localStorage.setItem(clavePrevCache(t, l), cv.toDataURL('image/jpeg', 0.8)); } catch (e) {}
}
function borrarPrevCache(t, l) { try { localStorage.removeItem(clavePrevCache(t, l)); } catch (e) {} }
function pintarPrevCache(cv, url) {
 if (cv._sicaCacheUrl === url) { $(cv).show(); igualarAlturaPreviews(); return; }
 const im = new Image();
 im.onload = () => {
  if (cv._sicaModelo) return;   // ya se dibujó la plantilla real: la copia no la pisa
  cv.width = im.naturalWidth; cv.height = im.naturalHeight;
  cv.getContext('2d').drawImage(im, 0, 0);
  cv._sicaCacheUrl = url;
  $(cv).show(); igualarAlturaPreviews();
 };
 im.src = url;
}
function refrescarPreviewPlantillaOficial(dibujarOculto) {
 const t = turnoCred || 'Matutino';
 $('#turno-plantilla-actual').text(t);
 ['frente','reverso'].forEach(l => {
  const cv = document.getElementById('prev-plantilla-oficial-' + l);
  if (!cv) return;
  if (cv._hojeando) return;   // se está viendo otra plantilla de la lista: no se pisa hasta que se aplique o se vuelva a la que está en uso
  const m = plantillasDefault[t] && plantillasDefault[t][l];
  const msg = $('#msg-prev-plantilla-' + l);
  if (m && window.SicaDocx) {
   if ($('#panel-alumno').hasClass('d-none') && !dibujarOculto) return;   // oculto: se dibuja por adelantado en segundo plano (prepararPanelesOcultos)
   if (cv._sicaModelo !== m) { SicaDocx.dibujar(cv, m, null, {ancho: 900}); cv._sicaModelo = m; cv._sicaCacheUrl = null; guardarPrevCache(cv, t, l); }   // ya dibujada: no se repite; se guarda la copia para la próxima vez
   $(cv).show();
   const falta = l === 'frente' ? problemasFrente(m) : [];
   msg.toggleClass('text-danger', falta.length > 0).toggleClass('text-muted', !falta.length)
    .text(falta.length ? 'A esta plantilla le falta: ' + falta.join(', ') + '.' : '');
  } else {
   const copia = errorPlantilla[t + '-' + l] ? null : leerPrevCache(t, l);
   if (errorPlantilla[t + '-' + l]) borrarPrevCache(t, l);   // la plantilla ya no existe o no se pudo leer: la copia vieja no se muestra
   if (copia) { pintarPrevCache(cv, copia); msg.removeClass('text-danger').addClass('text-muted').text(''); }
   else { $(cv).hide(); msg.removeClass('text-danger').addClass('text-muted').text(errorPlantilla[t + '-' + l] || 'Cargando plantilla…'); }
  }
 });
 igualarAlturaPreviews();
 actualizarBotonesPlantilla();
}
/* Frente y reverso se ven con EXACTAMENTE la misma altura (el reverso es un poco más ancho que el frente,
   por eso antes se veía más bajito). La altura se limita al ancho de la columna para que nunca se corte. */
function igualarAlturaPreviews() {
 const cvs = ['frente', 'reverso'].map(l => document.getElementById('prev-plantilla-oficial-' + l)).filter(c => c && c.style.display !== 'none' && c.width && c.height);
 if (!cvs.length) return;
 const maxAsp = Math.max.apply(null, cvs.map(c => c.width / c.height));
 const colW = Math.min.apply(null, cvs.map(c => c.parentElement.clientWidth));   // 0 si el panel aún está oculto
 const h = Math.floor(Math.min(250, colW > 0 ? (colW - 2) / maxAsp : 250));
 cvs.forEach(c => { c.style.height = h + 'px'; c.style.width = Math.round(h * c.width / c.height) + 'px'; });
}
window.addEventListener('resize', igualarAlturaPreviews);
/* ¿Siguen existiendo los Word originales de public/plantillas? (se pueden eliminar para siempre) */
function revisarOriginales() {
 if (rolActivo !== 'control') return Promise.resolve();
 // Lo dice el servidor: la eliminación de la plantilla original se guarda en la base de datos (no en archivos), así dura para siempre
 return fetch('/api/sica/plantilla-oficial/lista', {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
  .then(r => r.ok ? r.json() : null)
  .then(d => { if (d && d.plantillas) d.plantillas.forEach(p => { existeOriginal[ARCHIVOS_PLANTILLA[p.turno][p.lado]] = p.hayOriginal !== false; }); })
  .catch(() => {})                         // sin internet: no se sabe, se deja como estaba
  .then(actualizarBotonesPlantilla);
}
/* Plantillas de cada lado: la original y las que se subieron (nombre y fecha). Se elige una para verla y se pulsa «Usar» para aplicarla. */
let libPlantillas = {};   // 'Turno-lado' -> {activa: null (original) | 'actual' | id, items: [{id, nombre, fecha}], hayOriginal}
function cargarListaPlantillas() {
 if (rolActivo !== 'control') return Promise.resolve();
 return fetch('/api/sica/plantilla-oficial/lista', {headers: {'Accept': 'application/json'}})
  .then(r => r.ok ? r.json() : null)
  .then(d => {
   if (!d || !d.plantillas) return;
   libPlantillas = {};
   d.plantillas.forEach(p => { libPlantillas[p.turno + '-' + p.lado] = p; });
   pintarListasPlantilla();
  }).catch(() => {});   // sin conexión: se deja la lista como estaba
}
const fechaCorta = iso => { try { return new Date(iso).toLocaleString('es-MX', {day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'}); } catch (e) { return ''; } };
/* Lados (frente / reverso) del turno cuya plantilla anterior se puede eliminar: ya hay una nueva en uso y el Word anterior todavía existe */
const ladosAnteriores = t => ['frente', 'reverso'].filter(l => origenPlantilla[t + '-' + l] === 'servidor' && existeOriginal[ARCHIVOS_PLANTILLA[t][l]] !== false);
function actualizarBotonesPlantilla() {
 const t = turnoCred || 'Matutino', lados = ['frente', 'reverso'];
 const hayOriginal = lados.some(l => existeOriginal[ARCHIVOS_PLANTILLA[t][l]] !== false);
 $('#btn-restaurar-plantilla').prop('disabled', !hayOriginal)
  .attr('title', hayOriginal ? '' : 'La plantilla original ya fue eliminada, no se puede restaurar.');
 pintarListasPlantilla();
}
/* Las dos listas (frente y reverso): original + plantillas subidas; la que está en uso lleva «· en uso» */
function pintarListasPlantilla() {
 const t = turnoCred || 'Matutino';
 ['frente', 'reverso'].forEach(l => {
  const sel = $('#sel-plantilla-' + l);
  if (!sel.length) return;
  const el = sel[0], d = libPlantillas[t + '-' + l], orig = ARCHIVOS_PLANTILLA[t][l];
  const hayOrig = existeOriginal[orig] !== false;
  const activa = d ? d.activa : (origenPlantilla[t + '-' + l] === 'servidor' ? 'actual' : null);   // null = la original
  const enUso = activa === null ? 'original' : activa;
  if (el._turno !== t) { el._turno = t; el._hojeando = false; }   // al cambiar de turno se empieza de nuevo
  const op = (v, txt) => '<option value="' + esc(v) + '">' + esc(txt) + '</option>';
  let h = '';
  if (hayOrig) h += op('original', 'Original (' + orig + ')' + (enUso === 'original' ? ' · en uso' : ''));
  ((d && d.items) || []).slice().reverse().forEach(p => {
   h += op(p.id, (p.nombre || 'archivo sin nombre') + (p.fecha ? ' (' + fechaCorta(p.fecha) + ')' : '') + (enUso === p.id ? ' · en uso' : ''));
  });
  if (!h) h = op('', 'No hay plantillas');
  const previa = sel.val();
  if (el._htmlOpc !== h) { el._htmlOpc = h; sel.html(h); }   // solo si cambió: así la lista abierta no se cierra sola
  const conservar = el._hojeando && sel.find('option[value="' + previa + '"]').length;
  sel.val(conservar ? previa : (sel.find('option[value="' + enUso + '"]').length ? enUso : sel.find('option:first').val()));
  el._enUso = enUso;
  const elegido = sel.val();
  if (!conservar) el._hojeando = false;
  $('#btn-usar-' + l).prop('disabled', !elegido || elegido === enUso);
  // La original solo se elimina cuando ya hay una nueva en uso; las subidas siempre (si hay a qué volver)
  $('#btn-del-' + l).prop('disabled', !elegido || (elegido === 'original' && !ladosAnteriores(t).includes(l)));
 });
}
/* Al elegir en la lista: vista previa de esa plantilla (todavía no se aplica) */
function verPlantillaSeleccionada(l) {
 const t = turnoCred || 'Matutino', sel = $('#sel-plantilla-' + l), el = sel[0], v = sel.val();
 const cv = document.getElementById('prev-plantilla-oficial-' + l), msg = $('#msg-prev-plantilla-' + l);
 if (!el || !cv) return;
 el._hojeando = v !== el._enUso; cv._hojeando = el._hojeando;
 pintarListasPlantilla();
 if (!el._hojeando) { cv._sicaModelo = null; refrescarPreviewPlantillaOficial(true); return; }   // volvió a la que está en uso
 const url = v === 'original' ? BASE_PLANTILLAS + ARCHIVOS_PLANTILLA[t][l] : '/api/sica/plantilla-oficial/' + t + '/' + l + '/lib/' + v;
 const pedido = cv._pedido = (cv._pedido || 0) + 1;
 msg.removeClass('text-danger').addClass('text-muted').text('Cargando vista previa…');
 (window.SICA_DOCX_LISTO || window.SICA_LIBS_LISTAS || Promise.resolve()).then(() => leerPlantilla(url)).then(m => {
  if (cv._pedido !== pedido) return;   // ya eligió otra
  SicaDocx.dibujar(cv, m, null, {ancho: 900}); cv._sicaModelo = m; cv._sicaCacheUrl = null;
  $(cv).show(); igualarAlturaPreviews();
  msg.text('Vista previa: todavía no se usa. Pulsa «Usar» para aplicarla a las credenciales.');
 }).catch(() => { if (cv._pedido === pedido) msg.removeClass('text-muted').addClass('text-danger').text('No se pudo abrir esa plantilla.'); });
}
/* Aplica la plantilla elegida (queda en uso en todos los equipos) */
function usarPlantillaSeleccionada(l) {
 if (rolActivo !== 'control') return;
 const t = turnoCred || 'Matutino', sel = $('#sel-plantilla-' + l), el = sel[0], id = sel.val(), caja = $('#resumen-plantilla-oficial');
 if (!id || id === el._enUso) return;
 const cab = {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''};
 caja.removeClass('text-success text-danger').addClass('text-muted').text('Aplicando la plantilla…');
 _ignorarPlantillasHasta = Date.now() + 2500;   // este equipo ya se actualiza solo
 fetch('/api/sica/plantilla-oficial/' + t + '/' + l + '/usar', {method: 'POST', headers: cab, body: JSON.stringify({id: id})})
  .then(r => r.json().catch(() => ({})).then(d => ({ok: r.ok && d.ok === true, mensaje: d.mensaje || d.message || ('error ' + r.status)})))
  .catch(() => ({ok: false, mensaje: 'No hubo conexión con el servidor.'}))
  .then(res => {
   if (!res.ok) { caja.removeClass('text-muted text-success').addClass('text-danger').text(res.mensaje); alert(res.mensaje); return; }
   const cv = document.getElementById('prev-plantilla-oficial-' + l);
   el._hojeando = false; if (cv) { cv._hojeando = false; cv._sicaModelo = null; }
   plantillasDefault[t][l] = null; delete origenPlantilla[t + '-' + l]; delete errorPlantilla[t + '-' + l];
   cargarPlantillasDefault(true);   // vuelve a leer lo que quedó en uso y actualiza la lista
   caja.removeClass('text-muted text-danger').addClass('text-success').text('Listo: ahora se usa la plantilla elegida (' + l + ', turno ' + t + ').');
  });
}
/* Elimina la plantilla elegida: una subida se quita de la lista (si estaba en uso, vuelve la original); la original solo si ya hay otra en uso */
function eliminarPlantillaSeleccionada(l) {
 if (rolActivo !== 'control') return;
 const t = turnoCred || 'Matutino', sel = $('#sel-plantilla-' + l), el = sel[0], id = sel.val(), caja = $('#resumen-plantilla-oficial');
 if (!id) return;
 if (id === 'original') { eliminarPlantillaAnterior(l); return; }
 const d = libPlantillas[t + '-' + l] || {items: []}, p = d.items.find(x => x.id === id), enUso = id === el._enUso;
 if (enUso && d.hayOriginal === false) { alert('No se puede eliminar la plantilla que está en uso: no hay otra a la que volver. Sube o elige otra primero.'); return; }
 if (!confirm('¿Eliminar la plantilla ' + (p && p.nombre ? '«' + p.nombre + '»' : 'elegida') + ' (' + l + ', turno ' + t + ')?' + (enUso ? '\n\nEs la que está en uso: se volverá a usar la original.' : '') + '\nEsta acción no se puede deshacer.')) return;
 const cab = {'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''};
 caja.removeClass('text-success text-danger').addClass('text-muted').text('Eliminando…');
 _ignorarPlantillasHasta = Date.now() + 2500;
 fetch('/api/sica/plantilla-oficial/' + t + '/' + l + '/lib/' + id, {method: 'DELETE', headers: cab})
  .then(r => r.json().catch(() => ({})).then(x => ({ok: r.ok && x.ok === true, mensaje: x.mensaje || x.message || ('error ' + r.status)})))
  .catch(() => ({ok: false, mensaje: 'No hubo conexión con el servidor.'}))
  .then(res => {
   if (!res.ok) { caja.removeClass('text-muted text-success').addClass('text-danger').text(res.mensaje); alert(res.mensaje); return; }
   const cv = document.getElementById('prev-plantilla-oficial-' + l);
   el._hojeando = false; if (cv) { cv._hojeando = false; cv._sicaModelo = null; }
   if (enUso) { plantillasDefault[t][l] = null; delete origenPlantilla[t + '-' + l]; }
   cargarPlantillasDefault(true);
   caja.removeClass('text-muted text-danger').addClass('text-success').text('Listo: se eliminó la plantilla' + (enUso ? ' y se volvió a la original.' : '.'));
  });
}
/* ============ PLANTILLA OFICIAL EDITABLE (solo Control Escolar) ============
 Sube un Word (.docx) o un PDF nuevo para el turno elegido: se lee aquí mismo (vista previa y PDF al instante)
 y se guarda en el servidor (ControlEscolarController@plantillaOficial) para todos los equipos. */
function subirPlantillaOficial(lado) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede cambiar la plantilla oficial.'); return; }
 const turno = turnoSesion || turnoCred || 'Matutino';
 const f = $('#input-plantilla-oficial-' + lado)[0].files[0];
 if (!f) { alert('Primero elige tu archivo (Word o PDF) y luego pulsa "Actualizar".'); return; }
 const esPDF = /\.pdf$/i.test(f.name), esDocx = /\.docx$/i.test(f.name);
 if (!esPDF && !esDocx) { alert('Ese archivo no sirve. Usa un Word guardado como .docx (Archivo > Guardar como > Documento de Word) o un PDF (Archivo > Exportar > PDF).'); $('#input-plantilla-oficial-' + lado).val(''); return; }
 if (!libsOk('SicaDocx')) return;
 if (esPDF && !libsOk('pdfjsLib')) return;
 if (!confirm('¿Cambiar la plantilla oficial (' + lado + ') del turno ' + turno + ' por "' + f.name + '"?\nLas credenciales nuevas usarán esta plantilla.')) return;
 const caja = $('#resumen-plantilla-oficial');
 caja.removeClass('text-success text-danger').addClass('text-muted').text('Leyendo tu ' + (esPDF ? 'PDF' : 'Word') + '…');
 let envio = f;   // lo que realmente se sube: el Word ya con sus imágenes reducidas (así lo que ves es lo que se guarda)
 // 1) Se revisa que sea de verdad un Word o un PDF y que no esté dañado; 2) se reduce su peso; 3) se lee y se sube
 const validar = window.SicaCompresion ? SicaCompresion.validar(f, ['docx', 'pdf']) : Promise.resolve(null);
 const preparar = validar.then(problema => {
  if (problema) { const err = new Error(problema); err.esValidacion = true; throw err; }
  return window.SicaCompresion ? SicaCompresion.comprimirArchivo(f, t => caja.text(t)).catch(() => f) : f;
 });
 preparar.then(g => {
  envio = g;
  if (g.size > 20 * 1048576) throw new Error('El archivo pesa ' + (g.size / 1048576).toFixed(1) + ' MB incluso después de reducirlo y el máximo es 20 MB. Si es un Word, quítale imágenes; si es un PDF, expórtalo con menor calidad de imagen.');
  if (g !== f) caja.text('Peso reducido de ' + SicaCompresion.pesoLegible(f.size) + ' a ' + SicaCompresion.pesoLegible(g.size) + '. Leyendo…');
  return g.arrayBuffer();
 }).then(buf => SicaDocx.cargar(buf)).then(m => {
  if (lado === 'frente') {
   const falta = problemasFrente(m);
   if (falta.length && !confirm('En este archivo no encontré ' + falta.join(', ') + '. Sin eso, los datos del alumno no quedarían bien en la credencial.\n\n¿Subirlo de todos modos?')) { caja.text(''); return; }
  }
  const turnos = (lado === 'reverso' && !turnoSesion && $('#plantilla-ambos-turnos').is(':checked')) ? ['Matutino', 'Vespertino'] : [turno];   // con turnoSesion (Encargado de un turno) solo se sube a su turno
  turnos.forEach(t => { plantillasDefault[t][lado] = m; delete errorPlantilla[t + '-' + lado]; });   // se usa de inmediato
  refrescarPreviewPlantillaOficial();
  if (idEditando) actualizarVistaPreviaCredencial();
  caja.removeClass('text-success text-danger').addClass('text-muted').text('Guardando en el servidor…');
  // La subida va en cola y se reintenta si falla la red o el servidor
  const subir = t => () => {
   const fd = new FormData();
   fd.append('archivo', envio, envio.name);
   fd.append('turno', t);
   return fetchT('/api/sica/plantilla-oficial/' + lado, {
    method: 'POST',
    headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''},
    body: fd
   }, 90000).then(r => r.ok ? r.json() : r.json().catch(() => ({})).then(d => {
    const err = new Error((d && (d.message || d.mensaje)) || ('error ' + r.status));
    err.noReintentar = r.status >= 400 && r.status < 500 && r.status !== 408 && r.status !== 429 && r.status !== 419;   // el servidor rechazó el archivo: repetir no sirve
    throw err;
   }));
  };
  // Reverso para los dos turnos: el archivo se sube UNA sola vez ("Ambos") y el servidor lo guarda en los dos (antes se subía dos veces)
  return SicaCompresion.cola([subir(turnos.length > 1 ? 'Ambos' : turnos[0])], {reintentos: 2}).then(res => {
   const fallo = res.find(x => !x.ok);
   if (fallo) throw fallo.error;
  }).then(() => {
   _ignorarPlantillasHasta = Date.now() + 2500;   // el aviso de cambio de esta misma subida no hace falta: ya se ve en este equipo
   turnos.forEach(t => { origenPlantilla[t + '-' + lado] = 'servidor'; });
   actualizarBotonesPlantilla();
   cargarListaPlantillas();   // la lista de abajo muestra el archivo recién subido
   alert('¡Listo! La plantilla ' + turnos.join(' y ') + ' (' + lado + ') ya se actualizó. Las credenciales de ' + (turnos.length > 1 ? 'los dos turnos' : 'ese turno') + ' se hacen con este diseño.');
   caja.removeClass('text-muted text-danger').addClass('text-success')
    .text('¡Listo! La plantilla ' + turnos.join(' y ') + ' (' + lado + ') ya se actualizó. Las credenciales de ' + (turnos.length > 1 ? 'los dos turnos' : 'ese turno') + ' se hacen con este diseño.');
  }, e => {
   alert('La plantilla se cambió solo en este navegador; el servidor no la guardó (' + (e && e.message ? e.message : e) + '). Intenta de nuevo.');
   caja.removeClass('text-muted text-success').addClass('text-danger')
    .text('La plantilla se cambió solo en este navegador; el servidor no la guardó (' + (e && e.message ? e.message : e) + '). Intenta de nuevo.');
  });
 }).catch(e => {
  const msg = e && e.message ? e.message : e;
  caja.removeClass('text-muted text-success').addClass('text-danger').text(e && e.esValidacion ? msg : 'No se pudo leer ese archivo: ' + msg);
  alert(e && e.esValidacion ? msg : 'No se pudo leer ese archivo: ' + msg);
 }).then(() => $('#input-plantilla-oficial-' + lado).val(''));
}
function restaurarPlantillaOficial() {
 if (rolActivo !== 'control') return;
 const t = turnoCred || 'Matutino';
 // Solo se restaura lo que todavía tiene su Word original (si ya se eliminó para siempre, no hay a qué volver)
 const lados = ['frente', 'reverso'].filter(l => existeOriginal[ARCHIVOS_PLANTILLA[t][l]] !== false);
 if (!lados.length) { alert('La plantilla original del turno ' + t + ' ya fue eliminada, por eso no se puede restaurar.'); return; }
 if (!confirm('¿Volver a la plantilla original del turno ' + t + '?')) return;
 const cab = {'Accept':'application/json','X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''};
 _ignorarPlantillasHasta = Date.now() + 2500;   // este equipo ya se actualiza solo: no hace falta el aviso de su propio cambio
 Promise.all(lados.map(l => fetch('/api/sica/plantilla-oficial/' + t + '/' + l, {method:'DELETE', headers: cab}).catch(() => {})))
  .then(() => { plantillasDefault[t] = {frente: null, reverso: null}; cargarPlantillasDefault(true); });
 alert('Se restauró la plantilla original del turno ' + t + '.');
 $('#resumen-plantilla-oficial').removeClass('text-danger').addClass('text-success').text('Se restauró la plantilla original del turno ' + t);
}
/* Elimina PARA SIEMPRE la plantilla anterior (el Word original del servidor) del turno elegido.
   Solo se puede cuando ya hay una plantilla nueva en uso; la nueva no se toca. */
function eliminarPlantillaAnterior(ladoElegido) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede eliminar la plantilla anterior.'); return; }
 const t = turnoCred || 'Matutino', caja = $('#resumen-plantilla-oficial');
 const disponibles = ladosAnteriores(t), elegida = ladoElegido || 'todas';
 const lados = elegida === 'todas' ? disponibles : disponibles.filter(l => l === elegida);
 if (disponibles.length && !lados.length) { alert('Selecciona en la lista cuál plantilla anterior quieres eliminar.'); return; }
 if (!lados.length) {
  const hayNueva = ['frente', 'reverso'].some(l => origenPlantilla[t + '-' + l] === 'servidor');
  alert(hayNueva ? 'La plantilla anterior del turno ' + t + ' ya fue eliminada.'
                 : 'Todavía no hay una plantilla nueva en el turno ' + t + '. Primero elige tu archivo nuevo (Word o PDF) y pulsa "Actualizar"; después podrás eliminar la anterior.');
  return;
 }
 const archivos = lados.map(l => ARCHIVOS_PLANTILLA[t][l]).filter((v, i, a) => a.indexOf(v) === i).join(', ');
 if (!confirm('¿Eliminar PERMANENTEMENTE la plantilla anterior del turno ' + t + ' (' + archivos + ')?\n\nLa plantilla nueva que subiste sigue en uso, pero ya no se podrá "Restaurar plantilla original". Esta acción no se puede deshacer.')) return;
 const cab = {'Accept':'application/json','X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''};
 caja.removeClass('text-success text-danger').addClass('text-muted').text('Eliminando la plantilla anterior…');
 Promise.all(lados.map(l => fetch('/api/sica/plantilla-oficial/' + t + '/' + l + '/anterior', {method: 'DELETE', headers: cab})
  .then(r => r.json().catch(() => ({})).then(d => ({ok: r.ok && d.ok === true, mensaje: d.mensaje || d.message || ('error ' + r.status)})))
  .catch(() => ({ok: false, mensaje: 'No hubo conexión con el servidor.'}))
 )).then(res => {
  const mal = res.filter(r => !r.ok);
  // Se marca como eliminado AL INSTANTE lo que el servidor confirmó (antes se volvía a preguntar archivo por archivo y los botones tardaban en cambiar)
  res.forEach((r, i) => { if (r.ok) existeOriginal[ARCHIVOS_PLANTILLA[t][lados[i]]] = false; });
  actualizarBotonesPlantilla();
  revisarOriginales();
  alert(mal.length ? mal.map(r => r.mensaje).filter((v, i, a) => a.indexOf(v) === i).join(' ') : 'Listo: la plantilla anterior del turno ' + t + ' se eliminó para siempre. Sigue en uso la plantilla nueva.');
  if (mal.length) caja.removeClass('text-muted text-success').addClass('text-danger').text(mal.map(r => r.mensaje).filter((v, i, a) => a.indexOf(v) === i).join(' '));
  else caja.removeClass('text-muted text-danger').addClass('text-success').text('Listo: la plantilla anterior del turno ' + t + ' se eliminó para siempre. Sigue en uso la plantilla nueva.');
 });
}
/* ============ PORTAL DEL ALUMNO / CREDENCIALES ============ */
/*
 * ---- Código del QR de la credencial (se calcula a partir de la CURP; igual que en el servidor) ----
 * Se calcula con una fórmula de seguridad (SHA-256 y HMAC) escrita en JavaScript simple: la que trae el navegador es asíncrona y no sirve para dibujar la credencial.
 */
const _K256 = [0x428a2f98,0x71374491,0xb5c0fbcf,0xe9b5dba5,0x3956c25b,0x59f111f1,0x923f82a4,0xab1c5ed5,0xd807aa98,0x12835b01,0x243185be,0x550c7dc3,0x72be5d74,0x80deb1fe,0x9bdc06a7,0xc19bf174,0xe49b69c1,0xefbe4786,0x0fc19dc6,0x240ca1cc,0x2de92c6f,0x4a7484aa,0x5cb0a9dc,0x76f988da,0x983e5152,0xa831c66d,0xb00327c8,0xbf597fc7,0xc6e00bf3,0xd5a79147,0x06ca6351,0x14292967,0x27b70a85,0x2e1b2138,0x4d2c6dfc,0x53380d13,0x650a7354,0x766a0abb,0x81c2c92e,0x92722c85,0xa2bfe8a1,0xa81a664b,0xc24b8b70,0xc76c51a3,0xd192e819,0xd6990624,0xf40e3585,0x106aa070,0x19a4c116,0x1e376c08,0x2748774c,0x34b0bcb5,0x391c0cb3,0x4ed8aa4a,0x5b9cca4f,0x682e6ff3,0x748f82ee,0x78a5636f,0x84c87814,0x8cc70208,0x90befffa,0xa4506ceb,0xbef9a3f7,0xc67178f2];
function _sha256(bytes) {
 const l = bytes.length, n = ((l + 9 + 63) >> 6) << 6, m = new Uint8Array(n);
 m.set(bytes); m[l] = 0x80;
 const dv = new DataView(m.buffer); dv.setUint32(n - 4, (l * 8) >>> 0); dv.setUint32(n - 8, Math.floor(l * 8 / 4294967296));
 const h = [0x6a09e667,0xbb67ae85,0x3c6ef372,0xa54ff53a,0x510e527f,0x9b05688c,0x1f83d9ab,0x5be0cd19], w = new Uint32Array(64);
 const rr = (x, k) => (x >>> k) | (x << (32 - k));
 for (let o = 0; o < n; o += 64) {
  for (let i = 0; i < 16; i++) w[i] = dv.getUint32(o + i * 4);
  for (let i = 16; i < 64; i++) { const a = rr(w[i-15],7) ^ rr(w[i-15],18) ^ (w[i-15] >>> 3), b = rr(w[i-2],17) ^ rr(w[i-2],19) ^ (w[i-2] >>> 10); w[i] = (w[i-16] + a + w[i-7] + b) >>> 0; }
  let [a,b,c,d,e,f,g,hh] = h;
  for (let i = 0; i < 64; i++) {
   const t1 = (hh + (rr(e,6) ^ rr(e,11) ^ rr(e,25)) + ((e & f) ^ (~e & g)) + _K256[i] + w[i]) >>> 0;
   const t2 = ((rr(a,2) ^ rr(a,13) ^ rr(a,22)) + ((a & b) ^ (a & c) ^ (b & c))) >>> 0;
   hh = g; g = f; f = e; e = (d + t1) >>> 0; d = c; c = b; b = a; a = (t1 + t2) >>> 0;
  }
  h[0] = (h[0]+a)>>>0; h[1] = (h[1]+b)>>>0; h[2] = (h[2]+c)>>>0; h[3] = (h[3]+d)>>>0; h[4] = (h[4]+e)>>>0; h[5] = (h[5]+f)>>>0; h[6] = (h[6]+g)>>>0; h[7] = (h[7]+hh)>>>0;
 }
 const out = new Uint8Array(32), ov = new DataView(out.buffer); h.forEach((x, i) => ov.setUint32(i * 4, x)); return out;
}
function _hmacSha256Hex(clave, texto) {
 const enc = new TextEncoder(); let k = enc.encode(clave);
 if (k.length > 64) k = _sha256(k);
 const ik = new Uint8Array(64), ok = new Uint8Array(64); ik.fill(0x36); ok.fill(0x5c);
 k.forEach((b, i) => { ik[i] ^= b; ok[i] ^= b; });
 const t = enc.encode(texto), a = new Uint8Array(64 + t.length); a.set(ik); a.set(t, 64);
 const i1 = _sha256(a), b = new Uint8Array(96); b.set(ok); b.set(i1, 64);
 return Array.from(_sha256(b)).map(x => x.toString(16).padStart(2, '0')).join('');
}
/* Texto del QR: nombre corto de la escuela (lo que ve cualquier otra app de escaneo, sin enlace) y al final el código propio del alumno. Total: 25 caracteres, igual de simple que el QR con la CURP */
const QR_TEXTO_ESCUELA = 'EPO6 ';   // corto a propósito: un QR pequeño (poco texto) lo lee el lector desde más lejos y sin fallar
const _memoQr = new Map();
/* Código del QR de una CURP (vacío si este equipo aún no recibió la llave del servidor) */
function qrCodigo(curp) {
 if (!curp || !db.qrClave) return '';
 const k = db.qrClave + '|' + curp, v = _memoQr.get(k);
 if (v) return v;
 const c = _hmacSha256Hex(db.qrClave, String(curp).toUpperCase()).slice(0, 16);
 if (_memoQr.size > 6000) _memoQr.clear();
 _memoQr.set(k, c); return c;
}
/* Lo que lleva el QR impreso: datos de la escuela + código del alumno (no la CURP). */
const qrValorDe = curp => { const c = qrCodigo(curp); return c ? QR_TEXTO_ESCUELA + 'SICA' + c : ''; };
const qrImg = valor => (typeof QRious === 'undefined') ? '' : new QRious({value:valor, size:220}).toDataURL();
const alumnosCred = () => db.alumnos.filter(a => a.grado === credSel.grado && a.grupo === credSel.grupo && a.turno === turnoCred).sort(porApellidos);
/* Clic en un grupo: abre su lista. Otro clic al MISMO grupo (con la lista abierta) la cierra y regresa a la vista inicial para elegir otro grupo.
   (selCred, sin toggle, sigue siendo el que refresca la lista cuando cambian los datos.) */
function clickGrupoCred(grado, grupo) {
 const mismo = credSel && credSel.grado === grado && credSel.grupo === grupo;
 if (mismo && !$('#resultado-credencial-box').hasClass('d-none')) cerrarGrupoCred();
 else selCred(grado, grupo);
}
function cerrarGrupoCred() {
 credSel = null; idEditando = null;
 $('#resultado-credencial-box, #vista-editar-credencial-individual').addClass('d-none');
 marcarGrupoCred();
}
function marcarGrupoCred() {
 const k = credSel ? credSel.grado + '-' + credSel.grupo : '';
 $('.btn-grupo-cred').each(function () { const on = this.dataset.g === k; $(this).toggleClass('btn-vinotinto text-white', on).toggleClass('btn-outline-dark bg-white', !on); });
 $('#txt-grupo-cred').text(credSel ? 'Grupo abierto: ' + nomGrado[credSel.grado] + ' ' + credSel.grupo + '. Pulsa de nuevo el mismo grupo para cerrar la lista y elegir otro.' : 'Elige un grupo para ver sus alumnos y credenciales.');
}
function selCred(grado, grupo) {
 credSel = {grado:grado, grupo:grupo};
 marcarGrupoCred();
 $('#titulo-grupo-credencial').text('Credenciales Digitales - ' + nomGrado[grado] + ' ' + grupo + ' (' + turnoCred + ')');
 $('#badge-plantilla').text('Plantilla ' + turnoCred);
 $('#vista-editar-credencial-individual').addClass('d-none'); $('#resultado-credencial-box').removeClass('d-none');
 $('#tabla-alumnos-credencial').html(alumnosCred().map(a => `<tr><td>${a.curp ? '<code>'+esc(a.curp)+'</code>' : '<span class="badge bg-secondary">Sin CURP</span>'}</td><td>${esc(a.nombre)}</td><td class="text-center"><div class="d-grid gap-1 mx-auto" style="min-width:110px;max-width:170px"><button data-c="${esc(a.id)}" onclick="verCredencial(this.dataset.c)" class="btn btn-vinotinto btn-sm py-1 px-3 w-100">Ver Credencial</button><button data-c="${esc(a.id)}" onclick="eliminarAlumno(this.dataset.c)" class="btn btn-outline-danger btn-sm py-1 px-3 w-100" title="Eliminar alumno">Eliminar</button></div></td></tr>`).join('') || '<tr><td colspan="3" class="text-center text-muted py-3">Este grupo aún no tiene alumnos en este turno. Control Escolar debe subir la lista.</td></tr>');
}
function verCredencial(id) {
 const a = db.alumnos.find(x => x.id === id); idEditando = id;
 $('#edit-curp-alumno').val(a.curp); $('#edit-nombre-alumno').val(a.nombre);
 $('#resultado-credencial-box').addClass('d-none'); $('#vista-editar-credencial-individual').removeClass('d-none');
 bloquearEdicionCredencial();
 actualizarVistaPreviaCredencial();
}
/* Director y Subdirector no pueden escribir en este apartado a menos que Control Escolar les dé permiso de "editar". */
function puedeEditarCredencial() { return rolActivo === 'control' || (!!rolActivo && db.permisos[rolActivo] === 'editar'); }
function bloquearEdicionCredencial() {
 const ok = puedeEditarCredencial();
 $('#edit-curp-alumno, #edit-nombre-alumno, #sel-hoja-pdf-individual').prop('disabled', !ok);
 $('#aviso-credencial-solo-lectura').toggleClass('d-none', ok);
}
/* La CURP debe tener exactamente 18 caracteres */
const CURP_LARGO = 18;
function curpLargoValido(curp) { return String(curp || '').length === CURP_LARGO; }
/* Texto que dice cuántos caracteres faltan o sobran ('' si tiene los 18) */
function curpDiferencia(curp) {
 const n = String(curp || '').length, d = CURP_LARGO - n;
 if (d === 0) return '';
 return d > 0 ? 'Faltan ' + d + (d === 1 ? ' caracter' : ' caracteres') : 'Sobran ' + (-d) + (-d === 1 ? ' caracter' : ' caracteres');
}
function actualizarContadorCurp() {
 const c = $('#curp-contador'); if (!c.length) return;
 const v = $('#edit-curp-alumno').val().trim(), dif = curpDiferencia(v);
 c.removeClass('text-danger text-success text-muted');
 if (!v) c.addClass('text-muted').text('La CURP debe tener exactamente ' + CURP_LARGO + ' caracteres.');
 else if (dif) c.addClass('text-danger').text('✖ ' + dif + ' (tiene ' + v.length + ' de ' + CURP_LARGO + ').');
 else c.addClass('text-success').text('✔ La CURP tiene ' + CURP_LARGO + ' caracteres.');
}
function regresarListaGrupo() { selCred(credSel.grado, credSel.grupo); }
/* Elimina un alumno (y sus asistencias) del servidor y de este navegador. Solo Control Escolar. */
function eliminarAlumno(id) {
 if (rolActivo !== 'control') { alert('Solo el Encargado de Control Escolar puede eliminar alumnos.'); return; }
 const a = db.alumnos.find(x => x.id === id); if (!a) return;
 if (!confirm('¿Eliminar a ' + a.nombre + (a.curp ? ' (' + a.curp + ')' : '') + '? Se borrarán también sus registros de asistencia. Esta acción no se puede deshacer.')) return;
 // Se quita de la pantalla al instante; si el servidor no pudo borrarlo, vuelve a aparecer con un aviso
 db.alumnos = db.alumnos.filter(x => x.id !== id);
 localStorage.setItem(LS, JSON.stringify(db));
 selCred(credSel.grado, credSel.grupo); renderTabla();
 let _msgServidor = '';
 _postSync('eliminar_alumno', {curp:a.curp || '', id:a.id}, 30000)
 .then(r => r.ok ? null : r.json().catch(() => ({})).then(d => { if (r.status === 403) _msgServidor = (d && d.mensaje) || 'Acción no permitida.'; return Promise.reject(); }))
 .catch(() => {
 if (!db.alumnos.some(x => x.id === a.id)) db.alumnos.push(a);
 localStorage.setItem(LS, JSON.stringify(db));
 if (credSel) selCred(credSel.grado, credSel.grupo);
 renderTabla();
 alert(_msgServidor || 'No se pudo eliminar en el servidor. Revisa tu conexión e inténtalo de nuevo.');
 });
}
function guardarCambiosCredencial() {
 if (!permisoPermite()) return;
 const a = db.alumnos.find(x => x.id === idEditando), curp = $('#edit-curp-alumno').val().trim().toUpperCase(), nombre = $('#edit-nombre-alumno').val().trim();
 if (!a) { alert('Primero elige un alumno de la lista.'); return; }
 if (!curp || !nombre) { alert('CURP y nombre son obligatorios.'); return; }
 if (!curpLargoValido(curp)) { alert('La CURP debe tener exactamente ' + CURP_LARGO + ' caracteres. ' + curpDiferencia(curp) + ' (ahora tiene ' + curp.length + ').'); return; }
 if (!confirm('¿Guardar los cambios de este alumno?\nNombre: ' + nombre + '\nCURP: ' + curp)) return;
 a.curp = curp; a.nombre = nombre; save();
 actualizarVistaPreviaCredencial();
 avisoRapido('Cambios guardados en la credencial.');
}
/*
 * Dibuja la vista previa en vivo de frente y reverso mientras se edita al alumno,
 * usando siempre los datos que hay en los cuadros de texto (aunque no se hayan guardado todavía).
 */
function actualizarVistaPreviaCredencial() {
 actualizarContadorCurp();
 const a = db.alumnos.find(x => x.id === idEditando);
 if (!a) return;
 const datosPreview = {
 // Solo lo que hay escrito en los cuadros: si borras el nombre o la CURP, la plantilla los muestra vacíos (antes volvía a salir el dato guardado)
 nombre: $('#edit-nombre-alumno').val().trim(),
 curp: $('#edit-curp-alumno').val().trim().toUpperCase(),
 grado: a.grado, grupo: a.grupo, turno: a.turno, vistaPrevia: true
 };
 datosPreview.qr = qrValorDe(datosPreview.curp); datosPreview.conQR = !!(datosPreview.curp && datosPreview.qr);
 pintarCredencialCanvas(document.getElementById('preview-canvas-frente'), datosPreview, 'frente');
 pintarCredencialCanvas(document.getElementById('preview-canvas-reverso'), datosPreview, 'reverso');
}
/* Datos que se escriben sobre la plantilla (Word o PDF). El nombre va como se guardó:
   Apellido paterno, Apellido materno y Nombre(s). */
function datosCredencial(a) {
 // Personal no docente: no tiene grado ni grupo (en esos renglones va un guion); lleva su CURP y su QR si tiene CURP
 if (a.personal) {
  const curpP = String(a.curp || '').toUpperCase(), qrP = curpP ? qrValorDe(curpP) : '';
  return {nombre: a.nombre || '', curp: curpP || '-', qr: qrP || '', conQR: !!(curpP && qrP), grado: '-', grupo: '-', turno: a.turno || ''};
 }
 return {
  // En la vista previa de edición lo vacío se deja vacío; en el PDF y en la lista se avisa con (SIN NOMBRE) / (SIN CURP)
  nombre: a.nombre || (a.vistaPrevia ? '' : '(SIN NOMBRE)'), curp: a.curp || (a.vistaPrevia ? '' : '(SIN CURP)'),
  // El QR sale de la CURP del alumno: datos de la escuela + un código propio de cada alumno (no la CURP a la vista)
  qr: qrValorDe(a.curp), conQR: !!(a.curp && qrValorDe(a.curp)),
  grado: nomGrado[a.grado] || '',
  grupo: ROMANOS[a.grupo] || String(a.grupo || ''), turno: a.turno || ''
 };
}
/*
 * Dibuja una credencial (frente o reverso) en pantalla sobre la plantilla (Word o PDF) del turno del alumno.
 * Es la misma función de la vista previa y del PDF, así lo que se ve es lo que se imprime.
 */
function pintarCredencialCanvas(canvas, a, lado, onListo, ancho) {
 if (!canvas) return;
 const m = plantillaDe(a.turno, lado);
 if (!m || !window.SicaDocx) {
  canvas.width = 380; canvas.height = 240;
  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#f4f6f9'; ctx.fillRect(0, 0, 380, 240);
  ctx.fillStyle = '#666'; ctx.font = '14px Segoe UI, Arial'; ctx.textAlign = 'center';
  ctx.fillText(errorPlantilla[(a.turno || 'Matutino') + '-' + lado] || 'Cargando plantilla…', 190, 124);
  ctx.textAlign = 'start';
  if (onListo) onListo(null);
  return;
 }
 SicaDocx.dibujar(canvas, m, datosCredencial(a), {ancho: ancho || 760});
 if (onListo) onListo(m);
}
/* ---------- PDF: Carta u Oficio, credenciales a tamaño real ---------- */
const HOJAS = {carta: {w: 215.9, h: 279.4}, oficio: {w: 215.9, h: 330.2}};   // mm
const PT_A_MM = 25.4 / 72;
try { const v = localStorage.getItem('sica_hoja_pdf'); if (HOJAS[v]) $(function () { $('.sel-hoja-pdf').val(v); }); } catch (e) {}
function cambiarHoja(v) {
 $('.sel-hoja-pdf').val(v);
 try { localStorage.setItem('sica_hoja_pdf', v); } catch (e) {}
}
const hojaElegida = () => HOJAS[$('.sel-hoja-pdf').first().val()] || HOJAS.carta;
/* Imágenes (frente y reverso) de un alumno para el PDF, con su tamaño real en mm */
function imagenesCredencial(a) {
 const mF = plantillaDe(a.turno, 'frente'), mR = plantillaDe(a.turno, 'reverso');
 if (!mF || !mR) return null;
 const cF = document.createElement('canvas'), cR = document.createElement('canvas');
 pintarCredencialCanvas(cF, a, 'frente', null, 1100);
 pintarCredencialCanvas(cR, a, 'reverso', null, 1100);
 return {
  // El frente sale EXACTAMENTE del tamaño del reverso (el marco del reverso es la medida de la credencial)
  f: {img: cF.toDataURL('image/jpeg', 0.92), w: mR.ancho * PT_A_MM, h: mR.alto * PT_A_MM},
  r: {img: cR.toDataURL('image/jpeg', 0.92), w: mR.ancho * PT_A_MM, h: mR.alto * PT_A_MM}
 };
}
/* Cómo acomodar las credenciales en la hoja para que quepan las que más se pueda:
   frente arriba y reverso abajo, o frente y reverso lado a lado (se elige lo que más aproveche la hoja). */
function planHoja(hoja, f, r) {
 const margen = 8, sep = 5, junto = 3;
 const W = hoja.w - 2 * margen, H = hoja.h - 2 * margen;
 const opciones = [
  {modo: 'apilado', bw: Math.max(f.w, r.w), bh: f.h + junto + r.h},
  {modo: 'lado', bw: f.w + junto + r.w, bh: Math.max(f.h, r.h)}
 ].map(o => {
  o.cols = Math.max(0, Math.floor((W + sep) / (o.bw + sep)));
  o.rows = Math.max(0, Math.floor((H + sep) / (o.bh + sep)));
  o.n = o.cols * o.rows;
  return o;
 });
 const mejor = opciones[1].n > opciones[0].n ? opciones[1] : opciones[0];
 if (mejor.n < 1) { mejor.cols = 1; mejor.rows = 1; mejor.n = 1; }
 return Object.assign({margen: margen, sep: sep, junto: junto}, mejor);
}
/* Una sola cara por archivo (todos los frentes, o todos los reversos) para imprimir en dos pasadas.
   El reverso se acomoda en ESPEJO (como se ve al voltear la hoja) para que cada reverso quede justo detrás de su frente.
   Los dos archivos llevan los mismos alumnos, en el mismo orden y con las mismas credenciales por hoja. */
function imagenLado(a, lado) {
 const mR = plantillaDe(a.turno, 'reverso');
 if (!mR || !plantillaDe(a.turno, lado)) return null;
 const c = document.createElement('canvas');
 pintarCredencialCanvas(c, a, lado, null, 1100);
 return {img: c.toDataURL('image/jpeg', 0.92), w: mR.ancho * PT_A_MM, h: mR.alto * PT_A_MM};   // mismo tamaño en las dos caras
}
function generarPDFLado(alumnos, nombreArchivo, boton, textoBoton, lado, onFin) {
 if (!libsOk('jspdf') || !libsOk('SicaDocx')) return;
 const t0 = alumnos[0].turno || 'Matutino';
 if (!plantillaDe(t0, 'frente') || !plantillaDe(t0, 'reverso')) {
  alert('La plantilla de este turno todavía no está lista. ' + (errorPlantilla[t0 + '-frente'] || errorPlantilla[t0 + '-reverso'] || 'Espera unos segundos e inténtalo de nuevo.'));
  return;
 }
 const $b = boton ? $(boton) : null;
 const liberar = () => { if ($b) $b.prop('disabled', false).text(textoBoton); };
 let d, hoja, primera, cols, rows, n, x0;
 const margen = 8, sep = 5;
 const corto = $('#sel-voltear').val() === 'corto';
 try {
  hoja = hojaElegida();
  primera = imagenLado(alumnos[0], lado);
  cols = Math.max(1, Math.floor((hoja.w - 2 * margen + sep) / (primera.w + sep)));
  rows = Math.max(1, Math.floor((hoja.h - 2 * margen + sep) / (primera.h + sep)));
  n = cols * rows;
  x0 = Math.max((hoja.w - (cols * primera.w + (cols - 1) * sep)) / 2, 0);
  d = new window.jspdf.jsPDF({unit: 'mm', format: [hoja.w, hoja.h], orientation: 'portrait'});
 } catch (e) {
  alert('No se pudo preparar el PDF: ' + (e && e.message ? e.message : e));
  return;
 }
 if ($b) $b.prop('disabled', true);
 let i = 0;
 const poner = () => {
  const im = i === 0 ? primera : imagenLado(alumnos[i], lado);
  const pos = i % n;
  if (i > 0 && pos === 0) d.addPage([hoja.w, hoja.h], 'portrait');
  let col = pos % cols, fila = Math.floor(pos / cols);
  if (lado === 'reverso') { if (corto) fila = rows - 1 - fila; else col = cols - 1 - col; }   // espejo según por dónde se voltea la hoja
  const y0 = Math.max((hoja.h - (rows * primera.h + (rows - 1) * sep)) / 2, 0);
  d.addImage(im.img, 'JPEG', x0 + col * (primera.w + sep), y0 + fila * (primera.h + sep), im.w, im.h);
  i++;
 };
 const terminar = () => { d.save(nombreArchivo); liberar(); if (onFin) onFin(); };
 const falla = e => { liberar(); alert('No se pudo generar el PDF: ' + (e && e.message ? e.message : e)); };
 const paso = () => {
  try {
   if (i >= alumnos.length) return terminar();
   poner();
   if ($b && alumnos.length > 15) $b.text('Generando PDF… ' + i + ' de ' + alumnos.length);
   setTimeout(paso, 0);
  } catch (e) { falla(e); }
 };
 paso();
}
function descargarCredencialesLado(lado) {
 if (!permisoPermite()) return;
 const l = alumnosCred().filter(a => a.curp);
 if (!l.length) { alert('No hay alumnos con CURP asignado en este grupo. Sube primero la lista con CURP y nombre completo.'); return; }
 const etiqueta = lado === 'frente' ? '1. Descargar FRENTE' : '2. Descargar REVERSO';
 generarPDFLado(l, 'credenciales_' + lado + '_' + nomGrado[credSel.grado] + '_' + credSel.grupo + '_' + turnoCred + '.pdf',
  document.getElementById('btn-pdf-' + lado), etiqueta, lado);
}

/* ============ PERSONAL NO DOCENTE ============ */
let personalLista = [];        // [{id, nombre, curp, turno}] (el servidor ya manda solo lo permitido a esta cuenta)
let personalSel = '';          // persona elegida para ver su credencial
let reportePersonal = null;    // último reporte recibido del servidor
let chartPersonal = null, _vigilaPersonal = null, _cargandoReportePersonal = false, _reintentosPrevPersonal = 0;
const panelPersonalVisible = () => !$('#panel-personal').hasClass('d-none') && !$('#vista-sistema').hasClass('d-none');
const personalDelTurno = () => personalLista.filter(p => p.turno === turnoActivo).sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));
const datosPersonal = p => ({personal: true, nombre: p.nombre, curp: p.curp || '', turno: p.turno, grado: '', grupo: ''});
const dmaFecha = f => f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4);   // 2026-12-08 -> 08/12/2026
function abrirPanelPersonal() {
 if (!$('#fecha-personal').val()) $('#fecha-personal').val(hoy());
 $('#sel-voltear-personal').val($('#sel-voltear').val() || 'largo');
 renderPersonal();   // pinta la lista y, como el panel ya está a la vista, también pide el reporte y dibuja la credencial
 cargarPersonal();
 if (!_vigilaPersonal) _vigilaPersonal = setInterval(() => { if (panelPersonalVisible() && !document.hidden) cargarReportePersonal(); }, 15000);   // asistencias nuevas sin recargar
}
function cargarPersonal() {
 return fetchT('/api/sica/personal', {headers: {'Accept': 'application/json'}, cache: 'no-store'}, 15000)
  .then(r => r.ok ? r.json() : null).then(d => { if (d && d.ok) { personalLista = d.personal || []; renderPersonal(); } })
  .catch(() => {});
}
function renderPersonal() {
 const caja = $('#lista-personal-actual');
 if (!caja.length) return;
 const lista = personalDelTurno(), sinCurp = lista.filter(p => !p.curp).length;
 if (!lista.some(p => p.id === personalSel)) personalSel = lista.length ? lista[0].id : '';
 if (_editPersonalId !== personalSel || !edicionPersonalSucia()) cargarEdicionPersonal();   // al cambiar de persona, tras guardar o tras acomodar los nombres; no pisa lo que se está escribiendo
 $('#sel-personal-cred').html(lista.length ? lista.map(p => '<option value="' + esc(p.id) + '">' + esc(p.nombre) + (p.curp ? '' : ' (sin CURP)') + '</option>').join('') : '<option value="">Sin personal</option>').val(personalSel);
 if (!lista.length) {
  caja.html('<span class="text-muted">Aún no hay personal no docente del turno ' + esc(turnoActivo) + '.</span>');
 } else {
  const filas = lista.map(p => '<tr><td>' + esc(p.nombre) + '</td><td class="col-curp-personal">' + (p.curp ? '<code>' + esc(p.curp) + '</code>' : '<span class="badge bg-warning text-dark">Sin CURP</span>') + '</td>' +
   '<td class="text-center text-nowrap"><button type="button" data-p="' + esc(p.id) + '" onclick="eliminarPersonal(this.dataset.p)" class="btn btn-outline-danger btn-sm px-3">Eliminar</button></td></tr>').join('');
  caja.html('<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><div class="fw-semibold">' + lista.length + ' persona(s) del turno ' + esc(turnoActivo) + (sinCurp ? ' · ' + sinCurp + ' sin CURP (su credencial no llevará QR)' : '') + '</div>' +
   '<div class="d-flex flex-wrap gap-2"><button type="button" onclick="acomodarPersonal(\'apellidos\')" class="btn btn-outline-dark btn-sm py-1 px-3 fw-semibold" title="Apellidos primero y luego el nombre, como en las credenciales de los alumnos">Acomodar por apellidos</button>' +
   '<button type="button" onclick="acomodarPersonal(\'nombre\')" class="btn btn-outline-dark btn-sm py-1 px-3 fw-semibold" title="Nombre primero y luego los apellidos">Acomodar por nombre y apellidos</button>' +
   '<button type="button" onclick="eliminarTodoPersonal()" class="btn btn-danger btn-sm py-1 px-3 fw-semibold">Eliminar todos del turno</button></div></div>' +
   '<div class="table-responsive border rounded-3 bg-white" style="max-height:320px;overflow:auto"><table class="table table-sm table-striped align-middle mb-0 small tabla-personal"><thead class="table-dark"><tr><th>Nombre</th><th class="col-curp-personal">CURP</th><th class="text-center">Acción</th></tr></thead><tbody>' + filas + '</tbody></table></div>');
 }
 if (panelPersonalVisible()) { pintarPreviewPersonal(); cargarReportePersonal(); cargarHorarioPersonal(); }
}
/* ---- Horario y tolerancias del personal (por turno) ---- */
let _horPersTurno = '';
function cargarHorarioPersonal(forzar) {
 if (!forzar && _horPersTurno === turnoActivo) return;
 const turno = turnoActivo;
 llamarPersonal('/api/sica/personal/horario?turno=' + encodeURIComponent(turno), 'GET').then(d => {
  if (!d.ok || turno !== turnoActivo) return;
  _horPersTurno = turno;
  $('#hor-pers-ent').val(d.entrada); $('#hor-pers-sal').val(d.salida); $('#hor-pers-te').val(d.tolEntrada); $('#hor-pers-ts').val(d.tolSalida);
  $('#msg-horario-personal').removeClass('text-success text-danger').text('Horario del personal del turno ' + turno + ': entrada ' + h12(d.entrada) + ', salida ' + h12(d.salida) + '.');
 }).catch(() => {});
}
function guardarHorarioPersonal() {
 if (!permisoPermite()) return;
 const cuerpo = {turno: turnoActivo, entrada: $('#hor-pers-ent').val(), salida: $('#hor-pers-sal').val(), tolEntrada: parseInt($('#hor-pers-te').val(), 10), tolSalida: parseInt($('#hor-pers-ts').val(), 10)};
 const msg = $('#msg-horario-personal').removeClass('text-success text-danger');
 if (!cuerpo.entrada || !cuerpo.salida) { msg.addClass('text-danger').text('Pon la hora de entrada y la de salida.'); return; }
 if (!(cuerpo.tolEntrada >= 0 && cuerpo.tolEntrada <= 180 && cuerpo.tolSalida >= 0 && cuerpo.tolSalida <= 180)) { msg.addClass('text-danger').text('La tolerancia va de 0 a 180 minutos.'); return; }
 llamarPersonal('/api/sica/personal/horario', 'PUT', cuerpo).then(d => {
  if (!d.ok) { msg.addClass('text-danger').text(d.mensaje || 'No se pudo guardar el horario.'); return; }
  _horPersTurno = turnoActivo;
  msg.addClass('text-success').text('Horario guardado para el turno ' + turnoActivo + ': entrada ' + h12(d.entrada) + ' (tolerancia ' + d.tolEntrada + ' min), salida ' + h12(d.salida) + ' (tolerancia ' + d.tolSalida + ' min). Ya vale para los siguientes escaneos y reportes.');
  cargarReportePersonal();
 }).catch(() => msg.addClass('text-danger').text('No se pudo guardar. Revisa tu conexión.'));
}
function elegirPersonalCred(id) { personalSel = String(id); $('#sel-personal-cred').val(personalSel); cargarEdicionPersonal(); pintarPreviewPersonal(); }
/* ---- Editar los datos de la credencial (nombre y CURP): la vista previa cambia mientras escribes y "Guardar cambios" los deja en el servidor ---- */
let _editPersonalId = '', _tPrevEdicion = null;
let _editCargado = {n: '', c: ''};   // lo último que se puso en las casillas de edición (para saber si ya se escribió algo encima)
const edicionPersonalSucia = () => $('#edit-nombre-personal').val() !== _editCargado.n || $('#edit-curp-personal').val() !== _editCargado.c;
function cargarEdicionPersonal() {
 const p = personalLista.find(x => x.id === personalSel);
 _editPersonalId = p ? p.id : '';
 _editCargado = {n: p ? p.nombre : '', c: p ? (p.curp || '') : ''};
 $('#edit-nombre-personal').val(p ? p.nombre : '').prop('disabled', !p);
 $('#edit-curp-personal').val(p ? (p.curp || '') : '').prop('disabled', !p);
 $('#btn-guardar-personal').prop('disabled', !p);
 contarCurpPersonal();
}
function contarCurpPersonal() {
 const n = ($('#edit-curp-personal').val() || '').replace(/\s+/g, '').length;
 $('#curp-contador-personal').text(n === 0 ? 'Sin CURP: la credencial saldrá sin código QR.' : (n === 18 ? 'CURP completa (18 caracteres).' : 'La CURP debe tener exactamente 18 caracteres (lleva ' + n + ').'))
  .toggleClass('text-success', n === 18).toggleClass('text-danger', n !== 18 && n > 0);
}
function editarPersonalEnVivo() {
 const c = $('#edit-curp-personal'), v = c.val(), up = v.toUpperCase();
 if (v !== up) c.val(up);
 contarCurpPersonal();
 clearTimeout(_tPrevEdicion); _tPrevEdicion = setTimeout(pintarPreviewPersonal, 250);
}
function guardarCambiosPersonal() {
 if (!permisoPermite()) return;
 const p = personalLista.find(x => x.id === personalSel);
 if (!p) { alert('Elige primero a una persona de la lista.'); return; }
 const nombre = ($('#edit-nombre-personal').val() || '').replace(/\s+/g, ' ').trim(), curp = ($('#edit-curp-personal').val() || '').replace(/\s+/g, '').toUpperCase();
 if (!nombre) { alert('Escribe el nombre completo.'); return; }
 if (curp && curp.length !== 18) { alert('La CURP debe tener exactamente 18 caracteres (lleva ' + curp.length + ').'); return; }
 if (!curp && p.curp) { alert('Esta persona ya tiene CURP: corrígela, no la borres.'); return; }
 const btn = $('#btn-guardar-personal').prop('disabled', true).text('Guardando...');
 llamarPersonal('/api/sica/personal/' + encodeURIComponent(p.id), 'PUT', {nombre: nombre, curp: curp}).then(d => {
  btn.prop('disabled', false).text('Guardar cambios');
  if (!d.ok) { alert(d.mensaje || 'No se pudieron guardar los cambios.'); return; }
  Object.assign(p, d.persona || {nombre: nombre, curp: curp});
  _editPersonalId = '';
  renderPersonal();   // actualiza la lista, la vista previa y el reporte con los datos guardados
  $('#msg-prev-personal').text('Cambios guardados.');
 }).catch(() => { btn.prop('disabled', false).text('Guardar cambios'); alert('No se pudo guardar. Revisa tu conexión e inténtalo de nuevo.'); });
}
/* Vista previa de frente y reverso con la plantilla del turno (la misma que se imprime) */
function pintarPreviewPersonal() {
 const fr = document.getElementById('prev-personal-frente'), rv = document.getElementById('prev-personal-reverso');
 if (!fr || !rv || !panelPersonalVisible()) return;
 const base = personalLista.find(x => x.id === personalSel);
 // Mientras se edita, la vista previa usa lo escrito en las casillas (aún sin guardar)
 const p = base && (_editPersonalId === base.id ? Object.assign({}, base, {nombre: ($('#edit-nombre-personal').val() || '').trim() || base.nombre, curp: ($('#edit-curp-personal').val() || '').replace(/\s+/g, '').toUpperCase()}) : base);
 $('#msg-prev-personal').text(p ? ((p.curp && p.curp.length === 18) ? (base.curp === p.curp && base.nombre === p.nombre ? '' : 'Vista previa sin guardar: pulsa "Guardar cambios" para conservarla.') : (p.curp ? 'La CURP debe tener 18 caracteres para que salga el código QR.' : 'Esta persona no tiene CURP: su credencial saldrá sin código QR. Escríbela arriba y guarda.')) : 'Sube la lista para ver la credencial.');
 if (!p) { fr.style.display = 'none'; rv.style.display = 'none'; return; }
 fr.style.display = ''; rv.style.display = '';
 const d = datosPersonal(p);
 pintarCredencialCanvas(fr, d, 'frente', null, 560);
 pintarCredencialCanvas(rv, d, 'reverso', null, 560);
 if (!plantillaDe(p.turno, 'frente') || !plantillaDe(p.turno, 'reverso')) { if (_reintentosPrevPersonal++ < 20) setTimeout(pintarPreviewPersonal, 1000); }   // la plantilla de Word aún se está bajando
 else _reintentosPrevPersonal = 0;
}
function llamarPersonal(url, metodo, cuerpo) {
 return fetchT(url, {method: metodo, headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''}, body: cuerpo ? JSON.stringify(cuerpo) : undefined}, 20000)
  .then(r => r.json().catch(() => ({})).then(d => {
   if (!r.ok && !d.mensaje) d.mensaje = (d.errors && Object.values(d.errors)[0][0]) || d.message || '';
   return {...d, ok: r.ok && d.ok !== false, status: r.status};
  }));
}
/* ---- Leer el archivo: Nombre completo + CURP (con o sin encabezados, en cualquier orden) ---- */
const esEncPersonal = r => ORI_CEL(r).some(c => /^(nombre|nombres|nombre completo|personal|curp)/.test(norm(c)));
const esCurpCelda = c => { const t = String(c || '').trim(); return t.length >= 10 && !/\s/.test(t) && /\d/.test(t) && /[A-Za-z]/.test(t); };   // un nombre no lleva números
function filasAPersonal(rows) {
 rows = rows.filter(r => r && r.some(x => x != null && String(x).trim() !== ''));
 let iN = -1, iC = -1;
 if (rows.length && esEncPersonal(rows[0])) {
  const h = ORI_CEL(rows.shift()).map(norm);
  iC = h.findIndex(c => /^curp/.test(c));
  iN = h.findIndex(c => /^(nombre|nombres|nombre completo|personal)/.test(c));
 }
 return rows.map(r => {
  const c = ORI_CEL(r), curp = iC >= 0 ? (c[iC] || '') : (c.find(esCurpCelda) || '');
  const nombre = iN >= 0 ? (c[iN] || '') : c.filter(x => x && x !== curp).join(' ');
  return {nombre: nombre.replace(/\s+/g, ' ').trim(), curp: curp.replace(/\s+/g, '').toUpperCase()};
 }).filter(x => x.nombre);
}
function subirPersonal() {
 if (!permisoPermite()) return;
 const inp = $('#archivo-personal')[0];
 if (!inp.files.length) { alert('Selecciona un archivo con el nombre y la CURP del personal no docente.'); return; }
 leerFilasVarios(inp, ['xlsx', 'xls', 'csv', 'pdf'], esEncPersonal, rows => {
  const lista = filasAPersonal(rows);
  if (!lista.length) { alert('El archivo no trae personal. Pon el nombre completo y la CURP en cada renglón.'); return; }
  const sin = lista.filter(x => !x.curp).length;
  if (!confirm('¿Dar de alta ' + lista.length + ' persona(s) de personal no docente en el turno ' + turnoActivo + '?' + (sin ? '\n' + sin + ' no traen CURP (no tendrán código QR hasta que las subas con su CURP).' : ''))) return;
  llamarPersonal('/api/sica/personal', 'POST', {personal: lista, turno: turnoActivo, acomodar: $('#personal-acomodar').prop('checked')}).then(d => {
   if (!d.ok) { alert(d.mensaje || 'No se pudo guardar la lista.'); return; }
   const rech = d.rechazados || [];
   $('#resumen-personal').text('Nuevos: ' + d.nuevos + '. Actualizados: ' + (d.actualizados || 0) + '. Ya existían: ' + d.existentes + (rech.length ? '. Sin guardar: ' + rech.length + '.' : '.'));
   $('#rechazados-personal').html(rech.length ? 'No se guardaron:<br>' + rech.map(x => esc(x.nombre) + ' (' + esc(x.curp) + '): ' + esc(x.motivo)).join('<br>') : '');
   $('#archivo-personal').val('');
   cargarPersonal();
  }).catch(() => alert('No se pudo guardar la lista. Revisa tu conexión e inténtalo de nuevo.'));
 }, msg => alert(msg));
}
/* Acomoda a todo el personal del turno: modo 'apellidos' (Apellidos + Nombre) o 'nombre' (Nombre + Apellidos). Se puede ir y volver cuantas veces haga falta. */
function acomodarPersonal(modo) {
 if (!permisoPermite()) return;
 const lista = personalDelTurno();
 if (!lista.length) { alert('No hay personal no docente en el turno ' + turnoActivo + '.'); return; }
 const alReves = modo === 'nombre';
 llamarPersonal('/api/sica/personal/apellidos', 'PUT', {turno: turnoActivo, modo: alReves ? 'nombre' : 'apellidos'}).then(d => {
  if (!d.ok) { alert(d.mensaje || 'No se pudo acomodar la lista (error ' + d.status + ').'); return; }
  $('#resumen-personal').text((alReves ? 'Acomodados por nombre y apellidos: ' : 'Acomodados por apellidos: ') + (d.cambiados || 0) + (d.omitidos ? '. Sin cambiar (quedaría un nombre repetido): ' + d.omitidos : '') + '.');
  _editPersonalId = '';   // vuelve a cargar el nombre de la persona elegida en el formulario de edición
  cargarPersonal();
 }).catch(() => alert('No se pudo acomodar. Revisa tu conexión.'));
}
function eliminarPersonal(id) {
 const p = personalLista.find(x => x.id === id);
 if (!p || !confirm('¿Eliminar a ' + p.nombre + ' de la lista de personal no docente? También se borrarán sus asistencias.')) return;
 llamarPersonal('/api/sica/personal/' + encodeURIComponent(id), 'DELETE').then(d => {
  if (!d.ok) { alert(d.mensaje || 'No se pudo eliminar.'); return; }
  cargarPersonal();
 }).catch(() => alert('No se pudo eliminar. Revisa tu conexión.'));
}
/* Borra a todo el personal del turno que se está viendo (con doble confirmación, igual que "Borrar todos los grupos" de los orientadores) */
function eliminarTodoPersonal() {
 const lista = personalDelTurno();
 if (!lista.length) { alert('No hay personal no docente en el turno ' + turnoActivo + '.'); return; }
 if (!confirm('¿Eliminar a TODO el personal no docente del turno ' + turnoActivo + '?\n\nSe borrarán ' + lista.length + ' persona(s) y todas sus asistencias de forma permanente. Esta acción no se puede deshacer.')) return;
 if (!confirm('Última confirmación: se borrará toda la lista del personal no docente del turno ' + turnoActivo + '. ¿Continuar?')) return;
 llamarPersonal('/api/sica/personal', 'DELETE', {turno: turnoActivo}).then(d => {
  if (!d.ok) { alert(d.mensaje || 'No se pudo eliminar la lista.'); return; }
  personalSel = '';
  $('#resumen-personal').text('Se eliminó al personal no docente del turno ' + turnoActivo + ' (' + (d.borrados || 0) + ').');
  cargarPersonal();
 }).catch(() => alert('No se pudo eliminar. Revisa tu conexión.'));
}
/* Credenciales en PDF: de la persona elegida o de todo el turno (una cara por archivo, como las de los alumnos) */
function descargarCredencialesPersonal(lado, soloUna) {
 if (!permisoPermite()) return;
 const personas = soloUna ? personalLista.filter(p => p.id === personalSel) : personalDelTurno();
 if (!personas.length) { alert(soloUna ? 'Elige primero a una persona de la lista.' : 'Primero sube la lista del personal no docente de este turno.'); return; }
 $('#sel-voltear').val($('#sel-voltear-personal').val() || 'largo');   // generarPDFLado lee de ahí cómo se voltea la hoja
 const limpio = t => String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
 const idBtn = 'btn-personal-' + (soloUna ? 'uno-' : '') + lado;
 const texto = $('#' + idBtn).text();
 generarPDFLado(personas.map(datosPersonal), soloUna ? 'credencial_personal_' + lado + '_' + limpio(personas[0].nombre) + '.pdf' : 'credenciales_personal_' + lado + '_' + turnoActivo + '.pdf',
  document.getElementById(idBtn), texto, lado);
}
/* ---- Asistencia del personal: resumen, gráfica, tabla y descargas por día, semana o mes ---- */
function textoPeriodoPersonal(r) {
 if (r.periodo === 'mes') return 'Mes de ' + new Date(r.desde + 'T12:00:00').toLocaleDateString('es-MX', {month: 'long', year: 'numeric'}) + ' (del ' + dmaFecha(r.desde) + ' al ' + dmaFecha(r.hasta) + ')';
 if (r.periodo === 'semana') return 'Semana del ' + dmaFecha(r.desde) + ' al ' + dmaFecha(r.hasta);
 return 'Día: ' + dmaFecha(r.desde);
}
function cargarReportePersonal() {
 if (!panelPersonalVisible() || _cargandoReportePersonal) return Promise.resolve();
 _cargandoReportePersonal = true;
 const url = '/api/sica/personal/reporte?periodo=' + encodeURIComponent($('#sel-periodo-personal').val() || 'dia') + '&fecha=' + encodeURIComponent($('#fecha-personal').val() || hoy()) + '&turno=' + encodeURIComponent(turnoActivo);
 return fetchT(url, {headers: {'Accept': 'application/json'}}, 20000)
  .then(r => r.ok ? r.json() : null)
  .then(d => { if (d && d.ok) { reportePersonal = d; pintarReportePersonal(); } })
  .catch(() => {})
  .then(() => {
   _cargandoReportePersonal = false;
   if (reportePersonal && reportePersonal.turno !== turnoActivo) cargarReportePersonal();   // cambió de turno mientras llegaba: se pide el del turno actual
  });
}
/* Textos de retardo del personal (minutos -> "13 min", "1 hr 15 min"); "—" = ese dato aún no existe */
function textoRetPersonal(x) {
 return {
  ent: !x.entrada ? '—' : (x.ret_entrada > 0 ? durMin(x.ret_entrada) : 'Sin retardo'),
  sal: !x.salida ? (x.entrada ? 'Pendiente' : '—') : (x.ret_salida > 0 ? durMin(x.ret_salida) : 'Sin retardo')
 };
}
const etiquetaEstatusPersonal = e => e === 'Retardo' ? 'Retardo entrada' : e;   // el servidor guarda "Retardo" para el retardo de entrada
function pintarReportePersonal() {
 const r = reportePersonal;
 if (!r) return;
 const t = r.totales, base = t.base || 0;
 $('#subtitulo-personal').text('Asistencia del personal no docente · Turno ' + r.turno + ' · ' + textoPeriodoPersonal(r));
 $('#pe-total').text(r.personas);
 $('#pe-asis').text((t.ok || 0) + ' (' + pct1(t.ok || 0, base) + '%)');
 $('#pe-ret').text((t.ret_entrada || 0) + ' (' + pct1(t.ret_entrada || 0, base) + '%)');
 $('#pe-rets').text((t.ret_salida || 0) + ' (' + pct1(t.ret_salida || 0, base) + '%)');
 $('#pe-falta').text(t.faltas);
 dibujarGraficaPersonal(r);
 const MAX = 400, color = {'Asistencia': 'bg-success', 'Retardo entrada': 'bg-danger', 'Retardo salida': 'bg-danger', 'Retardo entrada y salida': 'bg-danger', 'Sin registro': 'bg-secondary', 'Solo salida': 'bg-info text-dark'};
 if (!r.filas.length) { $('#tabla-reporte-personal').html('<span class="text-muted">Sin registros en este periodo.</span>'); return; }
 const filas = r.filas.slice(0, MAX).map(x => {
  const rt = textoRetPersonal(x), est = etiquetaEstatusPersonal(x.estatus);
  return '<tr><td>' + dmaFecha(x.fecha) + '</td><td>' + esc(x.nombre) + '</td><td>' + (x.entrada ? h12(x.entrada) : '—') + '</td><td>' + (x.salida ? h12(x.salida) : (x.entrada ? 'Pendiente' : '—')) +
   '</td><td' + (x.ret_entrada > 0 ? ' class="txt-ret-ent"' : '') + '>' + esc(rt.ent) + '</td><td' + (x.ret_salida > 0 ? ' class="txt-ret-sal"' : '') + '>' + esc(rt.sal) +
   '</td><td><span class="badge ' + (color[est] || 'bg-secondary') + '">' + esc(est) + '</span></td></tr>';
 }).join('');
 $('#tabla-reporte-personal').html('<div class="table-responsive border rounded-3 bg-white" style="max-height:360px;overflow:auto"><table class="table table-sm table-striped align-middle mb-0 small"><thead class="table-dark"><tr><th>Fecha</th><th>Nombre</th><th>Hora de asistencia</th><th>Salida</th><th>Retardo entrada</th><th>Retardo salida</th><th>Estatus</th></tr></thead><tbody>' + filas + '</tbody></table></div>' +
  (r.filas.length > MAX ? '<div class="form-text">Se muestran los primeros ' + MAX + ' renglones; el Excel y el PDF traen todos.</div>' : ''));
}
/* Gráfica del personal como las comparativas de los grupos: tres barras en porcentaje (asistencia, retardo entrada, retardo salida) del turno en el periodo */
function cfgGraficaPersonal(r, titulo) {
 const t = r.totales, base = t.base || 0, dias = r.por_dia.filter(x => x.base > 0).length;
 const tit = [titulo, r.personas + (r.personas === 1 ? ' persona' : ' personas') + ' · ' + dias + (dias === 1 ? ' día' : ' días') + ' con registros'];
 return {type: 'bar', plugins: [pluginEtiquetasPct],
  data: {labels: ['Asistencia', 'Retardo entrada', 'Retardo salida'], datasets: [{data: [pct1(t.ok || 0, base), pct1(t.ret_entrada || 0, base), pct1(t.ret_salida || 0, base)], backgroundColor: COLORES_PCT}]},
  options: opcionesPct(tit, 14, false)};
}
function dibujarGraficaPersonal(r) {
 const cv = document.getElementById('grafica-personal');
 if (!cv || typeof Chart === 'undefined' || !libsOk('Chart')) return;
 const cfg = cfgGraficaPersonal(r, 'Personal no docente (%) - Turno ' + r.turno + ' - ' + textoPeriodoPersonal(r));
 if (chartPersonal) { chartPersonal.data = cfg.data; chartPersonal.options.plugins.title.text = cfg.options.plugins.title.text; chartPersonal.update(); return; }
 chartPersonal = new Chart(cv, cfg);
}
async function descargarReportePersonal(formato) {
 if (!permisoPermite()) return;
 const r = reportePersonal;
 if (!r || !r.filas.length) { alert('No hay asistencias del personal no docente en este periodo para descargar.'); return; }
 const tp = textoPeriodoPersonal(r), tag = {dia: 'Dia_', semana: 'Semana_', mes: 'Mes_'}[r.periodo] + dmaFecha(r.desde).replace(/\//g, '-') + (r.periodo === 'dia' ? '' : '_al_' + dmaFecha(r.hasta).replace(/\//g, '-'));
 const t = r.totales, base = t.base || 0;
 const resumen = 'Asistencia ' + pct1(t.ok || 0, base) + '% · Retardo entrada ' + pct1(t.ret_entrada || 0, base) + '% · Retardo salida ' + pct1(t.ret_salida || 0, base) + '%';
 // Nombre del personal del turno, hora de asistencia (entrada), retardo por entrada y retardo por salida
 const filas = r.filas.map(x => { const rt = textoRetPersonal(x); return {Fecha: dmaFecha(x.fecha), Nombre: x.nombre, Turno: r.turno, 'Hora de asistencia': x.entrada ? h12(x.entrada) : '—', Salida: x.salida ? h12(x.salida) : (x.entrada ? 'Pendiente' : '—'), 'Retardo entrada': rt.ent, 'Retardo salida': rt.sal, Estatus: etiquetaEstatusPersonal(x.estatus)}; });
 const nombre = 'Reporte_personal_no_docente_' + r.turno + '_' + tag;
 const tituloGrafica = 'Asistencia del personal no docente (%) - Turno ' + r.turno + ' - ' + tp;
 try {
  if (!libsOk('Chart')) return;
  const im = imagenDeGrafica(cfgGraficaPersonal(r, tituloGrafica), 800, 400);
  if (formato === 'Excel') {
   await descargarExcelConGraficas(nombre, 'Reporte de asistencia del personal no docente · Turno ' + r.turno + ' · ' + tp + ' · ' + resumen, filas, [im]);
   return;
  }
  if (!libsOk('jspdf')) return;
  const d = new window.jspdf.jsPDF();
  d.setFontSize(14); d.text('Reporte de asistencia del personal no docente', 14, 15);
  d.setFontSize(10); d.text('Turno ' + r.turno + ' · ' + tp, 14, 22); d.text(resumen, 14, 28);
  const imgW = 180, imgH = Math.round(imgW * im.alto / im.ancho);
  d.addImage(im.img, 'PNG', 14, 33, imgW, imgH);
  const k = Object.keys(filas[0]);
  d.autoTable({head: [k], body: filas.map(o => k.map(x => o[x])), startY: 33 + imgH + 6, styles: {fontSize: 8}, headStyles: {fillColor: [128, 0, 32]}});
  d.save(nombre + '.pdf');
 } catch (e) { console.error(e); alert('No se pudo generar el archivo: ' + (e && e.message ? e.message : e)); }
}

function generarPDFCredenciales(alumnos, nombreArchivo, boton, textoBoton, onFin) {
 if (!libsOk('jspdf') || !libsOk('SicaDocx')) return;
 const t0 = alumnos[0].turno || 'Matutino';
 if (!plantillaDe(t0, 'frente') || !plantillaDe(t0, 'reverso')) {
  alert('La plantilla de este turno todavía no está lista. ' + (errorPlantilla[t0 + '-frente'] || errorPlantilla[t0 + '-reverso'] || 'Espera unos segundos e inténtalo de nuevo.'));
  return;
 }
 const $b = boton ? $(boton) : null;
 const liberar = () => { if ($b) $b.prop('disabled', false).text(textoBoton); };
 let d, plan, hoja, primera, x0;
 try {
  hoja = hojaElegida();
  primera = imagenesCredencial(alumnos[0]);
  plan = planHoja(hoja, primera.f, primera.r);
  d = new window.jspdf.jsPDF({unit: 'mm', format: [hoja.w, hoja.h], orientation: 'portrait'});
  x0 = Math.max((hoja.w - (plan.cols * plan.bw + (plan.cols - 1) * plan.sep)) / 2, 0);
 } catch (e) {
  alert('No se pudo preparar el PDF: ' + (e && e.message ? e.message : e));
  return;
 }
 if ($b) $b.prop('disabled', true);
 let i = 0;
 const poner = () => {
  const im = i === 0 ? primera : imagenesCredencial(alumnos[i]);
  const pos = i % plan.n;
  if (i > 0 && pos === 0) d.addPage([hoja.w, hoja.h], 'portrait');
  const x = x0 + (pos % plan.cols) * (plan.bw + plan.sep), y = plan.margen + Math.floor(pos / plan.cols) * (plan.bh + plan.sep);
  d.addImage(im.f.img, 'JPEG', x, y, im.f.w, im.f.h);
  if (plan.modo === 'apilado') d.addImage(im.r.img, 'JPEG', x, y + im.f.h + plan.junto, im.r.w, im.r.h);
  else d.addImage(im.r.img, 'JPEG', x + im.f.w + plan.junto, y, im.r.w, im.r.h);
  i++;
 };
 const terminar = () => { d.save(nombreArchivo); liberar(); if (onFin) onFin(); };
 const falla = e => { liberar(); alert('No se pudo generar el PDF: ' + (e && e.message ? e.message : e)); };
 try {
  if (alumnos.length <= 15) {            // pocos alumnos: se descarga de inmediato, sin esperas
   while (i < alumnos.length) poner();
   terminar();
   return;
  }
  const paso = () => {
   try {
    if (i >= alumnos.length) return terminar();
    poner();
    if ($b) $b.text('Generando PDF… ' + i + ' de ' + alumnos.length);
    setTimeout(paso, 0);                 // deja respirar a la pantalla entre alumno y alumno
   } catch (e) { falla(e); }
  };
  paso();
 } catch (e) { falla(e); }
}
function descargarCredencialIndividual() {
 if (!permisoPermite()) return;
 const a = db.alumnos.find(x => x.id === idEditando);
 if (!a) { alert('Primero elige un alumno de la lista.'); return; }
 if (!a.curp) { alert('Este alumno aún no tiene CURP asignado. Sube su CURP desde "Subir lista de alumnos" antes de descargar su credencial.'); return; }
 const datos = Object.assign({}, a, {nombre: $('#edit-nombre-alumno').val().trim() || a.nombre, curp: $('#edit-curp-alumno').val().trim().toUpperCase() || a.curp});
 if (!curpLargoValido(datos.curp)) { alert('La CURP debe tener exactamente ' + CURP_LARGO + ' caracteres. ' + curpDiferencia(datos.curp) + ' (ahora tiene ' + datos.curp.length + '). Corrígela antes de descargar.'); return; }
 generarPDFCredenciales([datos], 'credencial_' + datos.curp + '.pdf', document.getElementById('btn-pdf-individual'), 'Descargar PDF');
}
/* Entra al sistema. Si este equipo ya tiene datos guardados de la vez anterior (listas, horarios), la pantalla se abre AL INSTANTE
   con esos datos y se actualizan en segundo plano (cada 3 s se vuelven a sincronizar de todos modos; el servidor manda siempre
   la última palabra). Si es la primera vez en este equipo no hay nada guardado: ahí sí se espera la descarga para no mostrar tablas vacías. */
function entrarAlSistema(restaurando) {
 let abierto = false;
 const abrir = () => {
  if (abierto) return;
  abierto = true;
  if (orientadorActivo) gruposDelOrientador = calcularGruposOrientador(orientadorActivo.id);
  if (!rolActivo) mostrarSeccion('vista-sistema');
  if (_solicitudPendiente && rolActivo === 'control') {   // venía de pulsar la burbuja en la otra pestaña: abre esa cuenta ya
   const cuenta = _solicitudPendiente; _solicitudPendiente = null;
   // Si ya hay contraseñas en memoria se abre al instante (se actualizan detrás); solo la primera vez sin datos se espera
   if (clavesRoles.length || clavesOrientadores.length) { cargarClaves(true); abrirSolicitudCuenta(cuenta); }
   else cargarClaves(true).then(() => abrirSolicitudCuenta(cuenta));
  }
  if (restaurando) vaciarCola();   // si quedaron escaneos pendientes de otra vez, se envían ahora
  setTimeout(prepararPanelesOcultos, 0);   // lo que se ve al cambiar de pestaña también se deja listo
 };
 // 1) Se empiezan a leer las plantillas YA (antes esperaban a que se abriera el panel)
 const plantillas = precargarPlantillasEntrada();
 // 2) Datos: si ya llegaron con el inicio de sesión / la página (o hay copia local) no se espera nada; si no, se descargan
 const datosListos = (db.alumnos.length || Object.keys(db.horarios).length) ? Promise.resolve() : cargarDesdeServidor();
 // 3) El panel se abre cuando TODO lo de cada rol ya está cargado: datos, lector de plantillas + QR, plantillas ya leídas, librerías
 //    (escáner y gráficas; Excel y PDF siguen bajando detrás porque solo se usan al descargar) y las pestañas ocultas ya dibujadas. Así al entrar no hay nada "cargando" ni se espera al cambiar de pestaña.
 //    Tope de 5 s para no dejar a nadie atorado si algo no baja (sin internet, servidor lento): entonces abre y lo demás sigue detrás.
 const libs = Promise.resolve(window.SICA_VISTA_LISTA).catch(() => {});   // Excel y PDF NO se esperan: solo se usan al descargar
 const conCopia = rolElegido() === 'control' && ['frente', 'reverso'].every(l => leerPrevCache(turnoCred, l));   // las vistas previas ya están guardadas: se pintan al instante
 const todo = Promise.all([datosListos, window.SICA_DOCX_LISTO || null, conCopia ? null : plantillas, libs]).catch(() => {});
 if (restaurando) pantallaCarga(true);   // al recargar la página con la sesión abierta no se ve el login mientras tanto
 // ARRANQUE RÁPIDO: el panel se abre en cuanto están los datos (al recargar ya vienen dentro de la página: es inmediato). Las librerías, las plantillas de Word
 // y las gráficas se terminan detrás y se dibujan solas cuando llegan (el escáner y la credencial esperan lo suyo por su cuenta). Tope de 3 s si los datos tardan.
 return Promise.race([datosListos.catch(() => {}), new Promise(r => setTimeout(r, 3000))]).then(() => {
  abrir();
  prepararPanelesOcultos(true);   // estadísticas, gráfica y vista previa de plantillas ya dibujadas antes de mostrar nada
  pantallaCarga(false);
  // Lo que no estaba listo al abrir (plantillas, escáner, gráficas) se completa solo cuando llegue
  todo.then(() => { if (rolActivo) prepararPanelesOcultos(true); });
  if (window.SICA_LIBS_LISTAS) window.SICA_LIBS_LISTAS.then(() => { if (rolActivo) { renderStats(); prepararPanelesOcultos(true); } });
  // Se actualiza con el servidor en segundo plano (primera consulta: "sin cambios" (304) si el estado ya venía en el inicio de sesión)
  cargarDesdeServidor();
  // Al recargar, el modo sin internet ya guardó la página con la sesión: no hace falta pedirla otra vez (era una petición de más)
  if (!restaurando) setTimeout(guardarPaginaOffline, 4000);   // al iniciar sesión sí: así se puede abrir sin internet
 });
}
/* Pantalla de "Cargando…" a todo lo ancho (solo al recargar con la sesión abierta; al iniciar sesión basta el botón "Entrando...") */
function pantallaCarga(mostrar) {
 let el = document.getElementById('pantalla-carga-sica');
 if (!mostrar) { if (el) el.remove(); return; }
 if (el) return;
 el = document.createElement('div');
 el.id = 'pantalla-carga-sica';
 el.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(244,246,249,.96);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;font-weight:600;color:#800020';
 el.innerHTML = '<div class="spinner-border" role="status" style="color:#800020"></div><div>Cargando el sistema…</div>';
 document.body.appendChild(el);
}
/* Empieza a leer las plantillas de Word al entrar (una sola vez) y avisa cuando ya están listas. */
let _promesaPlantillas = null;
function precargarPlantillasEntrada() {
 if (_promesaPlantillas) return _promesaPlantillas;
 if (ES_MOVIL && rolElegido() === 'orientador') return Promise.resolve();   // el teléfono del orientador solo escanea
 plantillasPedidas = true;
 return _promesaPlantillas = Promise.resolve(cargarPlantillasDefault()).catch(() => {});
}
/* Deja dibujado, sin que nadie lo pida, lo que está en las otras pestañas del panel (vista previa de las plantillas
   en el Portal del Alumno, estadísticas y gráfica): al cambiar de pestaña ya está todo ahí. */
let _preparando = false;
function prepararPanelesOcultos(ya) {
 if (_preparando || !rolActivo) return;
 _preparando = true;
 const tarea = () => {
  try {
   if (rolActivo === 'control') refrescarPreviewPlantillaOficial(true);   // el bloque de plantillas es solo de Control Escolar
   if (window.Chart) renderStats();
  } catch (e) {}
  _preparando = false;
 };
 if (ya) tarea();   // al entrar: se dibuja ya, no cuando el navegador tenga un hueco
 else if (window.requestIdleCallback) requestIdleCallback(tarea, {timeout: 800}); else setTimeout(tarea, 50);
}
/* Si al abrir la página ya hay sesión en el servidor, entra directo al sistema (sin volver a pedir contraseña al recargar) */
function fijarTurnoDeSesion(t) {
 turnoSesion = (t === 'Matutino' || t === 'Vespertino') ? t : null;
 if (turnoSesion) { turnoMarcado = turnoActivo = turnoCred = turnoSesion; try { sessionStorage.setItem('sica_turno', turnoSesion); } catch (e) {} pintarTurnoElegido(); }
}
function restaurarSesion(S) {
 fijarTurnoDeSesion(S.turno);
 $('#rol-select').val(S.rol === 'control' && !S.turno ? 'secretario' : S.rol);
 if (S.rol === 'orientador') {
 const id = localStorage.getItem('sica_orientador');
 orientadorActivo = db.orientadores.find(o => o.id === id) || null;
 if (!orientadorActivo) { mostrarSeccion('vista-login'); return; }   // sesión abierta pero sin nombre elegido: que lo elija
 }
 entrarAlSistema(true);
}
// Computadoras: al volver con "atrás" o recargar, el navegador restaura el rol elegido SIN avisar a la página -> se vuelve a sincronizar el correo
window.addEventListener('pageshow', () => { if (!rolActivo) actualizarCredenciales(); });
/*
 * ---- Qué tan rápido se ven los cambios ----
 * Antes: cada equipo consultaba cada 3 s (computadoras) o 5 s (teléfonos). Ahora:
 * - consulta normal cada 1.5 s (computadoras) / 2.5 s (teléfonos); si no hubo cambios el servidor responde "sin cambios" (304) casi sin trabajo;
 * - "ráfaga": 0.8 s mientras se está trabajando (se guardó, borró, escaneó, o llegaron cambios de otro equipo) y 6 s después del último movimiento;
 * - las otras pestañas del MISMO equipo se enteran al instante por un canal interno (sin esperar consulta);
 * - se espera a que termine una consulta antes de programar la siguiente (no se amontonan si el servidor tarda).
 */
var _rafagaHasta = 0;
function acelerarSync(ms) { _rafagaHasta = Math.max(_rafagaHasta, Date.now() + (ms || 6000)); }
/*
 * ---- Aviso instantáneo de cambios (pulso) ----
 * Cada cambio que acepta el servidor (escaneo, guardado, borrado, plantilla subida, contraseña desbloqueada...) sube un contador que
 * public/pulso.php entrega SIN arrancar Laravel ni tocar la base de datos (~1 ms). Cada equipo (computadora o celular) lo pregunta
 * unas 2 veces por segundo y, en cuanto cambia, descarga SOLO lo que cambió. Resultado: los cambios se ven en menos de un segundo en todos los equipos.
 * Si el aviso no responde (servidor viejo, sin red), todo sigue funcionando con las consultas de siempre (que quedan como respaldo).
 */
const PULSO_MS = ES_MOVIL ? 600 : 450, PULSO_OCULTA_MS = 3000, ESTADO_MIN_MS = 600;
let _pulsoPrev = null, _pulsoEnCurso = false, _pulsoFallos = 0, _pulsoOkHasta = 0, _ignorarPlantillasHasta = 0;
let _ultimoPedidoEstado = 0, _pedidoEstadoPend = null;
function _pulsoVivo() { return _pulsoOkHasta > Date.now(); }
/* Descarga el estado ya, pero no más de una vez cada ESTADO_MIN_MS (con muchos escaneos seguidos se juntan en una sola descarga) */
function pedirEstadoYa() {
 if (!rolActivo) return;
 const falta = ESTADO_MIN_MS - (Date.now() - _ultimoPedidoEstado);
 if (falta > 0) {
  if (!_pedidoEstadoPend) _pedidoEstadoPend = setTimeout(() => { _pedidoEstadoPend = null; pedirEstadoYa(); }, falta);
  return;
 }
 _ultimoPedidoEstado = Date.now();
 acelerarSync();
 Promise.resolve().then(() => cargarDesdeServidor()).catch(() => {});
}
function alCambiarPulso(p) {
 const a = _pulsoPrev; _pulsoPrev = p;
 if (!a) return;   // primera lectura: solo se guarda como punto de partida
 if (p.e !== a.e) pedirEstadoYa();
 if (p.c !== a.c) { if (rolActivo === 'control') pedirClavesYa(); else if (!rolActivo) pedirOlvidosYa(); }
 // Plantilla nueva subida o borrada desde otro equipo: se vuelve a leer (el teléfono del orientador solo escanea y no la usa)
 if (p.p !== a.p && rolActivo && !(ES_MOVIL && rolActivo === 'orientador') && Date.now() > _ignorarPlantillasHasta) {
  try { cargarPlantillasDefault(true); } catch (e) {}
 }
}
function consultarPulso() {
 if (_pulsoEnCurso) return;
 _pulsoEnCurso = true;
 fetchT('/pulso.php', {cache: 'no-store', credentials: 'omit'}, 4000)
  .then(r => r.ok ? r.json() : Promise.reject(new Error('pulso')))
  .then(p => {
   if (!p || typeof p.e === 'undefined') throw new Error('pulso');
   _pulsoFallos = 0; _pulsoOkHasta = Date.now() + 5000;
   alCambiarPulso(p);
  })
  .catch(() => { if (++_pulsoFallos >= 3) _pulsoOkHasta = 0; })   // sin respuesta 3 veces: vuelven las consultas normales (más rápidas)
  .then(() => { _pulsoEnCurso = false; });
}
function programarPulso() {
 setTimeout(() => { consultarPulso(); programarPulso(); }, document.hidden ? PULSO_OCULTA_MS : PULSO_MS);
}
document.addEventListener('visibilitychange', () => { if (!document.hidden) consultarPulso(); });   // al volver a la pestaña se entera al momento
window.addEventListener('online', () => { consultarPulso(); if (rolActivo) pedirEstadoYa(); });
function programarConsulta() {
 // Con el pulso activo esta consulta es solo un respaldo; sin él, se consulta seguido como antes
 const espera = _pulsoVivo() ? 5000 : (Date.now() < _rafagaHasta ? 1200 : (ES_MOVIL ? 3500 : 3000));
 setTimeout(() => {
  const p = (rolActivo && !document.hidden) ? Promise.resolve().then(() => cargarDesdeServidor()).catch(() => {}) : Promise.resolve();
  p.then(programarConsulta);
 }, espera);
}
var _canalEstado = ('BroadcastChannel' in window) ? new BroadcastChannel('sica_estado') : null;
function avisarEstado() { try { if (_canalEstado) _canalEstado.postMessage(Date.now()); } catch (e) {} }
if (_canalEstado) _canalEstado.onmessage = () => { if (rolActivo) { acelerarSync(); cargarDesdeServidor(); } };
/* "Retardo salida": un alumno sin salida pasa a ese estatus cuando se pasa la hora de cierre de su grupo MÁS su tolerancia de salida, aunque no entre ningún dato nuevo.
   Cada 20 s se revisa si se cruzó alguna de esas horas y, solo entonces, se vuelve a dibujar la tabla. */
var _minutoRetSalida = null;
function horasFinDeHoy() {
 // +1: el retardo de salida empieza UN minuto después del límite (cierre + tolerancia)
 const f = new Set(Object.values(LIM).map(x => x.fin + TOL_DEF.salida + 1));
 Object.values(db.horarios || {}).forEach(h => { if (h && h.entrada && h.salida) f.add(toMin(h.salida) + tolDe(h, 'tolSalida', TOL_DEF.salida) + 1); });
 return f;
}
function cruzoHoraFin(antes, ahora, fines) { for (const m of fines) if (antes < m && ahora >= m) return true; return false; }
function vigilarRetardoSalida() {
 const ahora = toMin(horaAhora());
 if (_minutoRetSalida !== null && ahora !== _minutoRetSalida && rolActivo && cruzoHoraFin(_minutoRetSalida, ahora, horasFinDeHoy())) renderTablaPronto();
 _minutoRetSalida = ahora;
}
$(function () {
 precalentarPlantillas();   // las plantillas de Word se leen ya, antes de iniciar sesión
 try { if (/[?&]r=/.test(location.search)) history.replaceState(null, '', '/' + (ROL_SESION ? '?rol=' + ROL_SESION : '')); } catch (e) {}   // quita el ?r= de la recarga (conserva el rol)
 if (Array.isArray(window.SICA_ORIENTADORES)) db.orientadores = window.SICA_ORIENTADORES;   // ya vienen en la página
 // Con sesión abierta el estado completo ya viene dentro de la página: se usa al instante y la primera consulta al servidor responde "sin cambios" (304)
 if (window.SICA_SESION) aplicarPrecarga({estado: window.SICA_ESTADO, claves: window.SICA_CLAVES});   // estado + contraseñas ya vienen en la página
 actualizarCredenciales();
 $('#calendario-orientador').val(hoy());
 $('#calendario-stats').val(hoy());
 pintarTurnoElegido();
 if (window.SICA_SESION) restaurarSesion(window.SICA_SESION);   // solo pide datos al servidor si hay sesión (cero errores 401 al abrir)
 // Todos los equipos consultan al servidor (computadoras cada 3 s, teléfonos cada 5 s) para ver los mismos datos;
 // se pausa si la pestaña está oculta para no gastar datos ni servidor
 programarConsulta();
 consultarPulso(); programarPulso();   // aviso instantáneo de cambios (ver arriba)
 setInterval(() => { if (!document.hidden) vigilarRetardoSalida(); }, 20000);
 // Reintenta enviar los escaneos que quedaron esperando por falta de internet
 setInterval(() => { if (rolActivo && colaEscaneos.length) vaciarCola(); }, 15000);
 pintarIndicadorCola();
 /*
  * Burbuja y sonido en la pantalla de inicio: se consulta cada 1 s (casi gratis: el servidor responde "sin cambios" (304) si nada cambió y
  * guarda la respuesta 1 s). Las otras pestañas del mismo equipo se enteran al instante por un canal interno.
  */
 // Con el aviso instantáneo (pulso) activo esta consulta es solo un respaldo (cada 6 s); sin él, sigue cada 2 s como antes
 consultarOlvidosInicio(); setInterval(() => { if (!rolActivo && !document.hidden && !_olvidoEnCurso && (!_pulsoVivo() || ++_tickOlvidos % 3 === 0)) consultarOlvidosInicio(); }, 2000);
 if (_canalOlvidos) _canalOlvidos.onmessage = () => { if (!rolActivo) consultarOlvidosInicio(); };
 document.addEventListener('visibilitychange', () => { if (!document.hidden && !rolActivo) consultarOlvidosInicio(); });
 // Modo sin internet (service worker): permite abrir el sistema sin internet (solo funciona en https o localhost)
 if ('serviceWorker' in navigator) {
  const teniaControl = !!navigator.serviceWorker.controller;   // en la primera visita no hay nada que actualizar
  navigator.serviceWorker.register('/sw.js').catch(() => {});
  /* Versión nueva del sistema: sin sesión abierta se recarga sola; con sesión abierta (escaneando) aparece una barra para tocar y no interrumpir */
  const hayVersionNueva = () => {
   // Sin sesión se recarga sola, pero NO si la persona está escribiendo en el inicio de sesión (perdería lo escrito): en ese caso solo aparece la barra
   const escribiendo = !rolActivo && ($('#input-correo').val() !== (correoDeRol(rolElegido()) || '') || !!$('#input-clave').val() || _correoEditado);
   if (!rolActivo && !escribiendo) { location.reload(); return; }
   if (document.getElementById('barra-version-nueva')) return;
   const bar = document.createElement('button');
   bar.id = 'barra-version-nueva'; bar.type = 'button';
   bar.textContent = 'Hay una versión nueva. Toca aquí para actualizar';
   bar.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:calc(12px + env(safe-area-inset-bottom));z-index:2200;background:#800020;color:#fff;border:0;border-radius:.3rem;padding:.7rem 1.1rem;font-weight:600;box-shadow:0 6px 20px rgba(0,0,0,.35);max-width:calc(100vw - 24px)';
   bar.onclick = () => location.reload();
   document.body.appendChild(bar);
  };
  navigator.serviceWorker.addEventListener('message', ev => { if (ev.data === 'pagina-nueva') hayVersionNueva(); });
  navigator.serviceWorker.addEventListener('controllerchange', () => { if (teniaControl) hayVersionNueva(); });
 }
 document.addEventListener('visibilitychange', () => { if (!document.hidden && rolActivo) cargarDesdeServidor(); });
});
</script>
<!-- Video de bienvenida (murciélago): se ve al pulsar BIENVENIDO y, al terminar, aparece el inicio de sesión -->
<style>
#intro-murcielago{position:fixed;inset:0;z-index:3000;background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer}
#intro-murcielago video{width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain}   /* tamaño natural: nunca se agranda de más (eso lo pixelaba) y solo se reduce si la pantalla es chica */
#intro-murcielago .intro-saltar{position:absolute;right:1rem;bottom:calc(1rem + env(safe-area-inset-bottom,0px));color:#333;font-size:.85rem;background:rgba(255,255,255,.75);padding:.25rem .75rem;border-radius:2rem}
</style>
<div id="intro-murcielago" class="d-none" aria-hidden="true">
 <video id="intro-video" data-webm="{{ asset('img/murcielago_epo6_.webm') }}?v=2" data-mp4="{{ asset('img/murcielago_epo6_.mp4') }}?v=2" preload="none" playsinline></video>
 <span class="intro-saltar">Toca para saltar</span>
</div>
</body>
</html>