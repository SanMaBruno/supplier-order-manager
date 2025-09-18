#!/bin/bash
set -e

echo "🚀 Iniciando servidor de gestión de proveedores..."

# Matar cualquier servidor PHP en 8091 (para no chocar con el otro proyecto)
pkill -f "php -S .*:8091" 2>/dev/null || true

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$SCRIPT_DIR"

# Detectar PHP
PHP_BIN=""
if command -v php >/dev/null 2>&1; then
  PHP_BIN="$(command -v php)"
elif [ -x "/opt/homebrew/bin/php" ]; then
  PHP_BIN="/opt/homebrew/bin/php"
fi

if [ -z "$PHP_BIN" ]; then
  echo "❌ PHP no encontrado. Instala con: brew install php"
  exit 1
fi

echo "ℹ️ Usando PHP en: $PHP_BIN"

# Instalar dependencias si hace falta
if [ ! -f "vendor/autoload.php" ]; then
  if command -v composer >/dev/null 2>&1; then
    echo "📦 Instalando dependencias con Composer..."
    composer install --no-interaction
  else
    echo "⚠️ Composer no encontrado. Continuando sin vendor..."
  fi
fi

# Iniciar servidor
nohup "$PHP_BIN" -S 0.0.0.0:8091 -t public > server.log 2>&1 &
sleep 1

echo "✅ Servidor iniciado: http://localhost:8091/"
echo "   UI: http://localhost:8091/index.html"
echo "   API: http://localhost:8091/"
