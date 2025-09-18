#!/usr/bin/env bash
cd "$(dirname "$0")"
PHP_BIN="$(command -v php || true)"
if [ -z "$PHP_BIN" ]; then
  if [ -x "/opt/homebrew/bin/php" ]; then PHP_BIN="/opt/homebrew/bin/php"; fi
  if [ -x "/usr/local/bin/php" ]; then PHP_BIN="/usr/local/bin/php"; fi
fi
if [ -z "$PHP_BIN" ]; then
  osascript -e 'display alert "PHP no encontrado" message "Instala PHP (brew install php)" as critical'
  exit 1
fi
"$PHP_BIN" import_via_php.php && osascript -e 'display notification "Importación completada (PHP)" with title "Base de datos"'
