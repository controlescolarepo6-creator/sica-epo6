#!/usr/bin/env bash
# SICA-EPO6 — arranque LOCAL con un solo comando (Codespaces, Linux o Mac).
# Uso:   bash iniciar-local.sh
# Deja listo todo lo necesario (dependencias, .env, base de datos, tablas, cuentas) y enciende el sistema en el puerto 8000.
# Al final imprime el LINK que puedes abrir (y compartir) desde la computadora y desde el celular.
cd "$(dirname "$0")" || exit 1
PUERTO="${PUERTO:-8000}"

rojo()  { printf '\033[31m%s\033[0m\n' "$*"; }
verde() { printf '\033[32m%s\033[0m\n' "$*"; }
paso()  { printf '\n\033[1m==> %s\033[0m\n' "$*"; }

# 1) PHP
command -v php >/dev/null 2>&1 || { rojo "No se encontró PHP. En Codespaces: sudo apt-get update && sudo apt-get install -y php-cli php-sqlite3 php-mbstring php-xml php-zip php-gd php-intl php-curl"; exit 1; }
paso "PHP $(php -r 'echo PHP_VERSION;')"
for ext in pdo_sqlite mbstring zip gd fileinfo dom; do
  php -m | grep -qi "^$ext$" || { rojo "Falta la extensión de PHP: $ext  (sudo apt-get install -y php-${ext/pdo_sqlite/sqlite3})"; exit 1; }
done

# 2) Dependencias (carpeta vendor)
if [ ! -f vendor/autoload.php ]; then
  paso "Instalando dependencias (solo la primera vez)"
  command -v composer >/dev/null 2>&1 || { rojo "Falta Composer: https://getcomposer.org/download/"; exit 1; }
  composer install --no-dev --optimize-autoloader --no-interaction || { rojo "Falló composer install"; exit 1; }
fi

# 3) Archivo .env (si ya existe NO se toca: así respetas tu base de datos si ya configuraste una)
if [ ! -f .env ]; then
  paso "Creando .env con base de datos SQLite (un archivo, sin instalar nada más)"
  cp .env.example .env
  sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/; s#^DB_DATABASE=.*#DB_DATABASE=database/sica.sqlite#' .env
  sed -i '/^DB_HOST=/d;/^DB_PORT=/d;/^DB_USERNAME=/d;/^DB_PASSWORD=/d' .env
fi
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force >/dev/null

# Si la base es SQLite, crea el archivo
if grep -q '^DB_CONNECTION=sqlite' .env; then
  DBFILE=$(grep '^DB_DATABASE=' .env | cut -d= -f2-)
  [ -n "$DBFILE" ] || DBFILE=database/database.sqlite
  case "$DBFILE" in /*) ;; *) DBFILE="$PWD/$DBFILE";; esac
  mkdir -p "$(dirname "$DBFILE")"; [ -f "$DBFILE" ] || touch "$DBFILE"
fi

# 4) Carpetas con permiso de escritura (aquí se guardan sesiones, avisos en tiempo real y archivos subidos)
mkdir -p storage/framework/{sessions,views,cache/data} storage/app/{public,private} storage/logs bootstrap/cache database
chmod -R u+rwX,go+rwX storage bootstrap/cache database 2>/dev/null
php artisan storage:link >/dev/null 2>&1

# 5) Dirección pública (Codespaces) para que los links y archivos salgan con https
IP_LOCAL=$(hostname -I 2>/dev/null | awk '{print $1}')
if [ -n "$CODESPACE_NAME" ]; then
  DOMINIO="${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
  URL="https://${CODESPACE_NAME}-${PUERTO}.${DOMINIO}"
  export APP_URL="$URL"
  # El puerto debe ser PÚBLICO para que el celular lo abra sin iniciar sesión en GitHub
  if command -v gh >/dev/null 2>&1; then
    ( sleep 4; gh codespace ports visibility "${PUERTO}:public" -c "$CODESPACE_NAME" >/dev/null 2>&1 ) &
  fi
else
  URL="http://localhost:${PUERTO}"
fi

# 6) Ajustes de rendimiento (solo mientras está abierto; no cambian tu .env)
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-16}"
export SESSION_DRIVER=file APP_DEBUG=false LOG_LEVEL=warning DB_PERSISTENT=true

# 7) Tablas, cuentas y preparación (solo repite lo que cambió)
paso "Preparando base de datos y cuentas"
php artisan migrate --force || { rojo "Falló migrate: revisa los datos DB_ de tu .env"; exit 1; }
php artisan sica:crear-usuarios
php artisan sica:preparar

# 8) Encender
echo
verde "=============================================================="
verde "  SICA-EPO6 listo.  Abre este link (computadora y celular):"
verde "  $URL"
[ -z "$CODESPACE_NAME" ] && [ -n "$IP_LOCAL" ] && echo "  En la misma red WiFi: http://${IP_LOCAL}:${PUERTO}  (la cámara del celular exige https: usa un túnel, ver LOCAL.md)"
verde "  Deja esta terminal abierta. Para apagar: Ctrl+C"
verde "=============================================================="
echo

SERVIDOR=vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
cd public && exec php -d zlib.output_compression=1 -d upload_max_filesize=25M -d post_max_size=30M -d max_file_uploads=50 -d memory_limit=256M \
  -d opcache.enable_cli=1 -d opcache.jit=off -d pcre.jit=1 -d xdebug.mode=off -d zend.assertions=-1 \
  -d opcache.validate_timestamps=0 -d realpath_cache_size=4096K -d realpath_cache_ttl=600 \
  -S "0.0.0.0:${PUERTO}" -t . "../$SERVIDOR"
