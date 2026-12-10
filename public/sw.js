/*
 * SICA-EPO6 — Modo sin internet (service worker)
 * Permite abrir el sistema SIN internet:
 * - Librerías (/vendor) e imágenes (/img): se guardan la primera vez y después se abren desde el equipo.
 * - Página de inicio ("/"): se intenta primero el servidor; si no hay internet se usa la última copia.
 * - /api y /auth NUNCA se guardan: siempre van al servidor (los datos viven en la base de datos).
 * Si cambias algo en /vendor, sube el número de VERSION para que los equipos descarguen la copia nueva.
 */
const VERSION = 'sica-v41';
const C_ESTATICOS = VERSION + '-estaticos';
const C_PAGINAS = VERSION + '-paginas';

const PRECARGA = [
  '/vendor/bootstrap.min.css',
  '/vendor/fontawesome/css/all.min.css',
  '/vendor/fontawesome/webfonts/fa-solid-900.woff2',
  '/vendor/jquery.min.js',
  '/vendor/html5-qrcode.min.js?v=21',
  '/vendor/qrious.min.js?v=21',
  '/vendor/xlsx.full.min.js?v=21',
  '/vendor/exceljs.min.js?v=21',
  '/vendor/jspdf.umd.min.js?v=21',
  '/vendor/jspdf.plugin.autotable.min.js?v=21',
  '/vendor/chart.umd.min.js?v=21',
  '/vendor/pdf.min.js?v=21',
  '/vendor/pdf.worker.min.js',
  '/img/logo6.png',
  '/img/epo6.jpg',
  '/img/epo6.webp',
  '/img/epo6-movil.webp',
  '/vendor/jszip.min.js?v=21',
  '/vendor/sica-docx.js?v=21',
  '/vendor/sica-compresion.js?v=21',
  '/plantillas/FrenteMatutino.docx',
  '/plantillas/FrenteVespertino.docx',
  '/plantillas/Reverso.docx',
  '/manifest.webmanifest'
];

self.addEventListener('install', e => {
  e.waitUntil(
    caches.open(C_ESTATICOS)
      .then(c => Promise.all(PRECARGA.map(u => c.add(u).catch(() => {}))))   // si un archivo falla, no se cancela la instalación
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys()
      .then(claves => Promise.all(claves.filter(k => k.startsWith('sica-') && k !== C_ESTATICOS && k !== C_PAGINAS).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

// Al cerrar sesión, la página avisa para borrar la copia guardada (trae el nombre y rol de quien la abrió)
// Al iniciar sesión (o al abrir con sesión), avisa para guardar la copia YA CON la sesión: así, si luego
// se abre sin internet, entra directo al sistema en vez de mostrar "Sin conexión".
// La copia de la página se guarda POR ROL ("/?rol=control", "/?rol=orientador"...): con varios roles abiertos a la vez en el mismo
// navegador, la copia de uno nunca se le muestra a otro.
const ROLES = ['control', 'orientador', 'director', 'subdirector', 'lector'];
const claveCopia = rol => '/' + (ROLES.indexOf(rol) > -1 ? '?rol=' + rol : '');
const rolDeUrl = url => url.searchParams.get('rol');

self.addEventListener('message', e => {
  const m = e.data, tipo = (m && m.tipo) || m, rol = m && m.rol;
  if (tipo === 'limpiar-paginas') {
    // Con rol: solo se borra la copia de ese rol. Sin rol: todas.
    e.waitUntil(rol ? caches.open(C_PAGINAS).then(c => c.delete(claveCopia(rol))) : caches.delete(C_PAGINAS));
  }
  if (tipo === 'guardar-pagina') {
    const clave = claveCopia(rol);
    e.waitUntil(
      fetch(clave, { credentials: 'same-origin', cache: 'no-store', headers: ROLES.indexOf(rol) > -1 ? { 'X-Sica-Rol': rol } : {} }).then(res => {
        if (res.ok && !res.redirected) return caches.open(C_PAGINAS).then(c => c.put(clave, res));
      }).catch(() => {})
    );
  }
});

self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/auth/') || url.pathname === '/pulso.php') return;   // siempre al servidor

  // Páginas: primero el servidor; si no hay internet, la copia guardada
  if (req.mode === 'navigate') {
    // Primero el servidor, pero si tarda más de 4 segundos y hay copia guardada (solo existe con sesión abierta), se abre esa
    // y la consulta sigue en segundo plano. Sin copia guardada se espera al servidor como siempre.
    const red = fetch(req).then(res => {
      if (res.ok && !res.redirected && url.pathname === '/') {
        const copia = res.clone();
        caches.open(C_PAGINAS).then(c => c.put(claveCopia(rolDeUrl(url)), copia));
      }
      return res;
    });
    let sirvioCopia = false;
    const rapido = url.pathname === '/'
      ? Promise.race([red, new Promise((ok, no) => setTimeout(() => caches.match(claveCopia(rolDeUrl(url)), { cacheName: C_PAGINAS }).then(r => { if (r) { sirvioCopia = true; ok(r); } }), 4000))])
      : red;
    // Si se abrió la copia guardada porque el servidor tardaba, en cuanto llega la página nueva se le avisa al teléfono para que se actualice
    e.waitUntil(red.then(res => {
      if (sirvioCopia && res && res.ok) return self.clients.matchAll({ type: 'window' }).then(cs => cs.forEach(c => c.postMessage('pagina-nueva')));
    }).catch(() => {}));
    e.respondWith(
      rapido.catch(() =>
        caches.match(claveCopia(rolDeUrl(url)), { cacheName: C_PAGINAS }).then(r => r || new Response(
          '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
          '<body style="font-family:sans-serif;text-align:center;padding:40px"><h2>Sin conexión</h2>' +
          '<p>Abre el sistema una vez con internet para poder usarlo después sin conexión.</p></body>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }))
      )
    );
    return;
  }

  // Librerías: primero la copia guardada
  if (url.pathname.startsWith('/vendor/')) {
    e.respondWith(
      caches.match(req, { cacheName: C_ESTATICOS }).then(r => r || fetch(req).then(res => {
        if (res.ok) { const copia = res.clone(); caches.open(C_ESTATICOS).then(c => c.put(req, copia)); }
        return res;
      }))
    );
    return;
  }

  // Fondo y logo: no cambian nunca, así que se abren al instante desde la copia guardada (sin esperar a internet); si no está, se descarga y se guarda
  if (/^\/img\/(epo6\.(webp|jpg)|epo6-movil\.webp|logo6\.png)$/.test(url.pathname)) {
    const clave = new Request(url.origin + url.pathname);
    e.respondWith(
      caches.open(C_ESTATICOS).then(c => c.match(clave).then(r => r || fetch(req).then(res => {
        if (res.ok) c.put(clave, res.clone());
        return res;
      })))
    );
    return;
  }

  // Imágenes y plantillas de Word (se pueden reemplazar): primero el servidor (así se ve la plantilla nueva),
  // y si no hay internet, la última copia guardada. La página las pide con ?v=<hora>; aquí se guardan
  // por su ruta (sin ese dato extra) para que funcionen sin internet y no se acumulen copias.
  if (/\.(mp4|webm)$/.test(url.pathname)) return;   // video: lo pide el navegador por tramos (Range); no se guarda en la copia sin internet
  if (url.pathname.startsWith('/img/') || url.pathname.startsWith('/plantillas/') || url.pathname.startsWith('/plantilla-oficial/')) {
    const clave = new Request(url.origin + url.pathname);
    e.respondWith(
      fetch(req).then(res => {
        if (res.ok) { const copia = res.clone(); caches.open(C_ESTATICOS).then(c => c.put(clave, copia)); }
        return res;
      }).catch(() => caches.open(C_ESTATICOS).then(c => c.match(clave)).then(r => r || Response.error()))
    );
  }
});
