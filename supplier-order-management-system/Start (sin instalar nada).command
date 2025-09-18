#!/bin/bash
set -e

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$SCRIPT_DIR"

# Crear .env si no existe, configurado para SQLite (archivo embebido)
if [ ! -f .env ]; then
  cat > .env <<'EOF'
APP_ENV=local
APP_DEBUG=true
# Modo SQLite sin instalar nada (ruta por defecto: data/app.sqlite)
DB_DRIVER=sqlite
EOF
fi

mkdir -p data

# Detectar PHP
PHP_BIN=""
if command -v php >/dev/null 2>&1; then
  PHP_BIN="$(command -v php)"
elif [ -x "/opt/homebrew/bin/php" ]; then
  PHP_BIN="/opt/homebrew/bin/php"
elif [ -x "/usr/local/bin/php" ]; then
  PHP_BIN="/usr/local/bin/php"
fi

if [ -z "$PHP_BIN" ]; then
  osascript -e 'display alert "No se encontró PHP" message "Instala PHP (por ejemplo con Homebrew) y reintenta." as critical'
  exit 1
fi

PORT=8091
DOCROOT="public"

open "http://localhost:${PORT}/index.html" || true
exec "$PHP_BIN" -S 0.0.0.0:${PORT} -t "$DOCROOT"
